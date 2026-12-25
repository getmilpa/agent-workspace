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

namespace Milpa\AgentWorkspace\Live;

/**
 * Renders built-capability admission cards, contract tables, permit/suspension notices,
 * and recorded call previews for {@see DecisionsInboxView}.
 */
final class AdmissionCardRenderer
{
    /**
     * Render one admission card bound either to a refused call or to a seat's uncovered scope.
     *
     * @param array<string, mixed>  $card
     * @param array<string, string> $copy
     */
    public static function renderCard(
        array $card,
        array $copy,
        string $bound,
        string $head,
        string $hook,
        string $more = '',
    ): string {
        $permission = (string) ($card['permission'] ?? $card['scope'] ?? '');
        $capability = (string) ($card['capability'] ?? '');
        $contract = \is_string($card['contract'] ?? null) ? $card['contract'] : '';
        $blocked = \is_string($card['not_admissible'] ?? null) ? $card['not_admissible'] : null;
        $offered = $blocked === null && $contract !== '';

        return '<li class="decision-card decision-card--frontier decision-card--informed decision-card--admission"' . $bound
            . ($offered ? ' data-seat-admits="' . self::esc($contract) . '"' : '') . ' data-seat-permission="' . self::esc($permission) . '">'
            . $head
            . self::tookBack($card, $copy)
            . self::worksHtml($card, $capability, $copy)
            . '<p class="decision-card__facts" data-admit-opens>' . self::esc($copy['admit_opens']) . '</p>'
            . self::contractHtml(\is_array($card['opens'] ?? null) ? $card['opens'] : [], $copy)
            . '<p class="decision-card__facts">' . self::esc(sprintf($copy['not_opened'], $capability)) . ' ' . self::esc($copy['house_limit']) . '</p>'
            . ($contract !== '' ? '<p class="decision-card__facts" data-admit-digest>' . self::esc($copy['digest']) . ' <code title="' . self::esc($contract) . '">' . self::esc(substr($contract, 0, 19)) . '…</code></p>' : '')
            . ($blocked !== null ? '<p class="decision-card__facts" data-admit-blocked>' . self::esc(sprintf($copy['blocked'], $blocked)) . '</p>' : '')
            . ($offered
                ? '<p class="decision-card__facts"><label><input type="checkbox" data-seat-ack> ' . self::esc(sprintf($copy['admit_ack'], $permission, $capability)) . '</label></p>'
                : '')
            . '<p class="decision-card__facts" data-seat-status></p>'
            . '<p class="decision-card__options">'
            . ($offered ? '<button type="button" class="mui-btn mui-btn--sm mui-btn--danger" ' . $hook . '>' . self::esc(sprintf($copy['admit'], $permission, $capability)) . '</button>' : '')
            . $more
            . '</p>'
            . '</li>';
    }

    /**
     * Render notice when granting write over an existing plugin stands for the whole session.
     *
     * @param array<string, mixed>  $refusal
     * @param array<string, string> $copy
     */
    public static function standsHtml(array $refusal, ?string $plugin, array $copy): string
    {
        if ($plugin === null || ($refusal['stands_for'] ?? null) !== 'session') {
            return '';
        }

        return '<p class="decision-card__facts" data-seat-stands>' . self::esc(sprintf($copy['stands_session'], $plugin)) . '</p>';
    }

    /**
     * Render notice listing admissions suspended if a capability's building permit is granted.
     *
     * @param array<string, mixed>  $refusal
     * @param array<string, string> $copy
     */
    public static function suspendsHtml(array $refusal, string $plugin, array $copy): string
    {
        $who = [];
        foreach (\is_array($refusal['suspends'] ?? null) ? $refusal['suspends'] : [] as $held) {
            if (!\is_array($held) || !\is_string($held['seat'] ?? null)) {
                continue;
            }
            $scopes = array_values(array_filter(\is_array($held['scopes'] ?? null) ? $held['scopes'] : [], '\is_string'));
            $who[] = sprintf($copy['suspends_to'], implode(', ', $scopes), self::shortKey($held['seat']));
        }
        if ($who === []) {
            return '';
        }

        return '<p class="decision-card__facts" data-seat-suspends>' . self::esc(sprintf($copy['suspends'], $plugin, implode('; ', $who))) . '</p>';
    }

    /**
     * Format a list of names as a natural sentence ("a", "a and b", "a, b and c").
     *
     * @param list<string>          $names
     * @param array<string, string> $copy
     */
    public static function listed(array $names, array $copy): string
    {
        $last = array_pop($names);

        return $names === [] ? (string) $last : implode(', ', $names) . ' ' . $copy['and'] . ' ' . $last;
    }

    /**
     * Render a recorded call as `tool name=value ...`, quoting empty or whitespace strings.
     *
     * @param array<string, mixed> $arguments
     */
    public static function shownCall(string $tool, array $arguments): string
    {
        $parts = [$tool];
        foreach ($arguments as $name => $value) {
            $text = match (true) {
                \is_bool($value) => $value ? 'true' : 'false',
                $value === null => 'null',
                \is_scalar($value) => (string) $value,
                default => (string) json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE),
            };
            $parts[] = $name . '=' . (\is_string($value) && ($value === '' || preg_match('/\s/u', $value) === 1) ? '"' . $text . '"' : $text);
        }

        return implode(' ', $parts);
    }

    /**
     * @param array<string, mixed>  $card
     * @param array<string, string> $copy
     */
    private static function worksHtml(array $card, string $capability, array $copy): string
    {
        $works = \is_array($card['works'] ?? null) ? $card['works'] : [];
        $holders = array_values(array_filter(\is_array($works['holders'] ?? null) ? $works['holders'] : [], '\is_string'));
        if ($holders === []) {
            return '';
        }

        return '<p class="decision-card__facts" data-admit-works>'
            . self::esc(sprintf($copy['admit_works'], $capability, self::listed(array_map(self::shortKey(...), $holders), $copy)))
            . '</p>';
    }

    /**
     * @param array<string, mixed>  $card
     * @param array<string, string> $copy
     */
    private static function tookBack(array $card, array $copy): string
    {
        $withdrawn = \is_array($card['withdrawn'] ?? null) ? $card['withdrawn'] : null;
        if ($withdrawn === null || !\is_string($withdrawn['by'] ?? null)) {
            return '';
        }

        return '<p class="decision-card__facts" data-admit-withdrawn>'
            . self::esc(sprintf($copy['admit_withdrawn'], $withdrawn['by'], \is_string($withdrawn['at'] ?? null) ? $withdrawn['at'] : ''))
            . '</p>';
    }

    /**
     * @param array<mixed>          $opens
     * @param array<string, string> $copy
     */
    private static function contractHtml(array $opens, array $copy): string
    {
        $rows = '';
        $words = '';
        foreach ($opens as $verb) {
            if (!\is_array($verb) || !\is_string($verb['verb'] ?? null)) {
                continue;
            }
            $does = [($verb['mutating'] ?? false) === true ? $copy['does_writes'] : $copy['does_reads']];
            if (($verb['requiresConfirmation'] ?? false) === true) {
                $does[] = $copy['does_confirms'];
            }
            if (\is_string($verb['namedTarget'] ?? null) && $verb['namedTarget'] !== '') {
                $does[] = sprintf($copy['does_names'], $verb['namedTarget']);
            }
            $standing = match ($verb['standing'] ?? null) {
                'admitted' => $copy['standing_admitted'],
                'changed' => $copy['standing_changed'],
                'added' => $copy['standing_added'],
                'withdrawn' => $copy['standing_withdrawn'],
                default => '',
            };
            $effects = \is_array($verb['effects'] ?? null) ? $verb['effects'] : [];
            $declared = implode(' · ', array_filter(array_map(
                static fn (string $axis): string => \is_string($effects[$axis] ?? null) ? $effects[$axis] : '',
                ['mutation', 'externality', 'reversibility', 'authority'],
            )));
            $state = \is_array($verb['state'] ?? null) ? $verb['state'] : null;
            $paths = $state === null || !\is_array($state['paths'] ?? null) ? [] : array_filter($state['paths'], '\is_string');
            $where = $state === null
                ? self::esc($copy['state_none'])
                : implode(' ', array_map(static fn (string $path): string => '<code>' . self::esc($path) . '</code>', $paths))
                    . ' ' . self::esc(($state['source'] ?? null) === 'declared' ? $copy['state_declared'] : $copy['state_entities']);
            $runs = \is_array($verb['runs'] ?? null) ? $verb['runs'] : [];
            $why = \is_string($runs['why'] ?? null) ? $runs['why'] : '';
            $how = match ($runs['how'] ?? null) {
                'reads' => $copy['runs_reads'],
                'trial' => $copy['runs_trial'],
                'house' => $copy['runs_house'] . ' — ' . (($runs['pre_image'] ?? false) === true ? $copy['runs_pre'] : $copy['runs_nopre']),
                'asks' => sprintf($copy['runs_asks'], $why),
                'refused' => sprintf($copy['runs_refused'], $why),
                'open' => sprintf($copy['runs_open'], $why),
                default => '',
            };
            $rows .= '<tr data-admit-verb="' . self::esc($verb['verb']) . '">'
                . '<td><code>' . self::esc($verb['verb']) . '</code>' . ($standing !== '' ? ' <em>' . self::esc($standing) . '</em>' : '') . '</td>'
                . '<td>' . self::esc(implode(' · ', $does)) . '</td>'
                . '<td>' . self::esc($declared) . '</td>'
                . '<td>' . $where . '</td>'
                . '<td>' . self::esc($how) . '</td>'
                . '</tr>';
            if (\is_string($verb['description'] ?? null) && $verb['description'] !== '') {
                $words .= '<li><code>' . self::esc($verb['verb']) . '</code> — ' . self::esc($verb['description']) . '</li>';
            }
        }
        if ($rows === '') {
            return '';
        }
        $head = '';
        foreach (['col_verb', 'col_does', 'col_effects', 'col_state', 'col_runs'] as $column) {
            $head .= '<th scope="col">' . self::esc($copy[$column]) . '</th>';
        }

        return '<table class="decision-card__contract" data-admit-contract><thead><tr>' . $head . '</tr></thead><tbody>' . $rows . '</tbody></table>'
            . ($words === '' ? '' : '<p class="decision-card__facts">' . self::esc($copy['words']) . '</p><ul class="decision-card__words">' . $words . '</ul>');
    }

    private static function shortKey(string $key): string
    {
        return mb_strlen($key) > 12 ? mb_substr($key, 0, 12) . '…' : $key;
    }

    private static function esc(string $v): string
    {
        return htmlspecialchars($v, ENT_QUOTES);
    }
}
