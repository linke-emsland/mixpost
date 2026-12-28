# Mixpost – API und Webhook für n8n

Für alle, die in **n8n** neue Verbindungen zu Mixpost bauen. Es gibt zwei Richtungen:

| Richtung | Wozu | Absicherung |
|---|---|---|
| **Webhook** Mixpost → n8n | Mixpost meldet Ereignisse (Vorwarnung, Kommentar, gepostet …) | Header `X-KV-Secret` |
| **API** n8n → Mixpost | n8n legt Beiträge an, liest und ändert sie | Header `Authorization: Bearer …` |

**Adresse:** `https://62-83-167-54.sslip.io` (später `https://social.dielinke-emsland.de`)

Secret und Token stehen in der `.env` auf dem Server und **nicht** in diesem Dokument:

```bash
grep -E "^(KV_N8N_WEBHOOK_URL|KV_N8N_WEBHOOK_SECRET|KV_API_TOKEN)=" /opt/mixpost/.env
```

> [!warning] Token und Secret nie in Gruppen, Mails oder ins Repo. In n8n am besten als *Credential* (Header Auth) speichern, nicht als Klartext in einem Knoten.

---

## 1. Webhook: Mixpost → n8n

Mixpost schickt bei jedem Ereignis einen **POST** an `KV_N8N_WEBHOOK_URL` (derzeit **ein** Webhook, der Workflow „Mixpost an Telegram“). Neue Workflows hängen sich am einfachsten **in diesen Workflow** (Switch auf `ereignis`), statt eine zweite URL einzurichten.

**Header:** `X-KV-Secret: <KV_N8N_WEBHOOK_SECRET>` – im Workflow immer zuerst prüfen.
**Antwort:** n8n muss innerhalb von 10 Sekunden mit 2xx antworten (Webhook-Knoten „Respond: Immediately“), sonst gilt die Nachricht als nicht zugestellt.

### Inhalt

```json
{
  "ereignis": "vorwarnung",
  "gruppe": "-5383094137",
  "text": "⏰ In 1 Stunde soll der Beitrag „Böllerverbot“ online gehen (Di, 29.12.2026, 08:00 Uhr).\n\n👉 https://…",
  "link": "https://…/posts/4850956f-…",
  "zeit": "2026-12-28T20:47:00+00:00",
  "beitrag": {
    "uuid": "4850956f-8d3b-40be-81c6-539bd6406db0",
    "titel": "Böllerverbot",
    "art": "normal",
    "format": "feed",
    "kalender_url": null,
    "text": "Es braucht ein Böllerverbot …",
    "kurz": "Böllerverbot",
    "termin": "Di, 29.12.2026, 08:00 Uhr",
    "termin_iso": "2026-12-29T07:00:00+00:00",
    "tags": ["In Arbeit"],
    "bilder": ["https://…/storage/…/bild-1.jpg"],
    "profile": ["@dielinkeemsland", "@die.linke.lingen"],
    "link": "https://…/posts/4850956f-…"
  }
}
```

| Feld | Bedeutung |
|---|---|
| `ereignis` | siehe Tabelle unten |
| `gruppe` | Telegram-Chat-ID der Gruppe des **Hauptprofils**, sonst die Standardgruppe `KV_TELEGRAM_GRUPPE` |
| `text` | fertiger Nachrichtentext (Deutsch, mit Emojis) – kann direkt nach Telegram |
| `link` | Link in den Mixpost-Editor (nur mit Login nutzbar) |
| `beitrag` | alle Daten des Beitrags; fehlt bei `cloud_voll` |
| `von` | Name der Person (nur bei `update`, `kommentar`, `erledigt`) |
| `speicher` | Belegung der Cloud (nur bei `cloud_voll`) |

### Ereignisse

| `ereignis` | Wann |
|---|---|
| `vorwarnung` | X Stunden vor dem Due date (Zeit je Profil/Beitrag). Der Text nennt das Format („soll die Story …“) |
| `termin` | zum Due date („Jetzt posten“ / „Jetzt Story posten“ / „Jetzt Reel posten“) |
| `nachfrage` | 24 h nach dem Due date, wenn noch nicht als gepostet markiert |
| `erledigt` | jemand hat „Mark as posted“ geklickt |
| `update` | jemand hat „Update group“ geschickt |
| `kommentar` | Kommentar mit Haken „Also send to the group“ |
| `cloud_voll` | montags 9 Uhr, wenn die Cloud über 90 % belegt ist |

Benachrichtigungen gibt es nur für Beiträge mit Due date (*Scheduled*). Termin verschoben → die Reihe beginnt neu.

---

## 2. API: n8n → Mixpost

Jeder Aufruf braucht den Header

```
Authorization: Bearer <KV_API_TOKEN>
```

Antworten sind JSON. Höchstens **60 Aufrufe pro Minute**.

| Methode | Pfad | Wozu |
|---|---|---|
| `POST` | `/api/kv/ideen` | Beitrag **anlegen** – gibt es die `extern_id` schon, wird er **aktualisiert** |
| `GET` | `/api/kv/beitraege/{id}` | Beitrag **lesen** |
| `PATCH` | `/api/kv/beitraege/{id}` | Beitrag **ändern** – nur die mitgeschickten Felder |

`{id}` ist die Mixpost-`uuid` **oder** eure eigene `extern_id`.

### Felder

| Feld | Typ | Bedeutung |
|---|---|---|
| `art` | `"normal"` / `"termin"` | normal = eigener Text und Bilder · termin = **Event post** (Sharepics aus dem Kalender-Tool). Standard: `normal` |
| `event` | Text | Zetkin-ID oder -Link, bei `art: "termin"` |
| `format` | `"feed"` / `"story"` / `"reel"` | Instagram-Format, Standard `feed`. `reel` nur bei `art: "normal"` (ein Video); per API gesetzt gilt es als von Hand gewählt |
| `text` | Text | Beitragstext; **Pflicht** beim Anlegen eines normalen Beitrags. Zeilenumbrüche bleiben erhalten |
| `titel` | Text | interner Titel (max. 160 Zeichen) |
| `termin` | Text | Due date, z. B. `"2027-02-06 18:00"` (deutsche Zeit). Mit Termin → *Scheduled*, `""` entfernt ihn → *Draft* |
| `profile` | Liste | `["die.linke.lingen", "dielinkeemsland"]` – erstes = Hauptprofil (bestimmt die Telegram-Gruppe). Unbekannte Handles werden ignoriert |
| `tags` | Liste | Labels, werden bei Bedarf angelegt. Beim Anlegen ohne Angabe: `Idee`. Beim Ändern **ersetzt** die Liste alle Labels |
| `vorwarnung_minuten` | Zahl | eigene Vorwarnzeit (0 = keine, max. 20160 = 14 Tage); `null` = Zeit des Profils |
| `notiz` | Text | wird als **Kommentar** angehängt |
| `name` | Text | Absender des Kommentars (Standard: `n8n`) |
| `extern_id` | Text | eure eigene Kennung, nur `A–Z a–z 0–9 . _ : -`. Verhindert Doppelte |

### Antwort

```json
{ "ok": true, "neu": true, "extern_id": "fraktion-lingen-2027-02",
  "uuid": "…", "titel": "…", "art": "termin", "format": "feed", "kalender_url": "https://kalender…/insta/32630",
  "text": "…", "termin": "…", "termin_iso": "…", "tags": [], "bilder": [], "profile": ["@die.linke.lingen"],
  "link": "https://…/posts/…" }
```

`201` = neu angelegt, `200` = gelesen/geändert. Fehler: `{ "ok": false, "fehler": "…" }` mit

| Code | Grund |
|---|---|
| `401` | Token falsch |
| `404` | Beitrag nicht gefunden |
| `409` | `extern_id` gehört schon zu einem anderen Beitrag |
| `422` | Feld ungültig, z. B. `termin` nicht lesbar, keine Zetkin-ID erkannt oder `reel` bei einem Event post |
| `429` | mehr als 60 Aufrufe pro Minute |
| `503` | API ist aus (kein `KV_API_TOKEN` gesetzt) |

### n8n: HTTP-Request-Knoten

- **Method:** POST (bzw. GET/PATCH) · **URL:** `https://62-83-167-54.sslip.io/api/kv/ideen`
- **Authentication:** *Generic Credential Type → Header Auth* mit Name `Authorization`, Wert `Bearer <KV_API_TOKEN>`
- **Send Body:** JSON, z. B. `{{ JSON.stringify({ titel: $json.titel, text: $json.text }) }}`

---

## 3. Beispiele

**Idee aus einem Formular** – landet als *Draft* mit Label „Idee“:

```json
POST /api/kv/ideen
{ "titel": "Mietenwahnsinn Lingen", "text": "Idee: Umfrage zu Mieten …",
  "name": "Anna", "notiz": "Bildidee: Wohnblock am Bahnhof" }
```

**Event post für eine offene Fraktionssitzung** – 2 Tage vorher, Vorwarnung 4 h:

```json
POST /api/kv/ideen
{ "extern_id": "fraktion-lingen-2027-02", "art": "termin", "event": "32630",
  "titel": "Offene Fraktionssitzung Februar", "termin": "2027-02-04 18:00",
  "profile": ["die.linke.lingen"], "tags": ["Fraktion"], "vorwarnung_minuten": 240 }
```

Läuft der Workflow ein zweites Mal mit derselben `extern_id`, wird der Beitrag aktualisiert statt doppelt angelegt.

**Termin verschieben** – nur das eine Feld schicken:

```json
PATCH /api/kv/beitraege/fraktion-lingen-2027-02
{ "termin": "2027-02-05 18:00" }
```

**Beitrag lesen** – `GET /api/kv/beitraege/fraktion-lingen-2027-02` liefert dieselben Daten wie die Antwort oben. Ob ein Beitrag schon gepostet ist, verrät die API derzeit **nicht** – dafür auf das Webhook-Ereignis `erledigt` reagieren.

---

## 4. Was (noch) nicht geht

- **Bilder** hochladen oder anhängen
- Beiträge **löschen**, **als gepostet markieren** oder eine **Liste** aller Beiträge abrufen
- Profile, Recurring posts oder Benutzer per API anlegen

Wird etwas davon gebraucht, lässt es sich ergänzen.

---

*Stand: 29.12.2026 · Code: `packages/kv-teilen` (Routes `routes/web.php`, API `IdeenApiController.php`, Webhook `Support/N8n.php`)*
