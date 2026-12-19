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
     * or a partial last line. Take one shared lock for the physical pass. Decode before filtering
     * so a damaged chain on any stream invalidates its bases, even during a transcript read.
     *
     * @return \Generator<string, array<string, mixed>>
     */
    public static function events(string $file): \Generator
    {
        if ($file === '' || !is_file($file)) {
            return;
        }
        $handle = fopen($file, 'rb');
        if ($handle === false) {
            return;
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                return;
            }
            $codec = class_exists(DeltaCodec::class)
                ? new DeltaCodec(['session.model_called' => ['messages', 'window']])
                : null;
            while (($line = fgets($handle)) !== false) {
                $row = self::decode($line, $codec);
                if ($row === null) {
                    continue;
                }
                $stream = $row['stream_id'] ?? null;
                if (\is_string($stream) && str_starts_with($stream, LedgerSession::PREFIX)) {
                    yield substr($stream, \strlen(LedgerSession::PREFIX)) => $row;
                }
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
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
