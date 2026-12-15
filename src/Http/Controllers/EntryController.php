<?php

declare(strict_types=1);

namespace Robuust\CraftInertia\Http\Controllers;

use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Route\CurrentElement;
use CraftCms\Cms\Support\Facades\Sites;
use Illuminate\Http\Request;
use Robuust\CraftInertia\Http\HandleEntryRequests;
use Robuust\CraftInertia\Http\NativePageProps;
use Robuust\CraftInertia\Http\PublicPageContext;
use Robuust\CraftInertia\Http\PublicRenderer;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

/** Renders the authorized native element through an isolated public response. */
final class EntryController
{
    /** Methods supported by native Inertia entry pages. */
    private const array ALLOWED_METHODS = ['GET', 'HEAD'];

    /**
     * @param Request $request Native site request after site/token resolution.
     * @param Entry $entry Craft's matched live or authorized preview element.
     * @param string $component Explicit component selected by the section template.
     * @return Response Official Inertia HTML or page JSON with public response policies.
     * @throws MethodNotAllowedHttpException When the request cannot render an entry page.
     */
    public function __invoke(Request $request, #[CurrentElement] Entry $entry, string $component): Response
    {
        if (!in_array($request->getMethod(), self::ALLOWED_METHODS, true)) {
            throw new MethodNotAllowedHttpException(self::ALLOWED_METHODS);
        }

        $effectiveRobots = 'noindex, nofollow';
        $response = app(PublicRenderer::class)->render($request, $component, function (string $robots) use ($entry, $request, &$effectiveRobots): array {
            $props = app(NativePageProps::class)->resolve(new PublicPageContext($entry, Sites::getCurrentSite(), $request, $robots));
            $effectiveRobots = $props['head']['robots'];
            return $props;
        }, $entry);

        // Project metadata may restrict policy further; adapter 409/error responses still force noindex.
        return app(HandleEntryRequests::class)->protectResponse($response, $effectiveRobots);
    }
}
