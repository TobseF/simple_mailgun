<?php
/**
 * Mail-Bot – GET-Endpunkt (alle Parameter per Query-String)
 *
 * GET /send?to={to}&text={text}
 * GET /send?to={to}&html={html}&subject={betreff}
 *
 * Parameter:
 *   to      - Pflicht: "mel", "tobse" oder "mel,tobse"
 *   subject - Optional: Betreff (Standard: "Nachricht vom Mail-Bot")
 *   text    - Plain-Text-Inhalt
 *   html    - HTML-Inhalt (alternativ oder zusätzlich zu text)
 *
 * Beispiel:
 *   curl "https://server/send?to=tobse&text=Hallo+Welt"
 */

declare(strict_types=1);

require_once __DIR__ . '/mail-helper.php';

header('Content-Type: application/json; charset=utf-8');

requireApiKey();

$to      = trim($_GET['to']      ?? '');
$subject = trim($_GET['subject'] ?? 'Nachricht vom Mail-Bot');
$text    = isset($_GET['text'])   ? $_GET['text']   : null;
$html    = isset($_GET['html'])   ? $_GET['html']   : null;

sendAndRespond(to: $to, subject: $subject, text: $text, html: $html);
