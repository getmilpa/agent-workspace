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
 * The filled part of a meter's track.
 *
 * An `<svg>` because its `width` is a presentation attribute: a share known only at render time reaches the page with no
 * inline style, which a strict Content-Security-Policy refuses (greenhouse decisions/0675). The class paints it.
 */
final class Meter
{
    /**
     * The fill, `$percent` of its track wide and never more than all of it; nothing, when that is not a number. The track
     * carries the label.
     */
    public static function fill(string $class, int|float $percent): string
    {
        $width = is_finite((float) $percent) ? max(0, min(100, $percent)) : 0;

        return '<svg class="' . htmlspecialchars($class, \ENT_QUOTES) . '" width="' . $width . '%" aria-hidden="true"></svg>';
    }
}
