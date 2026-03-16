<?php
/**
 * Mail-Bot – zentraler Router
 *
 * Wird auf zwei Arten aufgerufen:
 *   1. Direkt:        GET /index.php  → REQUEST_URI = /index.php
 *   2. Als 404-Handler (ErrorDocument 404 /index.php):
 *                     REQUEST_URI = /index.php, REDIRECT_URL = /send
 *
 * Routen:
 *   GET  /send                        → send.php
 *   POST /send-text/{to}[/{subject}]  → send-text.php  (Body = Plain Text)
 *   POST /send-html/{to}[/{subject}]  → send-html.php  (Body = HTML)
 */

declare(strict_types=1);

// Echte URL ermitteln:
// Wenn wir als ErrorDocument-Handler aufgerufen werden, liegt die
// ursprüngliche URL in REDIRECT_URL, nicht in REQUEST_URI.
$redirectUrl = $_SERVER['REDIRECT_URL'] ?? null;
$requestUri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Wenn REQUEST_URI auf index.php zeigt aber REDIRECT_URL eine andere URL hat:
// → wir sind als 404-Handler aufgerufen worden
$uri = ($redirectUrl !== null && $redirectUrl !== $requestUri)
    ? $redirectUrl
    : $requestUri;

$uri    = '/' . ltrim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Im ErrorDocument-Modus liegen Query-Parameter der Original-URL
// in REDIRECT_QUERY_STRING statt in $_GET – immer einmergen wenn vorhanden.
$redirectQs = $_SERVER['REDIRECT_QUERY_STRING'] ?? '';
if ($redirectQs !== '') {
    parse_str($redirectQs, $redirectGet);
    $_GET     = array_merge($redirectGet, $_GET);
    $_REQUEST = array_merge($redirectGet, $_REQUEST);
}

// ── Routing ─────────────────────────────────────────────────────────────────

// GET /send  →  send.php
if ($method === 'GET' && $uri === '/send') {
    http_response_code(200); // 404-Status vom ErrorDocument zurücksetzen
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

// Keine bekannte Route → echte 404-Antwort
http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => false,
    'error'   => 'Unbekannte Route. Verfügbar: GET /send, POST /send-text/{to}, POST /send-html/{to}',
]);
