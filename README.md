# 📧 Simple Mailgun Email API

REST endpoint for sending emails to predefined recipients.

| 🇩🇪 German version available on branch [german](https://github.com/TobseF/simple_mailgun/tree/german)

## Configuration

Edit `mail.properties`:

```properties
# API key security (SHA-256 hash of the actual key)
api_key_hash=ENTER_HASH_HERE

smtp_host=mail.hosting.de
smtp_port=587
smtp_user=bot@tobse.eu
smtp_password=YOUR_PASSWORD

recipient_alex=alex@example.com
recipient_tobse=tobse@tobse.eu
```

### Setting Up the API Key

1. Choose a key, e.g. `mySecretPassword42`
2. Generate the SHA-256 hash:
   ```bash
   # Linux/macOS
   echo -n "mySecretPassword42" | sha256sum

   # PHP (run once)
   php -r "echo hash('sha256', 'mySecretPassword42');"
   ```
3. Enter the hash in `mail.properties` under `api_key_hash=`

### Passing the API Key

The key can be passed in two ways (header takes precedence):

| Method | Example |
|---|---|
| HTTP Header | `X-API-Key: mySecretPassword42` |
| Query Parameter | `?key=mySecretPassword42` |

---

## Endpoints

### 1. `GET /send` – all parameters via query string

```
GET /send?to={to}&text={text}
GET /send?to={to}&html={html}&subject={subject}
```

| Parameter | Required | Description |
|-----------|----------|-------------|
| `to`      | ✅       | `alex`, `tobse`, or `alex,tobse` |
| `subject` | ❌       | Email subject (default: "Message from Mail-Bot") |
| `text`    | ✅*      | Plain text body |
| `html`    | ✅*      | HTML body |

*At least `text` or `html` must be provided.

```bash
curl "https://server/send?to=tobse&text=Hello+World"
curl "https://server/send?to=alex,tobse&html=<b>Hi</b>&subject=Test"
```

---

### 2. `POST /send-text/{to}[/{subject}]` – Plain Text

`to` and `subject` are path parameters; the message text is sent directly as the request body.

```
POST /send-text/tobse
POST /send-text/alex,tobse/My Subject
```

```bash
# Simple text
curl -X POST https://server/send-text/tobse \
     --data-raw "Hello Tobse! Here is your message."

# With subject (URL-encoded in the path)
curl -X POST https://server/send-text/tobse/Important%20Info \
     --data-raw "The body does not need to be encoded."

# To both recipients
curl -X POST https://server/send-text/alex,tobse/Invitation \
     --data-raw "You are both invited!"
```

---

### 3. `POST /send-html/{to}[/{subject}]` – HTML

`to` and `subject` are path parameters; HTML is sent directly as the request body.

```
POST /send-html/alex
POST /send-html/alex,tobse/Newsletter
```

```bash
# Simple HTML
curl -X POST https://server/send-html/alex \
     --data-raw "<h1>Hello alex!</h1><p>This is an <strong>HTML</strong> email.</p>"

# With subject
curl -X POST https://server/send-html/tobse/Invitation \
     --data-raw "<h2>Party!</h2><p>Come on over 🎉</p>"

# To both with subject
curl -X POST https://server/send-html/alex,tobse/Newsletter \
     --data-raw "<p>News for both of you.</p>"
```

---

## Response

**Success (200):**
```json
{
  "success": true,
  "sent_to": ["tobse"],
  "message": "Mail(s) sent successfully."
}
```

**Error (400/500):**
```json
{
  "success": false,
  "error": "Error message"
}
```

---

## File Structure

```
mail-bot-api/
├── send.php          ← GET endpoint (query parameters)
├── send-text.php     ← POST endpoint plain text (path parameters + raw body)
├── send-html.php     ← POST endpoint HTML       (path parameters + raw body)
├── mail-helper.php   ← Shared SMTP logic (no direct HTTP access)
├── mail.properties   ← Credentials            (no direct HTTP access)
├── .htaccess         ← URL rewriting + access protection
└── README.md
```

## Security

- `mail.properties` and `mail-helper.php` are protected via `.htaccess`.
- The endpoint should only be accessible over HTTPS.
- Optional: add an IP allowlist or a static API token.
