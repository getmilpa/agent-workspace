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

use Milpa\Agent\SessionFile;
use Milpa\AgentWorkspace\Data\LedgerRows;
use Milpa\AgentWorkspace\Data\LedgerSession;
use Milpa\EventStore\DeltaCodec;
use Milpa\EventStore\Event;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class LedgerRowsTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = tempnam(sys_get_temp_dir(), 'desktop-ledger-');
    }

    protected function tearDown(): void
    {
        unlink($this->path);
    }

    public function testRealDeltasAreExpandedBeforeTheExactUnicodePreviewAndTranscriptFilter(): void
    {
        $store = SessionFile::open($this->path, writeV2: true);
        $prefix = '{"window":["';
        $fit = str_repeat('苗', 160 - \strlen($prefix . '"]}'));
        $stream = LedgerSession::PREFIX . 'ui';
        $events = [
            new Event($stream, 'session.started', ['goal' => 'Read'], 1, null),
            new Event($stream, 'session.model_called', ['messages' => ['Sí/🌱'], 'window' => ['京都']], 2),
            new Event($stream, 'session.model_called', ['window' => [$fit]], 3),
            new Event('other', 'session.model_called', ['window' => ['another base']], 4),
            new Event($stream, 'session.model_called', ['window' => [$fit, '界']], 5),
        ];
        foreach ($events as $event) {
            $store->append($event);
        }
        $bytes = file_get_contents($this->path);
        self::assertStringContainsString('"mode":"delta"', $bytes);
        $rows = iterator_to_array(LedgerRows::events($this->path), false);
        self::assertSame([$events[0]->toArray(), $events[1]->toArray(), $events[2]->toArray(), $events[4]->toArray()], $rows);
        $session = LedgerSession::all($this->path)['ui'];
        self::assertSame(3, $session['steps']);
        self::assertSame([
            '{"goal":"Read"}',
            '{"messages":["Sí/🌱"],"window":["京都"]}',
            $prefix . $fit . '"]}',
            $prefix . $fit . '…',
        ], array_column($session['activity'], 'data'));
        self::assertSame([$events[0]->toArray()], LedgerRows::transcript($this->path, 'ui'));
        self::assertSame($bytes, file_get_contents($this->path));
    }

    public function testARejectedEnvelopeBreaksItsChainBeforeFilteringAndANewLiteralRecovers(): void
    {
        $store = SessionFile::open($this->path, writeV2: true);
        $stream = LedgerSession::PREFIX . 'ui';
        $input = ['messages' => [str_repeat('a', 1024)], 'window' => ['a']];
        $store->append(new Event($stream, 'session.model_called', $input, 1));
        $store->append(new Event($stream, 'session.model_called', $input, 2));
        [$literal, $delta] = file($this->path);
        self::assertStringContainsString('"mode":"delta"', $delta);
        $record = json_decode($literal, true, flags: \JSON_THROW_ON_ERROR);
        $bad = $record;
        $bad['codec']['window']['sha256'] = str_repeat('0', 64);
        $partial = $record;
        $partial['payload']['window'] = null;
        unset($partial['codec']['window']);
        foreach ([$bad, $partial, ['v' => false] + $record, ['v' => 9, 'stream_id' => 'other'] + $record] as $invalid) {
            $bytes = $literal . json_encode($invalid, \JSON_THROW_ON_ERROR) . "\n" . $delta . $literal . $delta;
            file_put_contents($this->path, $bytes);
            $rows = iterator_to_array(LedgerRows::events($this->path), false);
            self::assertSame([1, 1, 2], array_column($rows, 'seq'));
            self::assertSame([$input, $input, $input], array_column($rows, 'payload'));
            self::assertSame(3, LedgerSession::all($this->path)['ui']['steps']);
            self::assertSame($bytes, file_get_contents($this->path));
        }
    }

    public function testAnActiveIteratorReleasesTheLockAndIgnoresTheAppendedSuffix(): void
    {
        file_put_contents($this->path, '{"stream_id":"agent-session:lock","seq":1}');
        $handle = fopen($this->path, 'r+');
        try {
            $rows = LedgerRows::events($this->path);
            self::assertSame('lock', $rows->key());
            self::assertTrue(flock($handle, LOCK_SH | LOCK_NB));
            flock($handle, LOCK_UN);
            $start = hrtime(true);
            self::assertTrue(flock($handle, LOCK_EX | LOCK_NB));
            self::assertLessThan(10_000_000, hrtime(true) - $start);
            fseek($handle, 0, \SEEK_END);
            fwrite($handle, "\n" . '{"stream_id":"agent-session:lock","seq":2}' . "\n");
            fflush($handle);
            flock($handle, LOCK_UN);
            $rows->next();
            self::assertFalse($rows->valid());
            self::assertSame([1, 2], array_column(iterator_to_array(LedgerRows::events($this->path), false), 'seq'));
            self::assertTrue(flock($handle, LOCK_EX | LOCK_NB));
        } finally {
            fclose($handle);
        }
    }

    public function testClosingAnIteratorEarlyReleasesItsHandle(): void
    {
        file_put_contents($this->path, '{"stream_id":"agent-session:one","seq":1}');
        $rows = LedgerRows::events($this->path);
        self::assertSame('one', $rows->key());
        unset($rows);
        $writer = fopen($this->path, 'r+');
        self::assertTrue(flock($writer, LOCK_EX | LOCK_NB));
        fclose($writer);
    }

    public function testAChangedPrefixCannotBecomeACompletedFold(): void
    {
        $first = '{"stream_id":"agent-session:one","seq":1}' . "\n";
        $bytes = $first . '{"stream_id":"agent-session:two","seq":2}';
        foreach (['shorter', 'overwritten', 'replaced'] as $change) {
            file_put_contents($this->path, $bytes);
            $rows = LedgerRows::events($this->path);
            self::assertSame('one', $rows->key());
            if ($change === 'replaced') {
                file_put_contents($this->path . '.new', $bytes);
                rename($this->path . '.new', $this->path);
            } else {
                file_put_contents($this->path, $change === 'shorter' ? $first : str_replace('one', 'new', $bytes));
            }
            try {
                while ($rows->valid()) {
                    $rows->next();
                }
                self::fail('Accepted a changed snapshot: ' . $change);
            } catch (\RuntimeException $error) {
                self::assertStringContainsString('ledger', $error->getMessage());
            }
            self::assertSame($change === 'shorter' ? 1 : 2, iterator_count(LedgerRows::events($this->path)));
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testWithoutEventStoreOnlyUnversionedRowsAreVisible(): void
    {
        $legacy = ['stream_id' => 'agent-session:old', 'type' => 'session.turn', 'payload' => ['role' => 'user'], 'seq' => 1];
        foreach ([$legacy, ['v' => null] + $legacy, ['v' => 2] + $legacy, ['codec' => false] + $legacy] as $row) {
            file_put_contents($this->path, json_encode($row, \JSON_THROW_ON_ERROR) . "\n", \FILE_APPEND);
        }
        file_put_contents($this->path, "\nnull\n{\"seq\":", \FILE_APPEND);
        self::assertTrue(class_exists(LedgerRows::class) && class_exists(LedgerSession::class));
        self::assertFalse(class_exists(DeltaCodec::class, false));
        $loaders = spl_autoload_functions();
        try {
            foreach ($loaders as $loader) {
                spl_autoload_unregister($loader);
            }
            $read = iterator_to_array(LedgerRows::events($this->path), false);
        } finally {
            foreach ($loaders as $loader) {
                spl_autoload_register($loader);
            }
        }
        self::assertSame([$legacy], $read);
    }
}
