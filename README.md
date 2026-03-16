# Mail-Bot API

REST-Endpunkt zum Versenden von E-Mails an vordefinierte Empfänger.

## Konfiguration

`mail.properties` anpassen:

```properties
# API-Key-Absicherung (SHA-256-Hash des echten Keys)
api_key_hash=HASH_HIER_EINTRAGEN

smtp_host=mail.hosting.de
smtp_port=587
smtp_user=bot@tobse.eu
smtp_password=DEIN_PASSWORT

recipient_mel=mel@example.com
recipient_tobse=tobse@tobse.eu
```

### API-Key einrichten

1. Einen Key wählen, z. B. `meinGeheimesPasswort42`
2. SHA-256-Hash erzeugen:
   ```bash
   # Linux/macOS
   echo -n "meinGeheimesPasswort42" | sha256sum

   # PHP (einmalig ausführen)
   php -r "echo hash('sha256', 'meinGeheimesPasswort42');"
   ```
3. Den Hash in `mail.properties` bei `api_key_hash=` eintragen

### API-Key übergeben

Der Key kann auf zwei Arten übergeben werden (Header hat Vorrang):

| Methode | Beispiel |
|---|---|
| HTTP-Header | `X-API-Key: meinGeheimesPasswort42` |
| Query-Parameter | `?key=meinGeheimesPasswort42` |

---

## Endpunkte

### 1. `GET /send` – alle Parameter per Query-String

```
GET /send?to={to}&text={text}
GET /send?to={to}&html={html}&subject={betreff}
```

| Parameter | Pflicht | Beschreibung |
|-----------|---------|--------------|
| `to`      | ✅      | `mel`, `tobse` oder `mel,tobse` |
| `subject` | ❌      | Betreff (Standard: "Nachricht vom Mail-Bot") |
| `text`    | ✅*     | Plain-Text-Inhalt |
| `html`    | ✅*     | HTML-Inhalt |

*Mindestens `text` oder `html` muss angegeben werden.

```bash
curl "https://server/send?to=tobse&text=Hallo+Welt"
curl "https://server/send?to=mel,tobse&html=<b>Hi</b>&subject=Test"
```

---

### 2. `POST /send-text/{to}[/{subject}]` – Plain Text

Parameter `to` und `subject` per Pfad, der Nachrichtentext direkt als Request-Body.

```
POST /send-text/tobse
POST /send-text/mel,tobse/Mein Betreff
```

```bash
# Einfacher Text
curl -X POST https://server/send-text/tobse \
     --data-raw "Hallo Tobse! Hier ist deine Nachricht mit äöü."

# Mit Betreff (URL-encoded im Pfad)
curl -X POST https://server/send-text/tobse/Wichtige%20Info \
     --data-raw "Der Inhalt muss nicht encoded werden."

# An beide
curl -X POST https://server/send-text/mel,tobse/Einladung \
     --data-raw "Ihr seid beide eingeladen!"
```

---

### 3. `POST /send-html/{to}[/{subject}]` – HTML

Parameter `to` und `subject` per Pfad, HTML direkt als Request-Body.

```
POST /send-html/mel
POST /send-html/mel,tobse/Newsletter
```

```bash
# Einfaches HTML
curl -X POST https://server/send-html/mel \
     --data-raw "<h1>Hallo Mel!</h1><p>Das ist eine <strong>HTML</strong>-Mail.</p>"

# Mit Betreff
curl -X POST https://server/send-html/tobse/Einladung \
     --data-raw "<h2>Party!</h2><p>Komm vorbei 🎉</p>"

# An beide mit Betreff
curl -X POST https://server/send-html/mel,tobse/Newsletter \
     --data-raw "<p>Neuigkeiten für euch beide.</p>"
```

---

## Antwort

**Erfolg (200):**
```json
{
  "success": true,
  "sent_to": ["tobse"],
  "message": "Mail(s) erfolgreich gesendet."
}
```

**Fehler (400/500):**
```json
{
  "success": false,
  "error": "Fehlermeldung"
}
```

---

## Dateistruktur

```
mail-bot-api/
├── send.php          ← GET-Endpunkt (Query-Parameter)
├── send-text.php     ← POST-Endpunkt Plain Text (Pfad-Parameter + Raw Body)
├── send-html.php     ← POST-Endpunkt HTML       (Pfad-Parameter + Raw Body)
├── mail-helper.php   ← Gemeinsame SMTP-Logik (kein direkter HTTP-Zugriff)
├── mail.properties   ← Zugangsdaten            (kein direkter HTTP-Zugriff)
├── .htaccess         ← URL-Rewriting + Schutz
└── README.md
```

## Sicherheit

- `mail.properties` und `mail-helper.php` sind durch `.htaccess` geschützt.
- Endpunkt sollte nur über HTTPS erreichbar sein.
- Optional: IP-Whitelist oder statisches API-Token ergänzen.
