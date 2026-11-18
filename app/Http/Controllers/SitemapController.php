<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * sitemap.xml and robots.txt for search engines (Google Search Console).
 * Only public pages are listed; staff pages are kept out of search.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        // The demo copy has no sitemap: it should never show up in search.
        abort_if(config('app.demo'), 404);

        $latest = Announcement::query()->live()->max('updated_at');

        $urls = [
            ['loc' => route('welcome'), 'changefreq' => 'hourly', 'priority' => '1.0'],
            ['loc' => route('passenger'), 'changefreq' => 'always', 'priority' => '0.9'],
            ['loc' => route('announcements.index'), 'changefreq' => 'daily', 'priority' => '0.7', 'lastmod' => $latest],
        ];

        Announcement::query()->live()->orderByDesc('published_at')->limit(500)
            ->get(['id', 'published_at', 'updated_at'])
            ->each(function (Announcement $post) use (&$urls) {
                $urls[] = [
                    'loc' => route('announcements.show', $post),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                    'lastmod' => $post->updated_at ?? $post->published_at,
                ];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc>';
            if (! empty($url['lastmod'])) {
                $xml .= '<lastmod>'.Carbon::parse($url['lastmod'])->toAtomString().'</lastmod>';
            }
            $xml .= '<changefreq>'.$url['changefreq'].'</changefreq><priority>'.$url['priority'].'</priority></url>'."\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        if (config('app.demo')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /inspector',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /profile',
            'Disallow: /lang/',
            'Disallow: /styleguide',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
