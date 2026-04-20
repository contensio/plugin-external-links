<?php

/**
 * External Links - Contensio plugin.
 * https://contensio.com
 *
 * @copyright   Copyright (c) 2026 Iosif Gabriel Chimilevschi
 * @license     https://www.gnu.org/licenses/agpl-3.0.txt  AGPL-3.0-or-later
 */

namespace Contensio\Plugins\ExternalLinks;

use Contensio\Support\Hook;
use Illuminate\Support\ServiceProvider;

class ExternalLinksServiceProvider extends ServiceProvider
{
    protected string $ns = 'contensio-external-links';

    public function boot(): void
    {
        // Apply a filter to the fully-rendered post body HTML.
        // Any <a href="https://..."> pointing to a different host gets
        // target="_blank" and rel="noopener noreferrer" added automatically.
        Hook::addFilter('contensio/content/body', function (string $html): string {
            $host = parse_url(config('app.url'), PHP_URL_HOST) ?? '';

            return preg_replace_callback(
                '/<a\s([^>]*)href=["\']?(https?:\/\/[^"\'>\s]+)["\']?([^>]*)>/i',
                function (array $m) use ($host) {
                    $attrs    = $m[1] . $m[3];
                    $href     = $m[2];
                    $linkHost = parse_url($href, PHP_URL_HOST) ?? '';

                    // Internal links - leave untouched
                    if ($linkHost === $host || str_ends_with($linkHost, '.' . $host)) {
                        return $m[0];
                    }

                    // Strip any existing target/rel to avoid duplicates
                    $attrs = preg_replace('/\s*(target|rel)=["\'][^"\']*["\']/i', '', $attrs);

                    return '<a ' . trim($attrs) . ' href="' . $href . '" target="_blank" rel="noopener noreferrer">';
                },
                $html
            ) ?? $html;
        });
    }
}
