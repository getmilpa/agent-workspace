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

namespace Milpa\AgentWorkspace\Tests\Live;

use Milpa\AgentWorkspace\Data\DesktopData;
use Milpa\AgentWorkspace\Live\ComposerBar;
use Milpa\AgentWorkspace\Live\Meter;
use Milpa\Runtime\Kernel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * A meter's width used to be an inline style, which a strict Content-Security-Policy refuses: the bar would have stayed
 * at whatever the stylesheet says while its label said something else (greenhouse decisions/0675).
 */
#[CoversClass(Meter::class)]
final class AMeterIsAsWideAsWhatItSaysTest extends TestCase
{
    #[TestWith([-3, '0%'])]
    #[TestWith([42, '42%'])]
    #[TestWith([250, '100%'])]
    #[TestWith([12.5, '12.5%'])]
    #[TestWith([\NAN, '0%'])]
    #[TestWith([\INF, '0%'])]
    public function testTheFillNeverLeavesItsTrack(int|float $percent, string $width): void
    {
        self::assertSame('<svg class="a&quot;b" width="' . $width . '" aria-hidden="true"></svg>', Meter::fill('a"b', $percent));
    }

    /** The composer's own meter: the figure, the fill and the colour are one number, and its panel starts closed. */
    #[TestWith([690, 69, 'success'])]
    #[TestWith([700, 70, 'warning'])]
    #[TestWith([890, 89, 'warning'])]
    #[TestWith([900, 90, 'danger'])]
    public function testTheComposersMeterSaysTheContextTheSessionSpent(int $tokens, int $percent, string $tone): void
    {
        $dir = sys_get_temp_dir() . '/milpa-meter-' . uniqid('', true);
        mkdir($dir);
        file_put_contents($dir . '/s.json', json_encode(['tokens' => $tokens], \JSON_THROW_ON_ERROR));
        $kernel = Kernel::boot(['root' => sys_get_temp_dir(), 'plugins' => [], 'config' => ['agent' => ['contextTokens' => 1000]]]);
        $kernel->container()->registerService(Kernel::class, $kernel);

        try {
            $html = (new ComposerBar('secret', data: new DesktopData($kernel->container(), null, $dir)))->render();
        } finally {
            unlink($dir . '/s.json');
            rmdir($dir);
        }

        self::assertStringContainsString(
            '<div class="mui-progress mui-progress--' . $tone . ' composer-meter" role="progressbar" aria-valuenow="' . $percent . '" aria-valuemin="0" aria-valuemax="100">'
                . Meter::fill('mui-progress__bar', $percent) . '</div>',
            $html,
        );
        self::assertSame(2, preg_match_all('/data-panel-for="(?:session|context)" hidden :hidden="panelHidden"/', $html), 'both panels start closed');
    }
}
