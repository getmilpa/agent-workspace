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

namespace Milpa\AgentWorkspace\Tests\Data;

use Milpa\AgentWorkspace\Data\DesktopData;
use Milpa\AgentWorkspace\Data\LedgerSession;
use Milpa\Container\DIContainer;
use PHPUnit\Framework\TestCase;

/**
 * ONE SESSION, FOLDED FROM THE LEDGER (greenhouse evidence/0561, Rod: «todo sincronizado»).
 *
 * Every figure a surface shows must come from the agent's own facts, by the rules the docblock of the
 * fold states — and the state word must follow the session through its life: idle, working, waiting,
 * paused, ended.
 */
final class LedgerSessionTest extends TestCase
{
    /** A returned invocation is settled even without an answer; a later user turn is still live. */
    public function testRunTerminationDoesNotCloseTheSessionOrAFollowingTurn(): void
    {
        $turn = ['session.turn', ['role' => 'user', 'content' => 'go']];
        foreach (['output_truncated', 'interrupted', 'error', 'unknown', 'final_answer'] as $reason) {
            $ended = [$turn, ['session.run_terminated', ['reason' => $reason, 'receipt' => null]]];
            $record = LedgerSession::fold('s', self::rows('s', $ended));
            self::assertSame('idle', $record['state'], $reason);
            self::assertFalse($record['ended'], 'the session remains resumable');
            self::assertSame(1, $record['turns']);
            self::assertSame('working', LedgerSession::fold('s', self::rows('s', [...$ended, $turn]))['state']);
            self::assertSame('waiting', LedgerSession::fold('s', self::rows('s', [$turn, ['session.question_asked', ['question' => 'May I?']], $ended[1]]))['state']);
            self::assertSame('paused', LedgerSession::fold('s', self::rows('s', [$turn, ['session.sequence_paused', ['sequenceId' => 'deploy']], $ended[1]]))['state']);
            self::assertSame('ended', LedgerSession::fold('s', self::rows('s', [...$ended, ['session.ended', ['because' => 'human ended the session']]]))['state']);
        }
    }

    /** @param list<array{0: string, 1: array<string, mixed>}> $events */
    private static function rows(string $sid, array $events, int $from = 1): array
    {
        $out = [];
        foreach ($events as $i => [$type, $payload]) {
            $out[] = ['stream_id' => 'agent-session:' . $sid, 'type' => $type, 'payload' => $payload, 'seq' => $from + $i];
        }

        return $out;
    }

    public function testItFoldsGoalModeCountersTokensWorkAndActivityFromTheFacts(): void
    {
        $record = LedgerSession::fold('desk-1', self::rows('desk-1', [
            ['session.started', ['goal' => 'run the rollout sequence', 'mode' => 'ask', 'by' => ['id' => 'actor:passkey:YkS3', 'verified' => true]]],
            ['session.turn', ['role' => 'user', 'content' => 'run the rollout sequence']],
            ['session.model_called', []],
            ['session.model_returned', ['usage' => ['prompt_tokens' => 900, 'completion_tokens' => 100, 'total_tokens' => 1000]]],
            ['session.tool_called', ['tool' => 'house_context', 'ok' => true, 'result' => '{}']],
            ['session.todo_changed', ['id' => 't1', 'text' => 'List the plugins', 'status' => 'pending', 'origin' => 'planned']],
            ['session.model_called', []],
            ['session.model_returned', ['usage' => ['prompt_tokens' => 1500, 'total_tokens' => 1700]]],
            ['session.todo_changed', ['id' => 't1', 'text' => 'List the plugins', 'status' => 'done']],
            ['session.mode_changed', ['mode' => 'auto']],
            ['session.goal_changed', ['goal' => 'roll it out']],
            ['session.turn', ['role' => 'assistant', 'content' => 'Done.']],
        ]));

        self::assertSame('desk-1', $record['id']);
        self::assertSame('roll it out', $record['goal'], 'the last goal_changed wins');
        self::assertSame('auto', $record['mode'], 'the last mode_changed wins');
        self::assertSame('actor:passkey:YkS3', $record['started_by']);
        self::assertSame(1, $record['turns'], 'user turns only');
        self::assertSame(2, $record['steps'], 'one per model call');
        self::assertSame(2700, $record['tokens'], 'Σ total_tokens');
        self::assertSame(1500, $record['context_tokens'], 'the LAST prompt');
        self::assertSame(1, $record['tool_calls']);
        self::assertSame([['title' => 'List the plugins', 'status' => 'done', 'origin' => 'planned']], $record['work'], 'the last change per todo, origin kept from birth');
        self::assertSame('idle', $record['state'], 'answered: idle');
        self::assertCount(12, $record['activity']);
        self::assertSame('session.tool_called', $record['activity'][4]['type']);
        self::assertSame(5, $record['activity'][4]['seq']);
        self::assertStringContainsString('house_context', $record['activity'][4]['data']);
    }

    public function testTheStateFollowsTheSessionThroughItsLife(): void
    {
        $started = [['session.started', ['goal' => 'g', 'mode' => 'ask']]];
        $asked = [...$started, ['session.turn', ['role' => 'user', 'content' => 'go']]];
        self::assertSame('idle', LedgerSession::fold('s', self::rows('s', $started))['state']);
        self::assertSame('working', LedgerSession::fold('s', self::rows('s', $asked))['state'], 'a user turn without an answer yet');
        self::assertSame('idle', LedgerSession::fold('s', self::rows('s', [...$asked, ['session.turn', ['role' => 'assistant', 'content' => 'ok']]]))['state']);
        self::assertSame('waiting', LedgerSession::fold('s', self::rows('s', [...$asked, ['session.question_asked', ['id' => 'perm:x', 'question' => 'May I?']]]))['state']);
        self::assertSame('idle', LedgerSession::fold('s', self::rows('s', [...$asked, ['session.question_asked', ['id' => 'perm:x', 'question' => 'May I?']], ['session.question_answered', ['id' => 'perm:x', 'answer' => 'sí']], ['session.turn', ['role' => 'assistant', 'content' => 'ok']]]))['state']);
        self::assertSame('paused', LedgerSession::fold('s', self::rows('s', [...$started, ['session.sequence_paused', ['sequenceId' => 'deploy', 'nextIndex' => 1]]]))['state']);
        self::assertSame('idle', LedgerSession::fold('s', self::rows('s', [...$started, ['session.sequence_paused', ['sequenceId' => 'deploy']], ['session.sequence_resumed', ['sequenceId' => 'deploy']]]))['state']);
        self::assertSame('ended', LedgerSession::fold('s', self::rows('s', [...$asked, ['session.ended', ['because' => 'done']]]))['state'], 'ended outranks everything');
    }

    /** THE CONTROL for the counters: a provider that spoke no usage leaves zero, not an invention. */
    public function testSilentUsageIsZeroAndAnEmptyStreamIsAnEmptyRecord(): void
    {
        $quiet = LedgerSession::fold('q', self::rows('q', [['session.started', ['goal' => 'g']], ['session.model_called', []], ['session.model_returned', ['model' => 'x']]]));
        self::assertSame(0, $quiet['tokens']);
        self::assertSame(0, $quiet['context_tokens']);
        self::assertSame(1, $quiet['steps']);

        $empty = LedgerSession::fold('e', []);
        self::assertSame('', $empty['goal']);
        self::assertSame('idle', $empty['state']);
        self::assertSame([], $empty['work']);
    }

    public function testTokenTotalsKeepTheNativeSumWhenTheyExceedAnInteger(): void
    {
        $usage = ['session.model_returned', ['usage' => ['total_tokens' => \PHP_INT_MAX]]];
        $record = LedgerSession::fold('large', self::rows('large', [$usage, $usage]));
        self::assertSame(\PHP_INT_MAX + \PHP_INT_MAX, $record['tokens']);
    }

    public function testAllReadsEveryStreamOfTheFileOnceAndIgnoresWhatIsNotASession(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ledger');
        $rows = [
            ['stream_id' => 'agent-session:desk-b', 'type' => 'session.started', 'payload' => ['goal' => 'second'], 'seq' => 3],
            ['stream_id' => 'agent-session:desk-a', 'type' => 'session.started', 'payload' => ['goal' => 'first'], 'seq' => 1],
            ['stream_id' => 'something-else:x', 'type' => 'other', 'payload' => [], 'seq' => 2],
            ['stream_id' => 'agent-session:desk-a', 'type' => 'session.turn', 'payload' => ['role' => 'user', 'content' => 'hi'], 'seq' => 4],
        ];
        file_put_contents($file, implode("\n", array_map(static fn (array $r): string => json_encode($r, \JSON_THROW_ON_ERROR), $rows)) . "\nnot json\n");

        $all = LedgerSession::all($file);
        self::assertSame(['desk-b', 'desk-a'], array_keys($all), 'in order of first appearance, sessions only');
        self::assertSame('first', $all['desk-a']['goal']);
        self::assertSame('working', $all['desk-a']['state']);
        self::assertSame([], LedgerSession::all($file . '.missing'));

        unlink($file);
    }

    public function testActivityMatchesJsonAtEveryBoundaryAndOnlyAllocatesThePreview(): void
    {
        $payloads = [
            [], ['nested' => [null, true, false, 0, -0.0, 1.0, 1.2e-17]],
            [0 => 'first', 1 => str_repeat('苗', 170), 'name' => 'not a list'],
            [str_repeat('界', 192) => 'value'], ['1' => ["\0" => "\t/\r\\\"\n\u{2028}\u{2029}"]],
            ['window' => array_fill(0, 200, ['id' => 1, 'message' => '🙂'])],
        ];
        foreach (range(120, 170) as $length) {
            $payloads[] = ['messages' => [['body' => str_repeat('🌱', $length) . "\n\""]]];
        }
        foreach ($payloads as $payload) {
            $json = json_encode($payload, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
            $activity = LedgerSession::fold('preview', self::rows('preview', [['session.model_called', $payload]]))['activity'];
            self::assertSame(mb_strlen($json) > 160 ? mb_substr($json, 0, 157) . '…' : $json, $activity[0]['data']);
        }
        $rows = self::rows('preview', [['session.model_called', ['messages' => [str_repeat('a', 4 * 1024 * 1024)]]]]);
        memory_reset_peak_usage();
        $start = memory_get_usage();
        $session = LedgerSession::fold('preview', $rows);
        $extra = memory_get_peak_usage() - $start;
        self::assertStringEndsWith('…', $session['activity'][0]['data']);
        self::assertLessThan(512 * 1024, $extra);
    }

    public function testActivityUsesTheOriginalModelInputAtTheUnicodePreviewBoundary(): void
    {
        $short = ['messages' => [['role' => 'user', 'content' => '¿café/🌱?']], 'window' => ['東京']];
        $prefix = '{"window":["';
        $suffix = '"]}';
        $fit = str_repeat('苗', 160 - \strlen($prefix . $suffix));
        $rows = self::rows('thread', [
            ['session.model_called', $short],
            ['session.model_called', ['window' => [$fit]]],
            ['session.model_called', ['window' => [$fit . '界']]],
        ]);
        $rows[0]['data'] = 'untrusted preview';
        $before = $rows;
        $expected = [
            '{"messages":[{"role":"user","content":"¿café/🌱?"}],"window":["東京"]}',
            $prefix . $fit . $suffix,
            $prefix . $fit . '…',
        ];
        $record = LedgerSession::fold('thread', $rows);
        self::assertSame($expected, array_column($record['activity'], 'data'));
        self::assertSame(3, $record['steps']);
        self::assertSame($before, $rows);

        $file = tempnam(sys_get_temp_dir(), 'ledger-');
        try {
            $bytes = implode("\n", array_map(static fn (array $row): string => json_encode($row, \JSON_THROW_ON_ERROR), array_reverse($rows)));
            file_put_contents($file, $bytes);
            self::assertSame(['thread' => $record], LedgerSession::all($file));
            self::assertSame($bytes, file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testTheBoardAndTranscriptReleaseEachModelInputAsTheyRead(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ledger-');
        try {
            $input = ['messages' => [str_repeat('x', 128 * 1024)]];
            for ($seq = 1; $seq <= 96; ++$seq) {
                $row = self::rows('large', [['session.model_called', $input]], $seq)[0];
                file_put_contents($file, json_encode($row, \JSON_THROW_ON_ERROR) . "\n", \FILE_APPEND);
            }
            $desktop = new DesktopData(new DIContainer(), ledgerPath: $file);
            memory_reset_peak_usage();
            $start = memory_get_usage();
            $session = LedgerSession::all($file)['large'];
            $thread = $desktop->transcript('large');
            $extra = memory_get_peak_usage() - $start;

            self::assertSame(96, $session['steps']);
            self::assertCount(96, $session['activity']);
            self::assertSame([], $thread);
            self::assertLessThan(filesize($file) / 2, $extra, 'Neither reader needs the entire ledger in memory.');
        } finally {
            unlink($file);
        }
    }

    public function testNestedActivityAndDecisionRowsUseTheOriginalDataInSequenceOrder(): void
    {
        $inputs = [
            ['window' => [['text' => str_repeat("Ñ \"🤝\\\n/", 90)], '界']],
            ['messages' => [[0, -0.0, 1, 1.0, true, false, null, '001', ["\u{2028}" => '/']]]],
            ['k' => [1 => 'one', 0 => 'zero'], 'mixed' => [[], ['x' => '🌱']]],
            [str_repeat('ñ/', 200) => 'after the cut'],
        ];
        $rows = self::rows('open', [
            ...array_map(static fn (array $p): array => ['session.model_called', $p], $inputs),
            ['session.question_asked', ['question' => 'Ready?', 'id' => 'q', 'why' => 'reason', 'options' => [false, '0', '', 'sí']]],
            ['session.question_answered', ['id' => 'q', 'answer' => 'sí', 'by' => ['id' => 'owner']]],
            ['session.compacted', ['through' => 5, 'summary' => '🌱']],
            ['session.turn', ['content' => '  after  ']],
        ]);
        $file = tempnam(sys_get_temp_dir(), 'ledger-');
        try {
            $bytes = implode("\r\n", array_map(static fn (array $row): string => json_encode(
                $row,
                \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION,
            ), array_reverse($rows)));
            file_put_contents($file, $bytes);
            $desktop = new DesktopData(new DIContainer(), ledgerPath: $file);
            $activity = $desktop->session('open')['activity'];
            foreach ($inputs as $index => $input) {
                $json = json_encode($input, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
                self::assertSame(mb_strlen($json) > 160 ? mb_substr($json, 0, 157) . '…' : $json, $activity[$index]['data']);
            }
            self::assertSame([
                ['kind' => 'question', 'text' => 'Ready?', 'id' => 'q', 'reason' => '', 'why' => 'reason', 'options' => ['0', 'sí']],
                ['kind' => 'answered', 'id' => 'q', 'answer' => 'sí', 'by' => 'owner'],
                ['kind' => 'compacted', 'through' => 5, 'summary' => '🌱'],
                ['kind' => 'user', 'text' => '  after  '],
            ], $desktop->transcript('open'));
            self::assertSame($bytes, file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    public function testTheBoardAndThreadKeepStableOrderAndExactSessionIds(): void
    {
        $rows = self::rows('7', [
            ['session.turn', ['role' => 'user', 'content' => 'first']],
            ['session.model_called', ['messages' => ['private input']]],
            ['session.turn', ['role' => 'assistant', 'content' => 'second']],
            ['session.unknown', ['note' => 'activity only']],
        ]);
        $rows[2]['seq'] = $rows[1]['seq'];
        $other = self::rows('07', [['session.turn', ['role' => 'user', 'content' => 'other']]]);
        $file = tempnam(sys_get_temp_dir(), 'ledger-');
        try {
            $mixed = [$rows[1], $other[0], $rows[2], $rows[0], $rows[3]];
            $bytes = implode("\r\n", array_map(static fn (array $row): string => json_encode($row, \JSON_THROW_ON_ERROR), $mixed));
            file_put_contents($file, "null\n42\n\n{\"stream_id\":7}\n" . $bytes . "\n{\"stream_id\":");
            $all = LedgerSession::all($file);
            self::assertSame([7, '07'], array_keys($all));
            self::assertSame(LedgerSession::fold('7', $rows), $all[7]);
            self::assertSame(LedgerSession::fold('07', $other), $all['07']);
            $desktop = new DesktopData(new DIContainer(), ledgerPath: $file);
            self::assertSame([['kind' => 'user', 'text' => 'first'], ['kind' => 'agent', 'text' => 'second']], $desktop->transcript('7'));
            self::assertSame([['kind' => 'user', 'text' => 'other']], $desktop->transcript('07'));
            self::assertSame([], $desktop->transcript('absent'));
            self::assertSame([], $desktop->transcript(''));
            self::assertSame([], LedgerSession::all(''));
        } finally {
            unlink($file);
        }
    }
}
