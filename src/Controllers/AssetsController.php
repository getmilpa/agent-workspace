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

namespace Milpa\AgentWorkspace\Controllers;

use Milpa\AgentWorkspace\Live\DesktopAssets;
use Milpa\Http\Routing\RouteResult;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Serves the vendored Milpa design system (@milpa/design) as static CSS (greenhouse decisions/0479), and
 * the per-component files each declared view brings with it (greenhouse decisions/0211).
 *
 * The dashboard is built from the real design system — the `tierra/oro/olivo` tokens and the `mui-*`
 * components — so the shell links these two stylesheets instead of hand-rolling its look. They are shipped
 * inside the package (`assets/milpa/`) and served here with a long immutable cache; the content never
 * changes for a given release.
 *
 * On top of that, a Desktop component keeps its CSS in its own file and its behaviour in its own client
 * module: {@see component()} serves `GET /desktop/assets/c/<component>.css|js` from
 * `resources/components/<component>/<component>.<ext>`. The name is validated against
 * {@see DesktopAssets::path()} — the map the renderers declare from — before it ever reaches the
 * filesystem, so an unknown name is a 404, never a guess at a path. Like the design-system stylesheets
 * these are PACKAGE files and carry no gate: a JSON 401 to a `<link>` or `<script>` breaks the page in
 * silence.
 *
 * They do NOT carry the design system's immutable year: a component's file is asked for by a page AND by whatever a
 * plugin or a house wrote by hand, with or without the `?v=` that {@see DesktopAssets::url()} names its content by. The
 * mark is what an upgrade relies on — the factory names, the members a binding says and the `data-*` hooks are a
 * CONTRACT between the two halves of a component, so a stale half is a dead surface — and the hour is what bounds a URL
 * that carries none.
 */
final class AssetsController
{
    /*
     * NO HAY `tokens()`, `bundle()` NI `css()`, Y LOS CAZÓ EL CENSO DE LA CASA, NO YO.
     *
     * Eran los handlers de `GET /desktop/assets/tokens.css` y `/bundle.css`, dos rutas que se fueron con
     * la página. Borré las rutas y me dejé los métodos: el censo de piezas sin cablear los reportó como
     * «used only by its own tests» en el mismo commit (greenhouse decisions/0213, decisions/0283).
     *
     * `assets/milpa/tokens.css` y `assets/milpa/bundle.css` se van con ellos: el panel sirve su propio
     * sistema de diseño desde `/milpa/admin/assets/…`, medido como cero referencias a estos dos en un
     * panel renderizado.
     *
     * Lo que queda es `component()`, que sirve `/desktop/assets/c/{file}` — de donde el panel carga sus
     * 42 archivos, y la ruta cuyo borrado lo habría destripado en silencio.
     */
    /**
     * What a file whose URL carries no version may be cached for: an hour, revalidated after it.
     *
     * The same value the host serves its own runtime with
     * — one policy for every file that carries BEHAVIOUR, so an upgrade cannot leave a browser running a
     * module from a previous release against this release's markup.
     */
    public const string BEHAVIOUR_CACHE = 'public, max-age=3600';

    /**
     * One declared view's own file: `GET /desktop/assets/c/<component>.css` or `…/<component>.js`.
     *
     * The route captures the whole last segment (`{file}`), so one route family serves both extensions;
     * the name is resolved to a package path only when a renderer actually declares it.
     *
     * Cached for an hour, not for the design system's year: the URL carries no version, so an immutable
     * answer would pin a released component's markup to a previous release's module.
     */
    public function component(ServerRequestInterface $request): ResponseInterface
    {
        $result = $request->getAttribute(RouteResult::ATTRIBUTE);
        $file = $result instanceof RouteResult ? (string) $result->parameter('file', '') : '';
        $path = $file === '' ? null : DesktopAssets::path($file);
        $body = $path !== null && is_file($path) ? (string) file_get_contents($path) : '';

        if ($body === '') {
            return new Response(404, ['Content-Type' => 'text/plain; charset=utf-8', 'X-Content-Type-Options' => 'nosniff'], 'not found');
        }

        return new Response(
            200,
            [
                'Content-Type' => str_ends_with($file, '.js') ? 'application/javascript; charset=utf-8' : 'text/css; charset=utf-8',
                'Cache-Control' => self::BEHAVIOUR_CACHE,
                'X-Content-Type-Options' => 'nosniff',
            ],
            $body,
        );
    }

}
