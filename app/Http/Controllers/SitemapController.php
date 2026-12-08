<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Support\Settings;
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
            ['loc' => route('fares'), 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => route('announcements.index'), 'changefreq' => 'daily', 'priority' => '0.7', 'lastmod' => $latest],
            ['loc' => route('padala'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => route('privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => route('terms'), 'changefreq' => 'yearly', 'priority' => '0.3'],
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

    /**
     * llms.txt: a short plain-text guide to the site for AI assistants and
     * search tools (llmstxt.org), so they describe ByahengPabama correctly.
     */
    public function llms(Settings $settings): Response
    {
        abort_if(config('app.demo'), 404);

        $lines = [
            '# ByahengPabama',
            '',
            '> ByahengPabama is the bus tracker and fare guide for Pabama Corporation buses between CDO Agora Terminal (Cagayan de Oro) and Kibawe, Bukidnon, Philippines. Passengers see where each bus is, about when it reaches their stop, and the fare. It is free and needs no app or sign-up.',
            '',
            'Bus positions come from Line Inspectors who report each bus as it passes their checkpoint (CDO Agora Terminal, Manolo Fortich, Malaybalay, Valencia, Maramag, Don Carlos, Kibawe); arrival times are estimates from the last report, not live GPS. Fares follow LTFRB rates for ordinary and aircon buses, with 20% off for students, senior citizens and PWDs. The site is in English, Tagalog (Filipino) and Bisaya (Cebuano). "ByahengPabama" is one word, from the Filipino "byahe" (trip).',
            '',
            '## Pages',
            '',
            '- [Track a bus]('.route('passenger').'): buses coming to a stop and their estimated arrival',
            '- [Fares]('.route('fares').'): fare calculator and the full stop-to-stop fare matrix',
            '- [Announcements]('.route('announcements.index').'): advisories, schedule changes, lost and found',
            '- [Data Privacy]('.route('privacy').'): what the site collects (no passenger accounts, no GPS)',
            '',
            '## Contact',
            '',
            '- Pabama Corporation hotline: '.($settings->real('company.hotline') ?? 'not published yet'),
            '- Email: '.($settings->real('company.email') ?? 'not published yet'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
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
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
