<?php

declare(strict_types=1);

namespace App\PublicFrontend;

use Closure;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\ElementCaches;
use CraftCms\Cms\Support\Facades\Sites;
use CraftCms\DependencyAwareCache\Facades\DependencyCache;
use Illuminate\Http\Request;
use Robuust\CraftInertia\Http\HandleEntryRequests;

/** Project example: cache explicit public arrays, never responses or elements. */
final class PublicContentCache
{
    /**
     * @param Request $request Current request after Craft resolves the site and any tokens.
     * @param Entry $entry The actual matched entry used to check guest eligibility.
     * @param array $inputs Projection name and all normalized inputs that affect its result.
     * @param Closure(): array $project Selects public scalar and array values.
     * @return array The selected public data.
     */
    public static function remember(Request $request, Entry $entry, array $inputs, Closure $project): array
    {
        if (config('site-content.cacheEnabled') !== true
            || !$request->isMethod('GET')
            || !app(HandleEntryRequests::class)->isPublicGuest($request, $entry)) {
            return $project();
        }

        $site = Sites::getCurrentSite();
        $key = 'site-content:'.hash('sha256', json_encode([
            // Bump when projection code, transforms or deployment inputs change.
            'v2', $site->id, $site->uid, $site->language, $site->getBaseUrl(), $inputs,
        ], JSON_THROW_ON_ERROR));
        $cached = DependencyCache::get($key);
        if ($cached !== null) {
            return $cached;
        }

        ElementCaches::startCollectingCacheInfo();
        try {
            $data = $project();
        } finally {
            [$dependency, $duration] = ElementCaches::stopCollectingCacheInfo();
        }

        $duration = min(300, $duration ?? 300);
        if ($duration > 0) {
            DependencyCache::put($key, $data, $duration, $dependency);
        }

        return $data;
    }
}
