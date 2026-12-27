# Upgrading

## After 0.97 — the markup carries names, not expressions

The workspace runs under a strict Content-Security-Policy. Nothing you configured changes, and nothing a person sees.
**Requires `milpa/live-web >= 0.37`.** What can break a house or a plugin that reached into the markup:

- **Selectors and assertions on the old bindings.** `x-data="desktopTabs({ … })"` is `x-data="desktopTabs"` with its
  configuration in `data-milpa-config`; `@click="select('work')"` is `@click="choose"` on the element that says
  `data-tab="work"`. The `data-*` hooks, the ids and the classes are the ones that were there. `select()`, `isActive()`,
  `pick()`, `isMode()`, `open`, `saved` and the other members a caller could use are still there too.
- **`x-data` is gone from the session strip**, which bound nothing. The region's root is now the `desktopPanes` scope.
- **The composer's meter** is an `<svg class="mui-progress__bar">` with a `width`, coloured by the design system's
  `mui-progress--success|warning|danger`. `--composer-meter`, `--composer-meter-color` and `.composer-meter__bar` are
  gone. The Context tab's `.ctx-meter__fill` is an `<svg>` too.
- **Component URLs end in `?v=<content>`.** `DesktopAssets::url()` answers with it, so an updated page never meets the
  module a browser kept. The route is the same and still answers a URL without the mark.
- **A panel your plugin contributes with an inline `<script>`** keeps working until the house sends the header. Serve the
  script as a file before that: the README's example does.

## To 0.76

Three retirements, each measured byte-identical on a fresh app before it shipped (greenhouse `decisions/0388`,
`evidence/0705`, `evidence/0706`):

- **`AgentWorkspacePlugin::COMPONENTS` is gone.** It was a second list of what `Surfaces` and `DeepScreens`
  declare. Ask the plugin — `declaredComponents()` — or the declaring sites: `Surfaces::components()` and
  `DeepScreens::components()`.
- **The surfaces and the store are no longer registered in the container.** `Tabs`, `WorkBoard`, `Activity`,
  `Context`, `Gate`, `Thinking`, `AgentMessage`, `MessagePrototypes`, `Conversation`, `SessionStrip`, `ComposerBar`,
  `ComposerField` and `DesktopStore` were registered by `boot()` and resolved by nobody — no package in the family, no test, no
  documented door (greenhouse `evidence/0705`). `$container->get(Tabs::class)` now throws instead of handing back
  the shared instance, and **there is no replacement for holding a surface instance**: the registry
  (`DesktopComponents`) returns definitions and renderers, never the surface. A plugin that wants to extend a
  surface subscribes to its render events — `desktop.<surface>.before_render` / `after_render`, documented in the
  README — which is the door that always existed. The controllers (`MutationController`, `AssetsController`,
  `HubController`) stay registered: the router resolves them on every request.
- **`routes()` declares by verb** (`Route::get`/`Route::post` behind one door, `Route::behind`) and therefore
  **requires `milpa/http >= 0.5`**. The route table is the same; only the declaration ORDER changed (the four
  gated routes first, the public component assets last).

The metadata `version` now tracks the package version (`// x-release-please-version`); it read `0.1.0` before.

## From `milpa/desktop-app`

This package was renamed. Replace the requirement and the namespace:

```diff
-  "milpa/desktop-app": ">=0.54 <1.0"
+  "milpa/agent-workspace": ">=0.55 <1.0"
```

```diff
-use Milpa\DesktopApp\DesktopAppPlugin;
+use Milpa\AgentWorkspace\AgentWorkspacePlugin;
```

Every `Milpa\DesktopApp\…` class is now `Milpa\AgentWorkspace\…`, and `DesktopAppPlugin` is
`AgentWorkspacePlugin`. **Nothing else changed**: the routes, the components, the events and the behaviour are
byte-identical, and the suite that proves it is the same 297 tests.

**The capability id changed too**, because it was the loudest form of the lie:

```diff
-  id: desktop-app        provides: [desktop-shell, http-shell]
+  id: agent-workspace    provides: [agent-workspace]
```

## Why

The name said *desktop* and delivered *agent*. Measured when the decision was taken: this package declared twelve
routes and all of them were agent workspace, while `milpa/admin` — six weeks older — held the section contract,
the native sections, the gate, the settings and the i18n. And greenhouse `decisions/0210` was already titled
*"the Desktop as a guest of the admin"*: the inversion had been decided and built, and only the package names
still said otherwise.

So: **the panel is `milpa/admin`. This is a tenant of it, and it is opt-in** — an app has a panel without it.

**The routes stay `/desktop/*`** on purpose. `Desktop` is the product a human opens; `agent-workspace` is the
package that provides one of its sections. Both names are true now, which is the whole point of the rename.

See greenhouse `decisions/0220`.
