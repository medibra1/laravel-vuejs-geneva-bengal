<?php

namespace App\Http\Middleware;

use App\Enums\SiteFeature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 404s a public route whose module is switched off in the Settings screen
 * (see SiteFeature). Hiding a link isn't enough: a bookmarked URL, a
 * search engine or a bot posting straight to a form endpoint would still
 * reach it.
 */
class EnsureFeatureEnabled
{
    /**
     * Route-definition helper: ->middleware(EnsureFeatureEnabled::for(SiteFeature::Newsletter)).
     */
    public static function for(SiteFeature $feature): string
    {
        return self::class.':'.$feature->value;
    }

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(SiteFeature::from($feature)->enabled(), 404);

        return $next($request);
    }
}
