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
 * Project the facts a reader can see, preserving event order and the position of each refusal.
 * The caller owns the ledger and the house's judgement about the refused calls.
 *
 * @internal
 */
final class LedgerTranscript
{
    /**
     * Place a refusal directly under the tool call that caused it.
     *
     * @param list<array<string, mixed>>                                                     $rows
     * @param array<int, array{seq: int, tool: string, plugin: ?string, permission: string}> $unseated
     *
     * @return list<array<string, mixed>>
     */
    public static function rows(array $rows, array $unseated): array
    {
        $out = [];
        foreach ($rows as $event) {
            $row = self::entry($event['type'] ?? '', $event['seq'] ?? 0, \is_array($event['payload'] ?? null) ? $event['payload'] : []);
            if ($row === null) {
                continue;
            }
            $out[] = $row;
            if ($row['kind'] === 'tool' && isset($unseated[$row['seq']])) {
                $out[] = ['kind' => 'no_frontier'] + $unseated[$row['seq']];
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $p
     *
     * @return array<string, mixed>|null
     */
    private static function entry(mixed $type, mixed $seq, array $p): ?array
    {
        return match ($type) {
            // House notices are recorded as turns so the model can read them (0495, 0563).
            'session.turn' => self::turn($p),
            // The ledger position lets a live page identify the calls it already painted (0609).
            'session.tool_called' => [
                'kind' => 'tool',
                'name' => self::field($p, 'tool') ?: 'tool',
                'result' => self::field($p, 'result'),
                'seq' => (int) $seq,
            ],
            'session.question_asked' => self::question($p),
            'session.compacted' => [
                'kind' => 'compacted',
                'through' => (int) ($p['through'] ?? 0),
                'summary' => self::field($p, 'summary'),
            ],
            // The house verdict and rehearsal belong beside the answer they judged (0509, 0605).
            'session.closure_derived' => [
                'kind' => 'closure',
                ...LedgerSession::verdict($p),
                'scope' => self::field($p, 'scope'),
            ] + Rehearsed::beside($p['rehearsed'] ?? null),
            default => self::transition($type, $p),
        };
    }

    /**
     * @param array<string, mixed> $p
     *
     * @return array<string, mixed>|null
     */
    private static function transition(mixed $type, array $p): ?array
    {
        return match ($type) {
            // Name the question so a later reader can retire the right controls (0258).
            'session.question_answered' => [
                'kind' => 'answered',
                'id' => self::field($p, 'id'),
                'answer' => self::field($p, 'answer'),
                'by' => self::field((array) ($p['by'] ?? null), 'id'),
            ],
            'session.sequence_paused' => ['kind' => 'sequence_paused', 'sequence' => self::field($p, 'sequenceId')],
            'session.sequence_resumed' => ['kind' => 'sequence_resumed', 'sequence' => self::field($p, 'sequenceId')],
            // Keep terminal failures visible even when no answer was recorded (0536).
            'session.run_terminated' => ($p['reason'] ?? null) === 'failed' ? self::runFailed($p['cause'] ?? null) : null,
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $p
     *
     * @return array{kind: string, text: string}
     */
    private static function turn(array $p): array
    {
        $text = self::field($p, 'content');
        $kind = match (true) {
            ($p['role'] ?? '') === 'assistant' => 'agent',
            str_starts_with($text, LedgerSession::HOUSE_VOICE) => 'notice',
            default => 'user',
        };

        return ['kind' => $kind, 'text' => $text];
    }

    /**
     * A parked question keeps the same choices and reason after a reload (0254).
     *
     * @param array<string, mixed> $p
     *
     * @return array<string, mixed>
     */
    private static function question(array $p): array
    {
        return [
            'kind' => 'question',
            'text' => self::field($p, 'question'),
            'id' => self::field($p, 'id'),
            'reason' => self::field($p, 'reason'),
            'why' => self::field($p, 'why'),
            'options' => array_values(array_filter(
                \is_array($p['options'] ?? null) ? $p['options'] : [],
                static fn (mixed $option): bool => \is_string($option) && $option !== '',
            )),
        ];
    }

    /** @param array<string, mixed> $payload */
    private static function field(array $payload, string $key): string
    {
        return \is_scalar($payload[$key] ?? null) ? (string) $payload[$key] : '';
    }

    /**
     * A failed run's row: the endpoint's cause as milpa/ai-gateway records it (`provider_refused` with its status,
     * `provider_unreachable`), or an empty cause — a failure the thread still shows, without inventing why.
     *
     * @return array{kind: 'run_failed', cause: string, status: int|null, endpoint: string}
     */
    private static function runFailed(mixed $cause): array
    {
        if (!\is_array($cause) || !\in_array($cause['kind'] ?? null, ['provider_refused', 'provider_unreachable'], true)) {
            return ['kind' => 'run_failed', 'cause' => '', 'status' => null, 'endpoint' => ''];
        }

        return [
            'kind' => 'run_failed',
            'cause' => $cause['kind'],
            'status' => $cause['kind'] === 'provider_refused' && \is_int($cause['status'] ?? null) ? $cause['status'] : null,
            'endpoint' => \is_string($cause['endpoint'] ?? null) ? $cause['endpoint'] : '',
        ];
    }
}
