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
use Milpa\AppRuntime\Sequence\DeclaredSequences;

/**
 * Project the pending operation and its exact question id for both consent surfaces.
 *
 * @internal
 */
final class PendingDecision
{
    /**
     * The inbox contains only open questions, including the files covered by a promotion.
     *
     * @param array<string, Session> $sessions
     *
     * @return list<array{session: string, goal: string, question: string, operation: string, reason: string, sequence: string, question_id: string, lands?: list<array{path: string, status: string}>, digest?: string}>
     */
    public static function inbox(array $sessions): array
    {
        $out = [];
        foreach ($sessions as $session) {
            if ($session->question === null) {
                continue;
            }
            $q = $session->question;
            $claim = self::claim($q->why);
            $out[] = [
                'session' => $session->id,
                'goal' => $session->goal,
                'question' => $q->question,
                'operation' => $claim['operation'],
                'reason' => $q->reason ?? '',
                'sequence' => $session->pausedSequence->sequenceId ?? '',
                // Which question the card shows, so its answer names it (greenhouse decisions/0633).
                'question_id' => $q->id,
            ] + DesktopData::whatItLands($claim);
        }

        return $out;
    }

    /**
     * A declared sequence can be listed before it starts. Only its own pause
     * can supply the card's question, including a pause with no open question.
     *
     * @param array<string, Session> $sessions
     *
     * @return list<array{name: string, steps: list<string>, session: string, paused: bool, pending_operation: string, pending_question_id: string}>
     */
    public static function sequences(DeclaredSequences $declared, array $sessions): array
    {
        return array_map(static function (string $name) use ($declared, $sessions): array {
            $sessionId = 'sequence:' . $name;
            $paused = isset($sessions[$sessionId]->pausedSequence);
            $question = $paused ? $sessions[$sessionId]->question : null;

            return [
                'name' => $name,
                'steps' => array_column($declared->stepsOf($name) ?? [], 'operation'),
                'session' => $sessionId,
                'paused' => $paused,
                'pending_operation' => self::claim($question->why ?? null)['operation'],
                'pending_question_id' => $question->id ?? '',
            ];
        }, $declared->names());
    }

    /**
     * The inbox and sequence list read the same operation from the pending question.
     *
     * @return array{operation: string, ...}
     */
    private static function claim(?string $why): array
    {
        $data = $why === null || $why === '' ? null : json_decode($why, true);

        return ['operation' => \is_string($data['operation'] ?? null) ? $data['operation'] : '']
            + (\is_array($data) ? $data : []);
    }
}
