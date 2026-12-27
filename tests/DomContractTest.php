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

namespace Milpa\AgentWorkspace\Tests;

use Milpa\Container\DIContainer;
use Milpa\AgentWorkspace\Data\DesktopData;
use Milpa\AgentWorkspace\Admin\AgentViewComponent;
use Milpa\AgentWorkspace\Admin\AgentViewRenderer;
use Milpa\AgentWorkspace\Live\ComposerRender;
use Milpa\AgentWorkspace\Live\DecisionsInbox;
use Milpa\AgentWorkspace\Live\ScreenPreview;
use Milpa\AgentWorkspace\Live\SettingsScreen;
use Milpa\AgentWorkspace\Live\ShellEvent;
use Milpa\AgentWorkspace\Live\ShellEventLog;
use Milpa\AgentWorkspace\ShellComposition;
use Milpa\Live\Support\StrictCspMarkup;
use Milpa\Live\ValueObjects\ComponentContext;
use Milpa\Live\ValueObjects\RenderRequest;
use Milpa\Eventing\EventDispatcher;
use Milpa\AgentWorkspace\Live\Surfaces;
use Milpa\AgentWorkspace\Live\DeepScreens;
use Milpa\AgentWorkspace\Live\DesktopComponents;
use Milpa\AgentWorkspace\I18n\Catalog;
use Milpa\Interfaces\Event\MilpaEventDispatcherInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * The DOM contract between a renderer's markup and its module's selectors (greenhouse decisions/0211).
 *
 * The gap this closes, named by the review of phases C and D: nothing gated the `data-*` half of the
 * declared views. `ClientCopyTest` closes it for COPY — a renamed catalog key fails there — and the node
 * suite runs the modules against a hand-typed stub of the renderers' output, which is a SECOND idea of
 * what the server prints and can drift from it silently (it already had: the thinking prototype's
 * `data-thinking-spark` was missing from the stub, and `data-cap-row` meant two different nodes). Green
 * over a stub is not evidence about the served page.
 *
 * So this reads the hooks out of the SHIPPED modules — every `getElementById('…')`, every `'#…'` selector
 * and every `[data-…]` / `…Attribute('data-…')` literal — and asserts the SERVER prints each one. A
 * renderer that renames a hook, or a module that reaches for one no renderer paints, is red here even when
 * both files are internally consistent and every other gate is green.
 *
 * The pages it reads are the shell's own, rendered FULL: the plain page, embed mode, a page over a real
 * session on disk (the work board, the decisions inbox), and a page whose surfaces were handed the props
 * a live app gives them (an available capability, a declared screen, a contributed panel). A hook that
 * only appears when a surface has something to show has something to show here.
 */
final class DomContractTest extends TestCase
{
    /**
     * Hooks a MODULE writes rather than reads — they are not the server's to print.
     *
     * The list is short and each entry names the writer, because a long one would be this test excusing
     * itself. Anything else must exist in the markup the server serves.
     *
     * @var array<string, string> hook => which module writes it, and onto what
     */
    private const array WRITTEN_BY_A_MODULE = [
        'data-answered' => 'desktop-decisions.js stamps it on a graph card once its decision came back accepted',
        'data-granted' => 'desktop-decisions.js stamps it on a frontier card once identity:grant came back ok (greenhouse decisions/0493)',
        'data-busy' => 'desktop-decisions.js stamps it on a card while its ceremony is in flight; desktop-regions.js will not swap a region holding one (greenhouse decisions/0563)',
        'data-withdrawn' => 'desktop-decisions.js stamps it on an «Admitted: …» line once identity:withdraw came back ok (greenhouse decisions/0590, rule 12)',
        'data-live-stale' => 'desktop-regions.js stamps it on a region the house did not print when asked again (greenhouse decisions/0563)',
        'data-rehearsed' => 'desktop-agent-message.js and desktop-result-claim.js stamp it on a verdict whose datum says the session rehearsed calls and applied nothing: how many (greenhouse decisions/0605, R2)',
    ];

    /**
     * The package's own resources — the shipped modules, not a fixture of them.
     *
     * @return list<string>
     */
    private static function modules(): array
    {
        $files = glob(\dirname(__DIR__) . '/resources/components/*/*.js') ?: [];
        self::assertNotEmpty($files, 'the instrument found no modules — it would pass on an empty package');

        return $files;
    }

    /**
     * Every element id a shipped module resolves, and every `data-` attribute it reaches for, with the
     * module that does it.
     *
     * @return array{ids: array<string, list<string>>, attributes: array<string, list<string>>}
     */
    private static function hooks(): array
    {
        $ids = [];
        $attributes = [];
        foreach (self::modules() as $file) {
            $source = (string) file_get_contents($file);
            $module = basename($file);
            foreach (["/getElementById\('([a-zA-Z0-9_-]+)'\)/", "/['\"]#([a-zA-Z0-9_-]+)['\"]/"] as $pattern) {
                preg_match_all($pattern, $source, $found);
                foreach ($found[1] as $hook) {
                    $ids[$hook][] = $module;
                }
            }
            foreach (["/\[(data-[a-z0-9-]+)/", "/(?:get|set|remove)Attribute\('(data-[a-z0-9-]+)'/"] as $pattern) {
                preg_match_all($pattern, $source, $found);
                foreach ($found[1] as $hook) {
                    $attributes[$hook][] = $module;
                }
            }
        }
        ksort($ids);
        ksort($attributes);

        return ['ids' => $ids, 'attributes' => $attributes];
    }

    /**
     * The shell's pages, rendered as full as a live app renders them, concatenated.
     *
     * The subscribers are how a surface is given something to show without inventing a data seam: each
     * renderer dispatches its own `before_render` with MUTABLE props, which is the plugin extension point
     * the package documents — so this exercises that seam too.
     */
    private static function pages(): string
    {
        $events = new EventDispatcher(new NullLogger());
        $events->subscribe(ShellComposition::EVENT, static function (string $name, array $payload): void {
            $composition = $payload['composition'] ?? null;
            if ($composition instanceof ShellComposition) {
                $composition->addPanel('probe', 'Probe', '<p>a plugin\'s panel</p>');
            }
        });
        $events->subscribe(ScreenPreview::BEFORE_RENDER, static function (string $name, array $payload): void {
            $subject = $payload['screens'] ?? null;
            if ($subject instanceof ComposerRender) {
                $subject->props['screens'] = [['name' => 'board', 'type' => 'screen', 'served_at' => '/live/page?component=board']];
            }
        });
        $events->subscribe(DecisionsInbox::BEFORE_RENDER, static function (string $name, array $payload): void {
            $subject = $payload['decisions'] ?? null;
            if ($subject instanceof ComposerRender) {
                $subject->props['pending'] = [['session' => 's1', 'goal' => 'g', 'question' => 'may I?', 'operation' => 'capabilities:enable', 'reason' => 'it installs', 'sequence' => 'deploy']];
                $subject->props['frontier'] = [['session' => 'seat-s', 'goal' => 'Build the blog', 'seat' => 'key:95A3', 'refusals' => [['seq' => 42, 'tool' => 'make', 'plugin' => 'Blog', 'permission' => 'plugins.Blog:write'], ['seq' => 49, 'tool' => 'implement', 'plugin' => 'HelloPlugin', 'permission' => 'plugins.HelloPlugin:write', 'call' => ['plugin' => 'HelloPlugin', 'mode' => 'reset'], 'target' => 'existing', 'named' => false, 'consent' => 'informed']]]];
                // A built verb waiting for a person's admission, from a refusal and with none (greenhouse decisions/0590, 0597).
                $contract = ['capability' => 'Prestamos', 'permission' => 'herramientas:write', 'scope' => 'herramientas:write', 'contract' => 'sha256:' . str_repeat('a', 64), 'not_admissible' => null, 'opens' => [['verb' => 'herramientas.prestar', 'description' => 'Lend a tool', 'mutating' => true, 'effects' => ['mutation' => 'persistent'], 'state' => ['paths' => ['var/herramientas.json'], 'source' => 'entities'], 'runs' => ['how' => 'house', 'pre_image' => true], 'standing' => 'never']]];
                $subject->props['frontier'][0]['admissions'] = [['seq' => 57, 'tool' => 'herramientas_prestar', 'call' => ['id' => 1]] + $contract];
                $subject->props['seats'] = [['fingerprint' => 'CCCC3333DDDD4444EEEE5555FFFF6666AAAA7777', 'label' => 'resident', 'scopes' => ['agent:run'], 'authorized_by' => 'passkey:QM1L', 'admitted' => [['capability' => 'Prestamos', 'scope' => 'herramientas:read', 'key' => 'herramientas:read', 'admitted_by' => 'passkey:QM1L', 'at' => '2026-10-07T18:00:00Z', 'verbs' => ['herramientas.listar' => 'admitted']]], 'unadmitted' => [['ran_before' => true, 'verbs' => ['herramientas.prestar']] + $contract]]];
                $subject->props['sequences'] = [['name' => 'deploy', 'steps' => ['plugins:list', 'config:set'], 'session' => 'sequence:deploy', 'paused' => true, 'pending_operation' => 'config:set']];
            }
        });

        // A real session on disk: the work board's cards and columns, and the counters the panels show.
        $dir = sys_get_temp_dir() . '/milpa-dom-contract-' . uniqid('', true);
        mkdir($dir);
        $sessionFile = $dir . '/' . \Milpa\AgentWorkspace\Admin\PanelSession::forPrincipal(null) . '.json';
        file_put_contents($sessionFile, json_encode([
            'goal' => 'Prove the contract', 'state' => 'working', 'turns' => 1, 'tool_calls' => 2,
            'work' => [['title' => 'a card', 'status' => 'pending', 'origin' => 'planned']],
        ], \JSON_THROW_ON_ERROR));
        $log = new ShellEventLog($dir . '/events.log');
        $log->append(new ShellEvent('gate.opened', ['operation' => 'x']));
        $data = new DesktopData(new DIContainer(), $log, $dir);

        // 🚨 THE SUBJECT IS THE PANEL'S REGION, TWICE — and it used to be three renders of a page plus
        // the region. The page is retired, and what this contract was always about is the markup the
        // RENDERERS print, which the panel prints too (greenhouse decisions/0283).
        //
        // Twice, because the empty states are markup as well: the Activity tab's
        // `data-activity-empty` only exists while nothing has been recorded, so one region carries a
        // recorded event and the other carries no data at all.
        $pages = self::region($data, $events) . self::region(null, $events);
        // Conditional delivery inputs: the empty session and the native candidate offer are distinct renders.
        foreach ([
            ['state' => 'scope_missing', 'report' => null, 'canDeclareExpectation' => true],
            ['state' => 'awaiting_candidate', 'report' => null, 'declaration' => null,
                'expectation' => ['expected' => ['test' => ['path' => 'tests/Owned', 'filter' => ''], 'screen' => ['name' => 'focus', 'type' => 'focus-counter']]],
                'candidateSelection' => ['scope' => ['workspace' => 'w0123456789ab', 'artifactPath' => 'src/Focus.php']]],
        ] as $sample) {
            $renderer = new \Milpa\AgentWorkspace\Live\DeliveryEvidenceRenderer(static fn (string $session): array => ['session' => $session] + $sample);
            $pages .= $renderer->render(new \Milpa\AgentWorkspace\Live\DeliveryEvidenceComponent(), new RenderRequest(new ComponentContext('delivery')))->output;
        }

        unlink($sessionFile);
        unlink($dir . '/events.log');
        // …AND THE SETTINGS SCREEN IN THE STATE WHERE IT ACCEPTS A KEY. The field is offered only when
        // something in the app can judge WHO may write a credential — an app with no
        // `OperationHttpPolicy` cannot expose `provider:declare` at all, so offering the field there
        // would be a control that lies while you type into it (greenhouse decisions/0276). Its id is
        // resolved by a module, so this gate must render the state that paints it: a page census that
        // covers only the states a fixture happens to reach is a census with holes.
        $pages .= (new SettingsScreen(
            'dom-contract-secret-0123456789',
            $data,
            null,
            null,
            static fn (): string => '',
            static fn (): bool => false,
        ))->render(hidden: false);

        // …AND THE OTHER DEEP SCREENS, each its own admin section. The page used to paint them all in one
        // document, so a census of the page covered them for free; now each is a section and the census
        // has to name them or it gains holes exactly where the page's coverage used to be
        // (greenhouse decisions/0283).
        $codec = new \Milpa\Live\Security\SignedXhtmlStateTransferCodec(
            new \Milpa\Live\Transport\XhtmlStateTransferCodec(),
            new \Milpa\Live\Security\HmacStateSigner('dom-contract-secret-0123456789'),
            null,
        );
        $pages .= (new \Milpa\AgentWorkspace\Live\SkillsScreen($codec, $data, $events))->render(false)
            . (new \Milpa\AgentWorkspace\Live\SubagentsScreen($codec, $data, $events))->render(false)
            . (new \Milpa\AgentWorkspace\Live\ScreenPreview($codec, $data, $events))->render(false);

        // 🚨 AND WHAT THE HOST PRINTS, which is no longer this package's to print. `#milpa-live-signals`
        // is emitted by whoever owns the document — the page did, and the admin's `LiveBoot` does now —
        // so the census would report it «painted by nobody» while the panel prints it on every request.
        // Naming it here says the contract is with the HOST, and keeps the assertion from lying in
        // either direction (greenhouse decisions/0283).
        $pages .= '<script id="milpa-live-signals" type="application/json">{}</script>';

        rmdir($dir);

        return $pages;
    }

    public function testEveryElementIdAModuleResolvesIsOneTheServerPrints(): void
    {
        $pages = self::pages();
        $ids = self::hooks()['ids'];

        // The positive control for the PARSER: without these it would pass on a package that reaches for
        // nothing at all.
        foreach (['milpa-activity', 'milpa-charcount', 'milpa-live-signals'] as $known) {
            self::assertArrayHasKey($known, $ids, 'the parser reads the ids the modules resolve');
        }
        self::assertGreaterThanOrEqual(9, \count($ids), 'the floor is nine: the page took its own ids with it (greenhouse decisions/0283)');

        foreach ($ids as $id => $modules) {
            self::assertStringContainsString(
                'id="' . $id . '"',
                $pages,
                \sprintf('«#%s» is resolved by %s and painted by nobody', $id, implode(', ', array_unique($modules))),
            );
        }
    }

    public function testEveryDataHookAModuleReachesForIsOneTheServerPrints(): void
    {
        $pages = self::pages();
        $attributes = self::hooks()['attributes'];

        // The positive control for the PARSER: it must see the hooks read through a `[data-…]` selector
        // AND the ones read through `getAttribute('data-…')`, which are two different forms.
        // `data-cap-enable` used to stand for the `getAttribute` form here and went with the retired
        // Capabilities screen. `data-grant-state` replaces it rather than the list simply shrinking: the
        // control exists to prove the parser sees BOTH forms, so it needs a live example of each, and a
        // control that quietly loses one of its two cases still passes (greenhouse decisions/0290).
        foreach (['data-thinking-body', 'data-grant-state', 'data-command', 'data-status'] as $known) {
            self::assertArrayHasKey($known, $attributes, 'the parser reads the data hooks the modules use');
        }
        self::assertGreaterThanOrEqual(40, \count($attributes));

        foreach ($attributes as $hook => $modules) {
            if (isset(self::WRITTEN_BY_A_MODULE[$hook])) {
                self::assertStringNotContainsString(
                    $hook,
                    $pages,
                    \sprintf('«%s» is declared as written by a module, but the server prints it — say which it is', $hook),
                );
                continue;
            }
            self::assertStringContainsString(
                $hook,
                $pages,
                \sprintf('«%s» is reached for by %s and painted by nobody', $hook, implode(', ', array_unique($modules))),
            );
        }
    }

    /**
     * The other direction, for the hooks a RENDERER paints that only its module gives meaning to.
     *
     * Read alone, the two tests above would pass on a package whose modules reached for nothing; read
     * together with this one, a hook cannot be dropped from either side in silence. This is the pairing
     * `DeclaredViewsTest::testAMovedBehaviourIsGoneFromThePageAndPresentInItsModule` makes for behaviour,
     * made for markup.
     */
    public function testTheThinkingPrototypePaintsExactlyTheRegionsItsModuleFills(): void
    {
        $pages = self::pages();
        $module = (string) file_get_contents(\dirname(__DIR__) . '/resources/components/desktop-thinking/desktop-thinking.js');

        // The spark and the dots are the COMPONENT's own: the elapsed replaces the label alone, which is
        // why the label has a region of its own. A stub that omitted the spark hid exactly this.
        foreach (['data-thinking-spark', 'data-thinking-label', 'data-thinking-body', 'data-thinking-head', 'data-thinking-active'] as $region) {
            self::assertStringContainsString($region, $pages, $region . ' is painted by Live\Thinking');
        }
        foreach (['data-thinking-label', 'data-thinking-body', 'data-thinking-active'] as $region) {
            self::assertStringContainsString($region, $module, $region . ' is filled by desktop-thinking.js');
        }
        self::assertStringNotContainsString('data-thinking-spark', $module, 'the spark is the component\'s look; no module touches it');
    }

    /** Nothing a strict Content-Security-Policy refuses, and nothing Alpine's CSP build cannot read (greenhouse decisions/0675). */
    public function testNoSurfaceCarriesInlineCodeInlineStylesOrAnExpression(): void
    {
        self::assertSame([], StrictCspMarkup::violations(self::pages()));
        // The positive control: the instrument sees each thing it is here to refuse.
        self::assertCount(3, StrictCspMarkup::violations('<p style="color:red" x-data="{ a: 1 }"></p><script>run()</script>'));
    }

    /**
     * Every name a binding says is a member some factory of the page has. The CSP build prints a warning and the
     * control stops working, so a renamed member would be a dead button with every other gate green.
     */
    public function testEveryNameABindingSaysIsAMemberOfAFactory(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__) . '/vendor/milpa/live-web/resources/milpa-live.js'); // the composer's field
        foreach (self::modules() as $file) {
            $source .= (string) file_get_contents($file);
        }
        preg_match_all('/\s(x-data|x-text|x-show|x-model|[:@][a-z][a-z.-]*)="([^"]+)"/', self::pages(), $bindings, \PREG_SET_ORDER);
        $names = [];
        foreach ($bindings as [, $directive, $name]) {
            $names[$name] = $directive;
        }
        foreach (['desktopTabs', 'desktopPanes', 'desktopGate', 'desktopComposer', 'desktopSettings'] as $known) {
            self::assertArrayHasKey($known, $names, 'the parser reads the scopes the page declares');
        }
        foreach ($names as $name => $directive) {
            $member = preg_quote($name, '/');
            self::assertMatchesRegularExpression(
                $directive === 'x-data' ? "/register\('{$member}'/" : "/(?:^|[\s,{])(?:get )?{$member}(?::|\(\)| \(|\()/m",
                $source,
                \sprintf('%s="%s" names nothing a shipped module has', $directive, $name),
            );
        }
    }

    /** The panel's Agent region, which composes every surface into a host's document. */
    private static function region(?DesktopData $data, MilpaEventDispatcherInterface $events): string
    {
        $live = new DesktopComponents('signing', 'csrf', $events);
        (new Surfaces($data, $events, new Catalog()))->declareOn($live);
        DeepScreens::declareOn($live, $data, $events, new Catalog(), hidden: false);

        return (new AgentViewRenderer($live, $data, null, '', $events))->render(
            new AgentViewComponent(),
            new RenderRequest(new ComponentContext('milpa-admin-section-agent', route: '/milpa/admin'), ['gate' => 'loopback']),
        )->output;
    }
}
