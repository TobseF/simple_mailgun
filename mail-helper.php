<?php
/**
 * Mail-Bot – Shared Helper Functions
 * Included by send.php, send-text.php, and send-html.php.
 */

declare(strict_types=1);

// ── Load Configuration ─────────────────────────────────────────────────────

$propertiesFile = __DIR__ . '/mail.properties';

if (!file_exists($propertiesFile)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Configuration file not found.']);
    exit;
}

$_config = parseProperties($propertiesFile);

define('SMTP_HOST', $_config['smtp_host'] ?? '');
define('SMTP_PORT', (int) ($_config['smtp_port'] ?? 587));
define('SMTP_USER', $_config['smtp_user'] ?? '');
define('SMTP_PASSWORD', $_config['smtp_password'] ?? '');

define('RECIPIENTS', [
    'alex' => $_config['recipient_alex'] ?? '',
    'tobse' => $_config['recipient_tobse'] ?? '',
]);

define('API_KEY_HASH', $_config['api_key_hash'] ?? '');

// ═══════════════════════════════════════════════════════════════════════════
// Helper Functions
// ═══════════════════════════════════════════════════════════════════════════

/**
 * Validates the API key and terminates the request with 401 if it is invalid.
 *
 * The key is compared as a SHA-256 hash (timing-safe via hash_equals).
 * Passed via:
 *   - GET/POST parameter: ?key=...
 *   - HTTP header:        X-API-Key: ...
 */
function requireApiKey(): void
{
    $storedHash = API_KEY_HASH;

    if ($storedHash === '' || $storedHash === 'HASH_HIER_EINTRAGEN') {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'API key is not configured on the server.']);
        exit;
    }

    // Read the key from header or query parameter
    $provided = $_SERVER['HTTP_X_API_KEY']
        ?? $_GET['key']
        ?? $_POST['key']
        ?? null;

    if ($provided === null || $provided === '') {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'API key missing. Please provide it via the X-API-Key header or the ?key= parameter.']);
        exit;
    }

    $providedHash = hash('sha256', $provided);

    if (!hash_equals($storedHash, $providedHash)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid API key.']);
        exit;
    }
}

/**
 * Resolves recipient shortcodes, sends emails, and outputs a JSON response.
 */
function sendAndRespond(string $to, string $subject, ?string $text, ?string $html): void
{
    if (empty($to)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Parameter "to" is missing. Allowed values: alex, tobse, alex,tobse']);
        exit;
    }

    if ($text === null && $html === null) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Neither text nor HTML content was provided.']);
        exit;
    }

    // Resolve recipients
    $targets = array_map('trim', explode(',', $to));
    $resolved = [];

    foreach ($targets as $target) {
        $target = strtolower($target);
        $all = RECIPIENTS;

        if (!array_key_exists($target, $all)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => "Unknown recipient: \"$target\". Allowed: alex, tobse"]);
            exit;
        }
        if (empty($all[$target])) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => "Email address for \"$target\" is not configured."]);
            exit;
        }
        $resolved[$target] = $all[$target];
    }

    // Send
    $errors = [];
    $sent = [];

    foreach ($resolved as $name => $address) {
        $result = sendMail(
            smtpHost: SMTP_HOST,
            smtpPort: SMTP_PORT,
            smtpUser: SMTP_USER,
            smtpPassword: SMTP_PASSWORD,
            from: SMTP_USER,
            to: $address,
            subject: $subject,
            text: $text,
            html: $html
        );

        if ($result === true) {
            $sent[] = $name;
        } else {
            $errors[$name] = $result;
        }
    }

    // Response
    if (empty($errors)) {
        echo json_encode([
            'success' => true,
            'sent_to' => $sent,
            'message' => 'Mail(s) sent successfully.'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'sent_to' => $sent,
            'errors' => $errors,
            'message' => 'Errors occurred while sending.'
        ]);
    }
}

/**
 * Parses a simple .properties file (key=value, # comments).
 */
function parseProperties(string $file): array
{
    $result = [];
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        $result[$key] = $value;
    }

    return $result;
}

/**
 * Sends an email via SMTP with STARTTLS.
 *
 * @return true|string  true on success, error message as string on failure
 */
function sendMail(
    string $smtpHost,
    int $smtpPort,
    string $smtpUser,
    string $smtpPassword,
    string $from,
    string $to,
    string $subject,
    ?string $text,
    ?string $html
): true|string {

    $socket = @fsockopen($smtpHost, $smtpPort, $errno, $errstr, 10);
    if (!$socket) {
        return "Connection failed ($errno): $errstr";
    }

    $read = fn() => fgets($socket, 512);
    $send = function (string $cmd) use ($socket, $read): string {
        fwrite($socket, $cmd . "\r\n");
        return $read();
    };

    $read(); // 220 banner

    $resp = $send("EHLO localhost");
    while (str_starts_with($resp, '250-')) {
        $resp = $read();
    }

    $resp = $send("STARTTLS");
    if (!str_starts_with($resp, '220')) {
        fclose($socket);
        return "STARTTLS failed: $resp";
    }

    if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($socket);
        return 'TLS handshake failed.';
    }

    $resp = $send("EHLO localhost");
    while (str_starts_with($resp, '250-')) {
        $resp = $read();
    }

    $resp = $send("AUTH LOGIN");
    if (!str_starts_with($resp, '334')) {
        fclose($socket);
        return "AUTH LOGIN failed: $resp";
    }

    $resp = $send(base64_encode($smtpUser));
    if (!str_starts_with($resp, '334')) {
        fclose($socket);
        return "Username rejected: $resp";
    }

    $resp = $send(base64_encode($smtpPassword));
    if (!str_starts_with($resp, '235')) {
        fclose($socket);
        return "Authentication failed: $resp";
    }

    $send("MAIL FROM:<$from>");
    $send("RCPT TO:<$to>");
    $send("DATA");

    $boundary = 'boundary_' . md5(uniqid('', true));
    $date = date('r');
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    if ($html !== null && $text !== null) {
        $body = "Date: $date\r\nFrom: Mail-Bot <$from>\r\nTo: $to\r\nSubject: $encodedSubject\r\n";
        $body .= "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$boundary\"\r\n\r\n";
        $body .= "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($text)) . "\r\n";
        $body .= "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($html)) . "\r\n";
        $body .= "--$boundary--\r\n";
    } elseif ($html !== null) {
        $body = "Date: $date\r\nFrom: Mail-Bot <$from>\r\nTo: $to\r\nSubject: $encodedSubject\r\n";
        $body .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($html)) . "\r\n";
    } else {
        $body = "Date: $date\r\nFrom: Mail-Bot <$from>\r\nTo: $to\r\nSubject: $encodedSubject\r\n";
        $body .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($text)) . "\r\n";
    }

    fwrite($socket, $body . ".\r\n");
    $resp = $read();

    $send("QUIT");
    fclose($socket);

    if (!str_starts_with($resp, '250')) {
        return "Mail delivery failed: $resp";
    }

    return true;
}
