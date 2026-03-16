<?php
/**
 * Mail-Bot – HTML Endpoint
 *
 * POST /send-html/{to}
 * POST /send-html/{to}/{subject}
 *
 * Path parameters:
 *   {to}      - "alex", "tobse", or "alex,tobse"
 *   {subject} - Optional, default: "Message from Mail-Bot"
 *
 * Request body:
 *   Raw HTML (any Content-Type; used directly as the HTML body)
 *
 * Example:
 *   curl -X POST https://server/send-html/alex,tobse/Invitation \
 *        --data-raw "<h1>Hello!</h1><p>This is an HTML email.</p>"
 */

declare(strict_types=1);

require_once __DIR__ . '/mail-helper.php';

header('Content-Type: application/json; charset=utf-8');

requireApiKey();

// ── Read path ─────────────────────────────────────────────────────────────
$pathInfo = trim($_SERVER['PATH_INFO'] ?? '', '/');
$segments = $pathInfo !== '' ? explode('/', $pathInfo, 2) : [];

$to = urldecode($segments[0] ?? '');
$subject = urldecode($segments[1] ?? 'Message from Mail-Bot');
$html = file_get_contents('php://input');

// ── Validation ────────────────────────────────────────────────────────────
if (empty($to)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Recipient missing. Usage: POST /send-html/{to}/{subject}']);
    exit;
}

if (trim($html) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Body is empty – please send HTML as the request body.']);
    exit;
}

// ── Send ──────────────────────────────────────────────────────────────────
sendAndRespond(to: $to, subject: $subject, text: null, html: $html);
