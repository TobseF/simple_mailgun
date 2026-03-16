<?php
/**
 * Mail-Bot – Central Router
 *
 * Invoked in two ways:
 *   1. Directly:         GET /index.php  → REQUEST_URI = /index.php
 *   2. As 404 handler (ErrorDocument 404 /index.php):
 *                        REQUEST_URI = /index.php, REDIRECT_URL = /send
 *
 * Routes:
 *   GET  /send                        → send.php
 *   POST /send-text/{to}[/{subject}]  → send-text.php  (Body = Plain Text)
 *   POST /send-html/{to}[/{subject}]  → send-html.php  (Body = HTML)
 */

declare(strict_types=1);

// Determine the actual URL:
// When invoked as an ErrorDocument handler, the original URL is stored
// in REDIRECT_URL, not in REQUEST_URI.
$redirectUrl = $_SERVER['REDIRECT_URL'] ?? null;
$requestUri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// If REQUEST_URI points to index.php but REDIRECT_URL contains a different URL:
// → we were called as a 404 handler
$uri = ($redirectUrl !== null && $redirectUrl !== $requestUri)
    ? $redirectUrl
    : $requestUri;

$uri    = '/' . ltrim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// In ErrorDocument mode, query parameters from the original URL are stored
// in REDIRECT_QUERY_STRING instead of $_GET – always merge them when present.
$redirectQs = $_SERVER['REDIRECT_QUERY_STRING'] ?? '';
if ($redirectQs !== '') {
    parse_str($redirectQs, $redirectGet);
    $_GET     = array_merge($redirectGet, $_GET);
    $_REQUEST = array_merge($redirectGet, $_REQUEST);
}

// ── Routing ─────────────────────────────────────────────────────────────────

// GET /send  →  send.php
if ($method === 'GET' && $uri === '/send') {
    http_response_code(200); // Reset the 404 status set by ErrorDocument
    require __DIR__ . '/send.php';
    exit;
}

// POST /send-text/{to}[/{subject}]  →  send-text.php
if ($method === 'POST' && preg_match('#^/send-text(/.*)?$#', $uri, $m)) {
    http_response_code(200);
    $_SERVER['PATH_INFO'] = $m[1] ?? '';
    require __DIR__ . '/send-text.php';
    exit;
}

// POST /send-html/{to}[/{subject}]  →  send-html.php
if ($method === 'POST' && preg_match('#^/send-html(/.*)?$#', $uri, $m)) {
    http_response_code(200);
    $_SERVER['PATH_INFO'] = $m[1] ?? '';
    require __DIR__ . '/send-html.php';
    exit;
}

// No matching route → genuine 404 response
http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => false,
    'error'   => 'Unknown route. Available: GET /send, POST /send-text/{to}, POST /send-html/{to}',
]);
