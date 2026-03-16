<?php
/**
 * Mail-Bot – HTML-Endpunkt
 *
 * POST /send-html/{to}
 * POST /send-html/{to}/{subject}
 *
 * Pfad-Parameter:
 *   {to}      - "mel", "tobse" oder "mel,tobse"
 *   {subject} - Optional, Standard: "Nachricht vom Mail-Bot"
 *
 * Request-Body:
 *   Raw HTML (Content-Type beliebig, wird direkt als HTML-Inhalt verwendet)
 *
 * Beispiel:
 *   curl -X POST https://server/send-html/mel,tobse/Einladung \
 *        --data-raw "<h1>Hallo!</h1><p>Das ist eine HTML-Mail.</p>"
 */

declare(strict_types=1);

require_once __DIR__ . '/mail-helper.php';

header('Content-Type: application/json; charset=utf-8');

requireApiKey();

// ── Pfad auslesen ─────────────────────────────────────────────────────────
$pathInfo = trim($_SERVER['PATH_INFO'] ?? '', '/');
$segments = $pathInfo !== '' ? explode('/', $pathInfo, 2) : [];

$to      = urldecode($segments[0] ?? '');
$subject = urldecode($segments[1] ?? 'Nachricht vom Mail-Bot');
$html    = file_get_contents('php://input');

// ── Validierung ───────────────────────────────────────────────────────────
if (empty($to)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Empfänger fehlt. Verwendung: POST /send-html/{to}/{subject}']);
    exit;
}

if (trim($html) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Body ist leer – bitte HTML als Request-Body senden.']);
    exit;
}

// ── Senden ────────────────────────────────────────────────────────────────
sendAndRespond(to: $to, subject: $subject, text: null, html: $html);
