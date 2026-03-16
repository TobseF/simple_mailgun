<?php
/**
 * Mail-Bot – Plain Text Endpoint
 *
 * POST /send-text/{to}
 * POST /send-text/{to}/{subject}
 *
 * Path parameters:
 *   {to}      - "alex", "tobse", or "alex,tobse"
 *   {subject} - Optional, default: "Message from Mail-Bot"
 *
 * Request body:
 *   Raw plain text (any Content-Type; used directly as the message body)
 *
 * Example:
 *   curl -X POST https://server/send-text/tobse/Hello \
 *        --data-raw "This is my message text."
 */

declare(strict_types=1);

require_once __DIR__ . '/mail-helper.php';

header('Content-Type: application/json; charset=utf-8');

requireApiKey();

// ── Read path ─────────────────────────────────────────────────────────────
// PATH_INFO: /tobse  or  /tobse/My%20Subject
$pathInfo = trim($_SERVER['PATH_INFO'] ?? '', '/');
$segments = $pathInfo !== '' ? explode('/', $pathInfo, 2) : [];

$to = urldecode($segments[0] ?? '');
$subject = urldecode($segments[1] ?? 'Message from Mail-Bot');
$text = file_get_contents('php://input');

// ── Validation ────────────────────────────────────────────────────────────
if (empty($to)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Recipient missing. Usage: POST /send-text/{to}/{subject}']);
    exit;
}

if (trim($text) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Body is empty – please send plain text as the request body.']);
    exit;
}

// ── Send ──────────────────────────────────────────────────────────────────
sendAndRespond(to: $to, subject: $subject, text: $text, html: null);
