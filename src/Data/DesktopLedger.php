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

use Milpa\Agent\Session;
use Milpa\Agent\SessionReducer;
use Milpa\EventStore\Event;

/**
 * One physical pass for the board, transcript, inbox, sequences and delivery.
 * Keep event positions and the original activity text but no model input. This
 * projection is request-local and cannot be used to replay the complete audit.
 *
 * @internal
 *
 * @phpstan-import-type Entry from LedgerSession
 * @phpstan-import-type Summary from LedgerSession
 */
final class DesktopLedger
{
    /** @var array<string, list<Entry>> */
    private array $streams = [];

    /** @var array<string, Summary> */
    public readonly array $summaries;

    /** @var array<string, Session>|null */
    private ?array $sessions = null;

    private readonly bool $complete;

    /**
     * Preserve first appearance of each session and insertion order at tied sequences.
     *
     * @param list<int> $version
     */
    public function __construct(string $file, public readonly array $version = [])
    {
        $events = LedgerRows::events($file);
        foreach (LedgerSession::project($events) as $id => $row) {
            $this->streams[$id][] = $row;
        }
        $this->complete = $events->getReturn();

        $out = [];
        foreach ($this->streams as $id => &$rows) {
            usort($rows, static fn (array $a, array $b): int => $a['seq'] <=> $b['seq']);
            $out[$id] = LedgerSession::reduce((string) $id, $rows);
        }
        $this->summaries = $out;
    }

    /**
     * Return one session's ordered positions for rendering the transcript.
     *
     * @return list<Entry>
     */
    public function rows(string $id): array
    {
        return $this->streams[$id] ?? [];
    }

    /**
     * A strict consumer reverts to its native reader on any rejected record.
     *
     * @return list<Event>|null
     */
    public function projected(string $id): ?array
    {
        return $this->complete ? array_map(Event::fromArray(...), $this->rows($id)) : null;
    }

    /**
     * Reuse the agent's exhaustive reducer. No workspace interpretation can
     * turn a display summary into the authority for a pending operation.
     *
     * @return array<string, Session>|null
     */
    public function sessions(): ?array
    {
        if (!$this->complete) {
            return null;
        }
        $reducer = new SessionReducer();

        return $this->sessions ??= array_map(
            static fn (array $rows): Session => $reducer->reduce(
                substr($rows[0]['stream_id'], \strlen(LedgerSession::PREFIX)),
                array_map(Event::fromArray(...), $rows),
            ),
            $this->streams,
        );
    }
}
