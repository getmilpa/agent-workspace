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
 * Stream the Desktop's session events without retaining the JSONL file.
 *
 * @internal
 */
final class LedgerRows
{
    /**
     * Yield only session rows, keyed by their unprefixed id. The file can contain unrelated streams
     * or a last line that is still being written. Neither is a reason to lose the earlier rows.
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
            while (($line = fgets($handle)) !== false) {
                $row = json_decode($line, true);
                $stream = $row['stream_id'] ?? null;
                if (\is_string($stream) && str_starts_with($stream, LedgerSession::PREFIX)) {
                    yield substr($stream, \strlen(LedgerSession::PREFIX)) => $row;
                }
            }
        } finally {
            fclose($handle);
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
