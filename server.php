<?php

/*
 * Router for `php artisan serve` (start.bat and demo.bat), replacing
 * Laravel's default so that phones load less over Wi-Fi:
 *   - built CSS/JS (file names change on every build) are cached for a year
 *     and sent gzipped,
 *   - SVG images (the logo and tab icon) are sent gzipped and cached for a week,
 *   - pages are sent gzipped.
 * Everything else behaves exactly like Laravel's default router.
 */

$publicPath = getcwd();
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$gzip = function_exists('gzencode') && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip');

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    $extension = pathinfo($uri, PATHINFO_EXTENSION);
    $rule = match (true) {
        str_contains($uri, '..') => null,
        str_starts_with($uri, '/build/assets/') && $extension === 'css' => ['text/css; charset=UTF-8', 'public, max-age=31536000, immutable'],
        str_starts_with($uri, '/build/assets/') && $extension === 'js' => ['text/javascript; charset=UTF-8', 'public, max-age=31536000, immutable'],
        str_starts_with($uri, '/images/') && $extension === 'svg' => ['image/svg+xml', 'public, max-age=604800'],
        str_starts_with($uri, '/images/') && $extension === 'webp' => ['image/webp', 'public, max-age=604800'],
        default => null,
    };

    if (! $rule) {
        return false;
    }

    header('Content-Type: '.$rule[0]);
    header('Cache-Control: '.$rule[1]);
    header('Vary: Accept-Encoding');
    $body = file_get_contents($publicPath.$uri);
    if ($gzip && $extension !== 'webp') { // WebP is already compressed
        header('Content-Encoding: gzip');
        $body = gzencode($body, 6);
    }
    header('Content-Length: '.strlen($body));
    echo $body;

    return true;
}

file_put_contents('php://stdout', sprintf(
    "[%s] %s:%s [%s] URI: %s\n",
    date('D M j H:i:s Y'), $_SERVER['REMOTE_ADDR'], $_SERVER['REMOTE_PORT'], $_SERVER['REQUEST_METHOD'], $uri,
));

if ($gzip && function_exists('ob_gzhandler')) {
    ob_start('ob_gzhandler');
}

require_once $publicPath.'/index.php';
