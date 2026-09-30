<?php

/*
 * Router for `php artisan serve` (start.bat and demo.bat), replacing
 * Laravel's default so that phones load less over Wi-Fi:
 *   - built CSS/JS (file names change on every build) are cached for a year
 *     and sent gzipped,
 *   - pages are sent gzipped.
 * Everything else behaves exactly like Laravel's default router.
 */

$publicPath = getcwd();
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$gzip = function_exists('gzencode') && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip');

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    $types = ['css' => 'text/css; charset=UTF-8', 'js' => 'text/javascript; charset=UTF-8'];
    $extension = pathinfo($uri, PATHINFO_EXTENSION);

    if (! str_starts_with($uri, '/build/assets/') || ! isset($types[$extension]) || str_contains($uri, '..')) {
        return false;
    }

    header('Content-Type: '.$types[$extension]);
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Vary: Accept-Encoding');
    $body = file_get_contents($publicPath.$uri);
    if ($gzip) {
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
