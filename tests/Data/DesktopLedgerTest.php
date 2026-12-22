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

use Milpa\Agent\PendingQuestion;
use Milpa\Agent\SessionFile;
use Milpa\Agent\SessionStore;
use Milpa\AgentWorkspace\Data\DesktopData;
use Milpa\AgentWorkspace\Data\LedgerSession;
use Milpa\EventStore\CorruptEventException;
use Milpa\EventStore\Event;
use Milpa\Runtime\Kernel;
use PHPUnit\Framework\TestCase;

final class DesktopLedgerTest extends TestCase
{
    private string $root;
    private string $file;
    private DesktopData $data;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/desktop-view-' . bin2hex(random_bytes(8));
        mkdir($this->root . '/var', 0700, true);
        $this->file = $this->root . '/var/agent-sessions.jsonl';
        $kernel = Kernel::boot(['root' => $this->root, 'plugins' => []]);
        $kernel->container()->registerService(Kernel::class, $kernel);
        $this->data = new DesktopData($kernel->container());
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
        rmdir($this->root . '/var');
        rmdir($this->root);
    }

    public function testOneProjectionMatchesBothNativeAndDesktopReadersAndSeesTheNextAppend(): void
    {
        self::assertSame([], $this->data->ledgerSessions());
        $log = SessionFile::open($this->file, writeV2: true);
        $store = new SessionStore($log);
        $stream = SessionStore::PREFIX . '07';
        $store->start('07', 'Inspect');
        $store->start('7', 'Other');
        $log->appendNext('other', 'session.turn', ['content' => 'unrelated']);
        $store->recordTurn('07', 'user', 'Hello');
        $input = ['messages' => [str_repeat('🌱', 4096)], 'window' => [['short']]];
        $log->appendNext($stream, 'session.model_called', $input);
        $log->appendNext($stream, 'session.model_called', $input);
        $store->ask('07', new PendingQuestion('verify', 'Ready?', why: '{"operation":"check"}'));
        $bytes = file_get_contents($this->file);
        self::assertStringContainsString('"mode":"delta"', $bytes);
        $transcript = $this->data->transcript('07');
        self::assertSame(['user', 'question'], array_column($transcript, 'kind'));
        self::assertSame(LedgerSession::all($this->file), $this->data->ledgerSessions());
        self::assertSame(2, $this->data->session('07')['steps']);
        self::assertSame(['07'], array_column($this->data->pendingDecisions(), 'session'));
        self::assertSame([], $this->data->declaredSequences());
        $expected = SessionFile::open($this->file)->replayWithoutPayload('session.model_called', $stream)[$stream];
        self::assertSame(serialize($expected), serialize($this->data->deliveryEvents($this->root, '07')));
        self::assertSame([], $this->data->deliveryEvents($this->root, 'missing'));
        self::assertNull($this->data->deliveryEvents($this->root . '/other', '07'));
        self::assertSame($bytes, file_get_contents($this->file));

        $store->recordTurn('07', 'assistant', 'Updated');
        self::assertSame(['user', 'question', 'agent'], array_column($this->data->transcript('07'), 'kind'));
        self::assertSame(['verify'], array_column($this->data->pendingDecisions(), 'question_id'));
        self::assertSame([], $this->data->transcript('7'));
    }

    public function testAnInvalidEnvelopeDoesNotTurnTheTolerantDisplayIntoNativeAuthority(): void
    {
        $store = new SessionStore(SessionFile::open($this->file));
        $store->start('active', 'Read');
        file_put_contents($this->file, '{"stream_id":"unrelated","v":8}' . "\n", \FILE_APPEND);
        self::assertSame('Read', $this->data->session('active')['goal']);
        self::assertNull($this->data->deliveryEvents($this->root, 'active'));
        $this->expectException(CorruptEventException::class);
        $this->data->pendingDecisions();
    }

    public function testProjectionCannotHideAMalformedModelPayload(): void
    {
        $row = (new Event('agent-session:active', 'session.model_called', [], 1))->toArray();
        $row['payload'] = 'not a list';
        file_put_contents($this->file, json_encode($row, \JSON_THROW_ON_ERROR));
        self::assertSame(1, $this->data->session('active')['steps']);
        self::assertNull($this->data->deliveryEvents($this->root, 'active'));
        $this->expectException(\TypeError::class);
        $this->data->pendingDecisions();
    }

    public function testReplacementWithIdenticalLengthAndATruncationInvalidateTheReading(): void
    {
        $event = new Event('agent-session:old', 'session.started', ['goal' => 'Review'], 1);
        $bytes = json_encode($event->toArray(), \JSON_THROW_ON_ERROR);
        file_put_contents($this->file, $bytes);
        self::assertSame(['old'], array_keys($this->data->ledgerSessions()));
        file_put_contents($this->file . '.new', str_replace('old', 'new', $bytes));
        rename($this->file . '.new', $this->file);
        self::assertSame(['new'], array_keys($this->data->ledgerSessions()));
        file_put_contents($this->file, '');
        self::assertSame([], $this->data->ledgerSessions());
        self::assertSame([], $this->data->pendingDecisions());
    }
}
