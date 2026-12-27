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

use Milpa\Live\ValueObjects\ClientAssets;

/**
 * The client files each Desktop component ships, and the one route family that serves them
 * (greenhouse decisions/0211, "declared views").
 *
 * A Desktop component keeps its markup in a renderer, its CSS in its own file and its behaviour in its
 * own client module; this class is the map between the two — the package path a file lives at and the
 * URL the page loads it from. A renderer implementing
 * {@see \Milpa\Live\Contracts\Rendering\DeclaresClientAssets} answers {@see of()} for its own name and
 * NOTHING else, so `LiveBoot::html()` emits exactly the files the compiled page actually used, each once.
 *
 * The declaration is true by construction: {@see of()} names only files listed in {@see FILES}, and the
 * suite mutates that list against the package to prove every entry exists (a declaration pointing at a
 * missing file is a lying declaration — the `<link>` would 404 in silence).
 *
 * The route shape is `/desktop/assets/c/<component>.css` and `/desktop/assets/c/<component>.js`, served
 * by {@see \Milpa\AgentWorkspace\Controllers\AssetsController::component()} from
 * `resources/components/<component>/<component>.<ext>` — package files, so they carry no gate, like the
 * design-system stylesheets: a JSON 401 to a `<link>` or `<script>` breaks the page in silence.
 */
final class DesktopAssets
{
    /** Where the per-component files are served from — one segment, so the router's `{file}` captures `<name>.<ext>`. */
    public const string BASE = '/workspace/assets/c/';

    /** The shared runtime module (greenhouse decisions/0211, A4): the guard, the copy, the dismiss signal. Not a component. */
    public const string GUARD = 'desktop-guard';

    /**
     * The shell's event bus (greenhouse decisions/0211, D1). `window.MilpaShell` is the Desktop's
     * PUBLISHED extension point — four shipped modules consume it and a plugin drives its panels through
     * it — so it is a module of its own rather than a private channel folded into one of its consumers.
     */
    public const string BUS = 'desktop-shell-bus';

    /**
     * The region reader (greenhouse decisions/0563). What the house derives — a seat's frontier, the verdict,
     * a parked question's card — is re-read from the page a reload would get when a pushed fact says it moved,
     * and on a slow poll when there is no hub. A mechanism, not a surface.
     */
    public const string REGIONS = 'desktop-regions';

    /**
     * The Mercure connector (greenhouse decisions/0211, D1). It opens the ONE `EventSource`, reading the
     * hub's URL from a JSON data tag, and translates hub envelopes into the bus's facts and the shared
     * signals. A transport is not a surface either.
     */
    public const string HUB = 'desktop-hub';

    /**
     * The governed turn (greenhouse decisions/0211, C3). A RUNTIME module like the guard, not a component:
     * a turn is not a surface — nothing renders it — so no renderer declares it and the page does.
     */
    public const string TURN = 'desktop-turn';

    /**
     * The composer's slash commands (greenhouse decisions/0211, C4). A runtime module too: a command is
     * the house's own operation reached from the composer, and the popup that lists them is markup the
     * composer already owns.
     */
    public const string COMMANDS = 'desktop-commands';

    /**
     * The modules the PAGE declares — every component module is declared by the renderer that paints it,
     * and these six have no surface to be painted. Emitted first, in this order: the guard creates
     * `MilpaLive.desktop`, the bus creates `window.MilpaShell`, the region reader listens to the bus's
     * connection state, the hub subscribes the transport to it, and the turn and the commands hang off the
     * guard.
     *
     * @return list<string>
     */
    public static function runtimeModules(): array
    {
        return [self::GUARD, self::BUS, self::REGIONS, self::HUB, self::TURN, self::COMMANDS];
    }

    /**
     * Which component ships which files. A component absent from this map declares nothing — the
     * design system carries its whole look and it has no behaviour of its own yet.
     *
     * @var array<string, list<string>> component name => the extensions the package ships for it
     */
    private const array FILES = [
        'desktop-delivery-evidence' => ['css', 'js'],
        'desktop-tabs' => ['css', 'js'],
        'desktop-gate' => ['css', 'js'],
        'desktop-activity' => ['css', 'js'],
        'desktop-settings' => ['css', 'js'],
        'desktop-session-strip' => ['css', 'js'],
        'desktop-composer' => ['css', 'js'],
        'desktop-context' => ['css'],
        'desktop-work-board' => ['css', 'js'],
        'desktop-conversation' => ['css', 'js'],
        'desktop-user-message' => ['css'],
        // The three message kinds with behaviour of their own (greenhouse decisions/0211, C1): the
        // thinking block's streaming life, the answer's markdown and foot tools, the tool result's
        // reading and collapse. The plain kinds (user, task, system notice) are filled by the thread.
        'desktop-agent-message' => ['css', 'js'],
        'desktop-thinking' => ['css', 'js'],
        'desktop-tool-call' => ['css', 'js'],
        'desktop-task' => ['css'],
        'desktop-system-notice' => ['css'],
        'desktop-result-claim' => ['css', 'js'],
        // The turn's two newest contents (greenhouse decisions/0254): the parked question, which has a
        // module because answering it is a POST through a governed door; the compaction boundary, which
        // has none because a separator does nothing.
        'desktop-ask-grant' => ['css', 'js'],
        'desktop-compacted' => ['css'],
        // What a person's own session cannot do (greenhouse decisions/0609): a notice with a disabled option and no
        // act of its own, so like the boundary it ships a stylesheet and no module.
        'desktop-no-frontier' => ['css'],
        // The screens the shell's template used to carry as raw HTML with their behaviour in its inline
        // script (greenhouse decisions/0211, phase D). `desktop-skills` declares a
        // stylesheet and nothing else: they are read-only projections, so they have no module to ship.
        'desktop-decisions' => ['css', 'js'],
        'desktop-screens' => ['css', 'js'],
        'desktop-skills' => ['css'],
        // The Agent region of a HOST panel (greenhouse decisions/0211, slice 3): the root of the view
        // this package declares to milpa/admin. It ships the region's frame — the column its surfaces
        // sit in — and no module: the region writes no behaviour of its own, it composes surfaces that
        // bring theirs. The host emits this file like any other, from the declaration its renderer makes.
        'desktop-agent' => ['css'],
        // Not a component: the page LoopbackOnlyMiddleware answers a browser with, which has no other stylesheet.
        'desktop-refused' => ['css'],
        self::GUARD => ['js'],
        self::BUS => ['js'],
        self::REGIONS => ['js'],
        self::HUB => ['js'],
        self::TURN => ['js'],
        self::COMMANDS => ['js'],
    ];

    /**
     * What `$component` declares: its own stylesheet when the package ships one, its own module when it
     * ships one — never another component's, and empty when it ships neither.
     */
    public static function of(string $component): ClientAssets
    {
        $extensions = self::FILES[$component] ?? [];

        return new ClientAssets(
            scripts: \in_array('js', $extensions, true) ? [self::url($component, 'js')] : [],
            styles: \in_array('css', $extensions, true) ? [self::url($component, 'css')] : [],
        );
    }

    /**
     * THE SHARED MODULES A DESKTOP SURFACE NEEDS IN ORDER TO BEHAVE, as a view declares them.
     *
     * 🚨 A SHIPPED SCREEN HAD A DEAD BUTTON BECAUSE OF THIS. `Save settings` in the panel's Settings
     * section fired NO request and the console said «desktop-guard not loaded»: the guard is one of
     * {@see runtimeModules()}, which have no surface to be painted, so the declared-view contract —
     * which collects assets by walking the components a view RENDERS — never emitted them. The
     * `/desktop` page emitted them by hand, in its template, which is why the same screen worked
     * there and not here (greenhouse decisions/0211, caught measuring decisions/0272).
     *
     * {@see of()} stays narrow — «never another component's» — and a test holds that invariant, because
     * a renderer declaring its neighbours' files would leave nobody able to say which surface owns
     * which. So these belong to the VIEW: `DeclaredView::$assets` is where a guest names files no
     * single component of it owns (milpa/admin ≥ 0.26). Safe for every host: `LiveBoot` emits each URL
     * once, so a page whose template already carried the modules gets them once all the same.
     *
     * 🚨 AND THE CONSOLE WAS CLEAN BEFORE THE CLICK. Every check of that page reported no errors,
     * because nothing had called `save()` yet. A console read without interaction proves the page
     * loaded, never that it is wired.
     */
    public static function runtimeAssets(): ClientAssets
    {
        $runtime = [];
        foreach (self::runtimeModules() as $module) {
            $runtime[] = self::url($module, 'js');
        }

        // In the order runtimeModules() declares: the guard creates `MilpaLive.desktop` and the rest
        // hang off it, so nothing that hangs off it may run first.
        return new ClientAssets(scripts: $runtime);
    }

    /**
     * The URL one file is served at: `/workspace/assets/c/<component>.<ext>?v=<its content>`.
     *
     * A browser keeps these files, and the markup calls their members by name: an updated house whose page met the
     * module the browser already had would have controls that do nothing.
     */
    public static function url(string $component, string $extension): string
    {
        static $marks = [];
        $file = $component . '.' . $extension;
        $path = self::path($file);
        $marks[$file] ??= $path !== null && is_file($path) ? '?v=' . substr((string) hash_file('sha256', $path), 0, 12) : '';

        return self::BASE . $file . $marks[$file];
    }

    /**
     * Every component that ships at least one client file, in declaration order.
     *
     * @return list<string>
     */
    public static function declared(): array
    {
        return array_keys(self::FILES);
    }

    /**
     * The package path a served file name maps to, or null when the name is not one this package ships.
     *
     * The name is validated before it ever reaches the filesystem — `<component>.css|js` with the
     * component in {@see FILES} — so no traversal, no arbitrary read, and an unknown name is a 404
     * rather than a guess at a path.
     */
    public static function path(string $file): ?string
    {
        if (preg_match('/^([a-z0-9-]+)\.(css|js)$/D', $file, $m) !== 1) {
            return null;
        }
        [, $component, $extension] = $m;
        if (!\in_array($extension, self::FILES[$component] ?? [], true)) {
            return null;
        }

        return \dirname(__DIR__, 2) . '/resources/components/' . $component . '/' . $component . '.' . $extension;
    }
}
