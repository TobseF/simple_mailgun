<?php
/**
 * Mail-Bot – GET Endpoint (all parameters via query string)
 *
 * GET /send?to={to}&text={text}
 * GET /send?to={to}&html={html}&subject={subject}
 *
 * Parameters:
 *   to      - Required: "alex", "tobse", or "alex,tobse"
 *   subject - Optional: email subject (default: "Message from Mail-Bot")
 *   text    - Plain text body
 *   html    - HTML body (alternative to or combined with text)
 *
 * Example:
 *   curl "https://server/send?to=tobse&text=Hello+World"
 */

declare(strict_types=1);

require_once __DIR__ . '/mail-helper.php';

header('Content-Type: application/json; charset=utf-8');

requireApiKey();

$to = trim($_GET['to'] ?? '');
$subject = trim($_GET['subject'] ?? 'Message from Mail-Bot');
$text = isset($_GET['text']) ? $_GET['text'] : null;
$html = isset($_GET['html']) ? $_GET['html'] : null;

sendAndRespond(to: $to, subject: $subject, text: $text, html: $html);
