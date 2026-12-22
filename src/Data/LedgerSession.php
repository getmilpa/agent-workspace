<?php

/**
 * This file is part of milpa/agent-workspace — the agent's workspace inside a Milpa app.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/agent-workspace
 */

declare(strict_types=1);

namespace Milpa\AgentWorkspace\Data;

/**
 * ONE agent session, folded from the ledger the agent writes — the truth every surface reads.
 *
 * The Desktop used to paint a session from a file of its own (`.milpa/sessions/<id>.json`) that nothing
 * ever updated past creation: zeros beside a thread that had run for an hour, «No session open» over a
 * sequence the human had just answered (greenhouse evidence/0561, Rod: «todo sincronizado»). The ledger
 * `var/agent-sessions.jsonl` already holds everything a header, a counter, a work board and an activity
 * stream need; this folds one stream of it into one record, by the format the event store pins (one JSON
 * line per event: `stream_id`, `type`, `payload`, `seq`). LedgerRows restores versioned values before the fold.
 *
 * What the fold answers, and from which facts:
 *   goal · `session.started`, then `session.goal_changed`      mode · `session.started`, then `session.mode_changed`
 *   turns · user turns                                          steps · model calls
 *   tokens · Σ `model_returned.usage.total_tokens`              context_tokens · the LAST call's `prompt_tokens`
 *   tool_calls · `session.tool_called`                          work · the last `todo_changed` per todo
 *   activity · every event, in order                            started_by · the opening event's principal
 *   closure · the last `session.closure_derived`, until a later user turn reopens the work — with what the
 *             session rehearsed and did not apply, when the house said it ({@see Rehearsed})
 *   window · the last `session.window_composed` — the context window the run obeyed, or null
 *   state · ended › waiting (a question is open) › paused (a sequence is parked) › working (a user turn
 *           without a later answer or run termination) › idle
 *
 * A turn in the HOUSE's voice (`[house] …`, the grant notice of greenhouse decisions/0495) is kept in the activity and
 * the thread, but it is not the human's: it opens no work, counts as no turn and reopens no verdict (decisions/0513 §2).
 *
 * @phpstan-type Verdict array{verified: bool, reasons: list<string>, scope: string, seq: int, rehearsed?: array{calls: int, of_verbs_that_change_state: int, applied: false}}
 * @phpstan-type Summary array{
 *     id: string, goal: string, mode: string, state: string, turns: int, steps: int,
 *     tokens: int|float, context_tokens: int, window: ?int, tool_calls: int,
 *     work: list<array{title: string, status: string, origin: string}>, closure: ?Verdict,
 *     activity: list<array{seq: int, type: string, data: string}>, started_by: ?string,
 *     question: ?string, sequence: ?string, ended: bool
 * }
 * @phpstan-type Entry array{stream_id: string, recorded_at: ?string, seq: int, type: string, data: string, payload: array<string, mixed>}
 */
final class LedgerSession
{
    public const string PREFIX = 'agent-session:';

    /**
     * How the house's own turns begin — the same test `Milpa\AppRuntime\Agent\SeatFrontier::NOTICE_PREFIX` makes, named
     * here as a string because this package reads the ledger by its format and requires no runtime.
     */
    public const string HOUSE_VOICE = '[house] ';

    /** The event a leg records with the context window it obeys (greenhouse decisions/0513 §5). */
    public const string WINDOW_COMPOSED = 'session.window_composed';

    private string $goal = '';
    private string $mode = 'ask';
    private ?string $startedBy = null;
    private int $turns = 0;
    private int $steps = 0;
    private int|float $tokens = 0;
    private int $contextTokens = 0;
    private int $toolCalls = 0;
    private int $lastUser = 0;
    private int $lastAnswer = 0;
    private int $lastRunEnd = 0;
    private ?string $question = null;
    private ?string $sequence = null;
    private bool $ended = false;
    private ?int $window = null;

    /** @var array<string, array{title: string, status: string, origin: string}> */
    private array $todos = [];

    /** @var list<array{seq: int, type: string, data: string}> */
    private array $activity = [];

    /** @var Verdict|null */
    private ?array $closure = null;

    /**
     * Every session the ledger holds, folded, keyed by id — in the order they first appeared.
     *
     * @return array<string, Summary>
     */
    public static function all(string $file): array
    {
        return (new DesktopLedger($file))->summaries;
    }

    /**
     * One session's record from its events, in order.
     *
     * @param list<array<string, mixed>> $rows the stream's events, sorted by `seq`
     *
     * @return Summary
     */
    public static function fold(string $id, array $rows): array
    {
        return self::reduce($id, self::project($rows));
    }

    /**
     * Compute the exact activity text before discarding the model input. Even a short message or a
     * nested window can occur in the first 160 characters. The fold counts the call by its event type.
     *
     * @internal
     *
     * @template TKey of array-key
     *
     * @param iterable<TKey, array<string, mixed>> $events
     *
     * @return \Generator<TKey, Entry>
     */
    public static function project(iterable $events): \Generator
    {
        foreach ($events as $key => $event) {
            $type = (string) ($event['type'] ?? '');
            $payload = \is_array($event['payload'] ?? null) ? $event['payload'] : [];

            yield $key => [
                'stream_id' => \is_string($event['stream_id'] ?? null) ? $event['stream_id'] : '',
                'recorded_at' => \is_string($event['recorded_at'] ?? null) ? $event['recorded_at'] : null,
                'seq' => (int) ($event['seq'] ?? 0),
                'type' => $type,
                'data' => self::brief($payload),
                'payload' => $type === 'session.model_called' ? [] : $payload,
            ];
        }
    }

    /**
     * Reduce a sorted projection made by this class, never a caller-supplied preview.
     *
     * @internal
     *
     * @param iterable<Entry> $entries
     *
     * @return Summary
     */
    public static function reduce(string $id, iterable $entries): array
    {
        $session = new self();
        foreach ($entries as $entry) {
            $session->apply($entry['type'], $entry['seq'], $entry['payload']);
            $session->activity[] = ['seq' => $entry['seq'], 'type' => $entry['type'], 'data' => $entry['data']];
        }

        return $session->summary($id);
    }

    /**
     * Apply one fact to the session. Unrecognised events still have their place in the activity.
     *
     * @param array<string, mixed> $payload
     */
    private function apply(string $type, int $seq, array $payload): void
    {
        match ($type) {
            'session.started' => $this->start($payload),
            'session.goal_changed' => $this->goal = self::field($payload, 'goal', $this->goal),
            'session.mode_changed' => $this->mode = self::field($payload, 'mode', $this->mode),
            'session.turn' => $this->turn($seq, $payload),
            default => $this->work($type, $seq, $payload),
        };
    }

    /** @param array<string, mixed> $payload */
    private static function field(array $payload, string $name, string $fallback): string
    {
        return self::str($payload[$name] ?? null) ?: $fallback;
    }

    /** @param array<string, mixed> $payload */
    private function start(array $payload): void
    {
        $this->goal = self::str($payload['goal'] ?? null);
        $this->mode = self::field($payload, 'mode', 'ask');
        $this->startedBy = \is_array($payload['by'] ?? null) ? (self::str($payload['by']['id'] ?? null) ?: null) : null;
    }

    /**
     * Only a person's new request reopens the work. A house notice records a fact (decisions/0513 §2).
     *
     * @param array<string, mixed> $payload
     */
    private function turn(int $seq, array $payload): void
    {
        if (($payload['role'] ?? '') === 'assistant') {
            $this->lastAnswer = $seq;
        } elseif (!\is_string($payload['content'] ?? null) || !str_starts_with($payload['content'], self::HOUSE_VOICE)) {
            ++$this->turns;
            $this->lastUser = $seq;
            $this->closure = null;
        }
    }

    /** @param array<string, mixed> $payload */
    private function work(string $type, int $seq, array $payload): void
    {
        match ($type) {
            'session.closure_derived' => $this->closure = self::verdict($payload) + [
                'scope' => self::str($payload['scope'] ?? null),
                'seq' => $seq,
            ] + Rehearsed::beside($payload['rehearsed'] ?? null),
            'session.todo_changed' => $this->todo($payload),
            'session.model_called' => ++$this->steps,
            'session.model_returned' => $this->usage($payload['usage'] ?? null),
            'session.tool_called' => ++$this->toolCalls,
            self::WINDOW_COMPOSED => $this->windowSize($payload['tokens'] ?? null),
            default => $this->transition($type, $seq, $payload),
        };
    }

    /**
     * A run can return without an answer. Its termination closes the turn, not the session (0396/0714).
     *
     * @param array<string, mixed> $payload
     */
    private function transition(string $type, int $seq, array $payload): void
    {
        match ($type) {
            'session.question_asked' => $this->question = self::field($payload, 'question', '?'),
            'session.question_answered', 'session.answer_window_closed' => $this->question = null,
            'session.sequence_paused' => $this->sequence = self::field($payload, 'sequenceId', '?'),
            'session.sequence_resumed' => $this->sequence = null,
            'session.run_terminated' => $this->lastRunEnd = $seq,
            'session.ended' => $this->ended = true,
            default => null,
        };
    }

    /**
     * The transcript and summary read the same decision (0509 $7). Each surface keeps its own
     * scope formatting, and only the summary carries the event position.
     *
     * @internal
     *
     * @param array<string, mixed> $payload
     *
     * @return array{verified: bool, reasons: list<string>}
     */
    public static function verdict(array $payload): array
    {
        return [
            'verified' => ($payload['verified'] ?? null) === true,
            'reasons' => array_values(array_filter(
                \is_array($payload['reasons'] ?? null) ? $payload['reasons'] : [],
                static fn (mixed $reason): bool => \is_string($reason) && $reason !== '',
            )),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function todo(array $payload): void
    {
        $id = self::str($payload['id'] ?? null);
        if ($id !== '') {
            $this->todos[$id] = [
                'title' => self::field($payload, 'text', '(untitled)'),
                'status' => self::field($payload, 'status', 'pending'),
                'origin' => self::field($payload, 'origin', $this->todos[$id]['origin'] ?? 'planned'),
            ];
        }
    }

    /** Total tokens accumulate. The last reported prompt size describes the current context. */
    private function usage(mixed $usage): void
    {
        if (\is_array($usage)) {
            $this->tokens += (int) ($usage['total_tokens'] ?? 0);
            if (isset($usage['prompt_tokens'])) {
                $this->contextTokens = (int) $usage['prompt_tokens'];
            }
        }
    }

    /** Keep the last valid context window. */
    private function windowSize(mixed $tokens): void
    {
        if (\is_int($tokens) && $tokens > 0) {
            $this->window = $tokens;
        }
    }

    /** @return Summary */
    private function summary(string $id): array
    {
        $state = match (true) {
            $this->ended => 'ended',
            $this->question !== null => 'waiting',
            $this->sequence !== null => 'paused',
            $this->lastUser > max($this->lastAnswer, $this->lastRunEnd) => 'working',
            default => 'idle',
        };

        return [
            'id' => $id,
            'goal' => $this->goal,
            'mode' => $this->mode,
            'state' => $state,
            'turns' => $this->turns,
            'steps' => $this->steps,
            'tokens' => $this->tokens,
            'context_tokens' => $this->contextTokens,
            'window' => $this->window,
            'tool_calls' => $this->toolCalls,
            'work' => array_values($this->todos),
            'closure' => $this->closure,
            'activity' => $this->activity,
            'started_by' => $this->startedBy,
            'question' => $this->question,
            'sequence' => $this->sequence,
            'ended' => $this->ended,
        ];
    }

    /**
     * A payload as one short line of data — enough to read the fact, never the whole result.
     *
     * @param array<string, mixed> $payload
     */
    private static function brief(array $payload): string
    {
        $json = '';
        foreach (self::tokens($payload) as $token) {
            if ($token === false) {
                return '{}';
            }
            $json .= $token;
            if (mb_strlen($json) > 160) {
                return mb_substr($json, 0, 157) . '…';
            }
        }

        return $json;
    }

    /**
     * Stop at the first token crossing the preview boundary. A JSON escape can
     * expand a character but never shorten it. Preserve PHP's list/object choice
     * before taking a prefix, including numeric keys in a non-list object.
     *
     * @return \Generator<int, string|false>
     */
    private static function tokens(mixed $value): \Generator
    {
        if (!\is_array($value)) {
            yield json_encode(\is_string($value) ? mb_substr($value, 0, 161) : $value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);

            return;
        }

        $list = array_is_list($value);
        yield $list ? '[' : '{';
        foreach ($value as $key => $item) {
            if ($key !== array_key_first($value)) {
                yield ',';
            }
            if (!$list) {
                yield from self::tokens((string) $key);
                yield ':';
            }
            yield from self::tokens($item);
        }
        yield $list ? ']' : '}';
    }

    private static function str(mixed $value): string
    {
        return \is_string($value) ? trim($value) : (\is_int($value) || \is_float($value) ? (string) $value : '');
    }
}
