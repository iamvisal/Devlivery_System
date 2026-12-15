<?php

declare(strict_types=1);

/**
 * Single-port router for `php -S localhost:8080 router.php`.
 *
 *   /            -> frontend  (docroot: frontend/web)
 *   /admin/...   -> backend   (docroot: backend/web)
 *   /api/...     -> api      (entry:   api/web/index.php)
 *
 * Static files are served directly with exact Content-Type headers;
 * everything else is forwarded to the tier's index.php.
 */

$root = __DIR__;

$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($uri === '') {
    $uri = '/';
}

// Tier map: prefix => [docroot, entry, baseUrl]
$tiers = [
    '/admin' => ['docroot' => $root . '/backend/web', 'entry' => $root . '/backend/web/index.php'],
    '/api'   => ['docroot' => $root . '/api/web',     'entry' => $root . '/api/web/index.php'],
    ''       => ['docroot' => $root . '/frontend/web', 'entry' => $root . '/frontend/web/index.php'],
];

$tier = $tiers[''];
$relativeUri = $uri;
foreach ($tiers as $prefix => $conf) {
    if ($prefix === '') {
        continue;
    }
    if ($uri === $prefix || str_starts_with($uri, $prefix . '/')) {
        $tier = $conf;
        $relativeUri = $uri === $prefix ? '/' : substr($uri, strlen($prefix));
        break;
    }
}

// MIME map for static assets.
$mime = [
    'css'       => 'text/css; charset=utf-8',
    'js'        => 'application/javascript; charset=utf-8',
    'mjs'       => 'application/javascript; charset=utf-8',
    'json'      => 'application/json; charset=utf-8',
    'map'       => 'application/json; charset=utf-8',
    'html'      => 'text/html; charset=utf-8',
    'txt'       => 'text/plain; charset=utf-8',
    'md'        => 'text/plain; charset=utf-8',
    'ico'       => 'image/x-icon',
    'png'       => 'image/png',
    'jpg'       => 'image/jpeg',
    'jpeg'      => 'image/jpeg',
    'gif'       => 'image/gif',
    'svg'       => 'image/svg+xml',
    'webp'      => 'image/webp',
    'avif'      => 'image/avif',
    'woff'      => 'font/woff',
    'woff2'     => 'font/woff2',
    'ttf'       => 'font/ttf',
    'otf'       => 'font/otf',
    'eot'       => 'application/vnd.ms-fontobject',
    'pdf'       => 'application/pdf',
    'xml'       => 'application/xml; charset=utf-8',
    'webmanifest' => 'application/manifest+json; charset=utf-8',
];

function serveStaticFile(string $file): void
{
    global $mime;
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $contentType = $mime[$ext] ?? 'application/octet-stream';
    $size = filesize($file);

    // Revalidate css/js so stale browser copies never mask the current app;
    // images and fonts keep a plain 1h cache.
    if (in_array($ext, ['css', 'js', 'mjs'], true)) {
        $mtime = filemtime($file);
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('Cache-Control: no-cache');
        if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $mtime) {
            http_response_code(304);
            return;
        }
    } else {
        header('Cache-Control: public, max-age=3600');
    }

    http_response_code(200);
    header('Content-Type: ' . $contentType);
    header('Content-Length: ' . $size);

    readfile($file);
}

// 1. Try to serve the file statically from the tier docroot.
$file = $tier['docroot'] . $relativeUri;
$realFile = realpath($file);
$realDocroot = realpath($tier['docroot']);

if ($realFile !== false && $realDocroot !== false
    && str_starts_with($realFile, $realDocroot . DIRECTORY_SEPARATOR)
    && is_file($realFile)) {
    serveStaticFile($realFile);
    exit;
}

// 1b. Fallback: shared common/web assets (served from both tier roots,
// e.g. /css/kampu-ui.css for frontend and /admin/css/kampu-ui.css for admin).
$commonFile = $root . '/common/web' . $relativeUri;
$realCommonFile = realpath($commonFile);
$realCommonDocroot = realpath($root . '/common/web');

if ($realCommonFile !== false && $realCommonDocroot !== false
    && str_starts_with($realCommonFile, $realCommonDocroot . DIRECTORY_SEPARATOR)
    && is_file($realCommonFile)) {
    serveStaticFile($realCommonFile);
    exit;
}

// 2. Forward to the tier's entry point.
$_SERVER['SCRIPT_FILENAME'] = $tier['entry'];
// Tell Yii this is the tier root (baseUrl '' for frontend, '/admin', '/api' for the rest).
$_SERVER['SCRIPT_NAME'] = match (true) {
    str_starts_with($uri, '/admin') => '/admin',
    str_starts_with($uri, '/api')   => '/api',
    default                          => '',
};

require $tier['entry'];
