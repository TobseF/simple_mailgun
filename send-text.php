<?php
/**
 * Mail-Bot – Plain-Text-Endpunkt
 *
 * POST /send-text/{to}
 * POST /send-text/{to}/{subject}
 *
 * Pfad-Parameter:
 *   {to}      - "mel", "tobse" oder "mel,tobse"
 *   {subject} - Optional, Standard: "Nachricht vom Mail-Bot"
 *
 * Request-Body:
 *   Raw Plain Text (Content-Type beliebig, wird direkt als Textinhalt verwendet)
 *
 * Beispiel:
 *   curl -X POST https://server/send-text/tobse/Hallo \
 *        --data-raw "Das ist mein Nachrichtentext."
 */

declare(strict_types=1);

require_once __DIR__ . '/mail-helper.php';

header('Content-Type: application/json; charset=utf-8');

requireApiKey();

// ── Pfad auslesen ─────────────────────────────────────────────────────────
// PATH_INFO: /tobse  oder  /tobse/Mein%20Betreff
$pathInfo = trim($_SERVER['PATH_INFO'] ?? '', '/');
$segments = $pathInfo !== '' ? explode('/', $pathInfo, 2) : [];

$to      = urldecode($segments[0] ?? '');
$subject = urldecode($segments[1] ?? 'Nachricht vom Mail-Bot');
$text    = file_get_contents('php://input');

// ── Validierung ───────────────────────────────────────────────────────────
if (empty($to)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Empfänger fehlt. Verwendung: POST /send-text/{to}/{subject}']);
    exit;
}

if (trim($text) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Body ist leer – bitte Plain-Text als Request-Body senden.']);
    exit;
}

// ── Senden ────────────────────────────────────────────────────────────────
sendAndRespond(to: $to, subject: $subject, text: $text, html: null);
