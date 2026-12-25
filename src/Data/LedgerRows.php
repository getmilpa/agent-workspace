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

use Milpa\EventStore\CorruptEventException;
use Milpa\EventStore\DeltaCodec;

/**
 * Stream the Desktop's session events without retaining the JSONL file.
 *
 * @internal
 */
final class LedgerRows
{
    /**
     * Yield only session rows, keyed by their unprefixed id. The file can contain unrelated streams
     * or a partial last line. Decode before filtering so a damaged chain on any stream
     * invalidates its bases, even during a transcript read. No yield holds a file lock.
     *
     * The generator's return value says whether a strict native fold may safely
     * use this view. Otherwise that reader applies its own error policy to the file.
     *
     * @return \Generator<string, array<string, mixed>, mixed, bool>
     */
    public static function events(string $file): \Generator
    {
        $codec = class_exists(DeltaCodec::class)
            ? new DeltaCodec(['session.model_called' => ['messages', 'window']])
            : null;
        $complete = true;
        foreach (self::lines($file) as $line) {
            $row = self::decode($line, $codec);
            $complete = $complete && self::native($row);
            $stream = $row['stream_id'] ?? null;
            if (\is_array($row) && \is_string($stream) && str_starts_with($stream, LedgerSession::PREFIX)) {
                yield substr($stream, \strlen(LedgerSession::PREFIX)) => $row;
            }
        }

        return $complete;
    }

    /**
     * Check every original field before projecting, including unrelated streams.
     * The tolerant transcript may still use an incomplete legacy record.
     *
     * @param array<string, mixed>|null $row
     */
    private static function native(?array $row): bool
    {
        return isset($row['stream_id'], $row['type'], $row['payload'], $row['seq'])
            && \is_string($row['stream_id']) && \is_string($row['type'])
            && \is_array($row['payload']) && \is_int($row['seq'])
            && (!isset($row['recorded_at']) || (\is_string($row['recorded_at']) && date_create_immutable($row['recorded_at']) !== false));
    }

    /**
     * Wait for any in-flight append and capture the end under its lock. Verify the
     * prefix before publishing a completed fold, even when a rewrite kept its size.
     *
     * @return \Generator<int, string>
     */
    private static function lines(string $file): \Generator
    {
        if ($file === '' || !is_file($file)) {
            return;
        }
        $handle = fopen($file, 'rb') ?: throw new \RuntimeException('Unable to open the session ledger.');

        try {
            flock($handle, LOCK_SH) ?: throw new \RuntimeException('Unable to lock the session ledger.');
            $stat = fstat($handle) ?: throw new \RuntimeException('Unable to measure the session ledger.');
            flock($handle, LOCK_UN) ?: throw new \RuntimeException('Unable to release the session ledger.');
            $digest = self::fingerprint($handle, $stat['size']);
            $seen = hash_init('xxh128');
            while (($left = $stat['size'] - ftell($handle)) > 0) {
                $line = stream_get_line($handle, $left, "\n");
                if ($line === false) {
                    throw new \RuntimeException('Incomplete session ledger read.');
                }
                hash_update($seen, \strlen($line) === $left ? $line : $line . "\n");

                yield $line;
            }
            self::verify($handle, $file, $stat, $digest, hash_final($seen));
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param resource                             $handle
     * @param array{dev: int, ino: int, size: int} $stat
     */
    private static function verify($handle, string $file, array $stat, string $digest, string $seen): void
    {
        clearstatcache(true, $file);
        $current = @stat($file);
        if (($current['ino'] ?? null) !== $stat['ino'] || $current['dev'] !== $stat['dev']
            || (fstat($handle)['size'] ?? -1) < $stat['size']
            || $digest !== $seen || self::fingerprint($handle, $stat['size']) !== $digest) {
            throw new \RuntimeException('Session ledger changed during replay.');
        }
    }

    /** @param resource $handle */
    private static function fingerprint($handle, int $size): string
    {
        $hash = hash_init('xxh128');
        if (!rewind($handle) || hash_update_stream($hash, $handle, $size) !== $size || !rewind($handle)) {
            throw new \RuntimeException('Incomplete session ledger snapshot.');
        }

        return hash_final($hash);
    }

    /**
     * The Desktop can read legacy sessions without the optional event store. Both envelope keys
     * are reserved even when null. A failed decode must never fall back to the physical payload.
     *
     * @return array<string, mixed>|null
     */
    private static function decode(string $line, ?DeltaCodec $codec): ?array
    {
        try {
            if ($codec !== null) {
                return $codec->decode($line);
            }
            $row = json_decode($line, true, flags: \JSON_THROW_ON_ERROR);

            return \is_array($row) && !\array_key_exists('v', $row) && !\array_key_exists('codec', $row) ? $row : null;
        } catch (\JsonException | CorruptEventException) {
            return null;
        }
    }

    /**
     * The transcript never paints the input sent to the model. Keep the other events of just this
     * session and order them before the Desktop places a refusal beside its call.
     *
     * @return list<array<string, mixed>>
     */
    public static function transcript(string $file, string $id): array
    {
        $rows = [];
        foreach (self::events($file) as $session => $event) {
            if ($session === $id && ($event['type'] ?? null) !== 'session.model_called') {
                $rows[] = $event;
            }
        }
        usort($rows, static fn (array $a, array $b): int => (int) ($a['seq'] ?? 0) <=> (int) ($b['seq'] ?? 0));

        return $rows;
    }
}
