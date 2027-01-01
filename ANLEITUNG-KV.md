# Mixpost für den KV Emsland

Mixpost Lite 3.0.1, umgebaut zu einem schlanken Planungs-Tool für Instagram/Facebook:
Beiträge werden nicht über verbundene Konten veröffentlicht, sondern per **„Share now“**
(Text kopieren + „Teilen in …“) vom Handy/PC aus.

## Aufbau des Ordners

| Ordner/Datei | Was |
|---|---|
| `mixpost-fork/` | Mixpost-Quellcode mit unseren Änderungen (Liste: `mixpost-fork/KV-AENDERUNGEN.md`) |
| `packages/kv-teilen/` | Zusatzpaket: Profile, Kommentare, n8n-Webhooks, Erinnerungen, Ideen-API |
| `Dockerfile` | baut die Oberfläche und setzt alles auf das offizielle Image `inovector/mixpost` |
| `n8n/` | Workflow-Vorlagen zum Importieren |

## Starten / nach Änderungen neu bauen

PowerShell in `H:\mixpost-app`:

    docker compose up -d --build
    docker compose exec mixpost php artisan migrate --force

`migrate` legt neue Tabellen an (Profile, Kommentare …) – nach jedem Neubau einmal ausführen schadet nicht.
Der erste Build dauert ein paar Minuten (Node lädt die Pakete für die Oberfläche).

## Was es gibt

- **Profiles** (links unter Configuration): Instagram-Profile mit der zuständigen Telegram-Gruppe und
  Vorwarnzeit in Stunden. Gruppe leer = Standardgruppe `KV_TELEGRAM_GRUPPE`, Vorwarnzeit leer = `KV_VORWARNUNG_MINUTEN`,
  0 = keine Vorwarnung. Die sechs KV-Profile sind schon angelegt.
- **Editor**: links Labels · Mitte Profile, Text + Bilder, Due date, Vorschau Instagram/Facebook · rechts Kommentare.
  - Erstes Profil = Hauptprofil (postet, seine Telegram-Gruppe bekommt die Nachrichten), weitere = Collab.
  - Bild anklicken → groß, rechts daneben Kommentare zu genau diesem Bild. Maus über dem Bild → Nummer und Dateiname.
  - Vorschau zählt Zeichen (2.200) und Hashtags (Instagram erlaubt seit Dez. 2025 nur noch 5).
  - Am Handy: Kommentare über das Sprechblasen-Symbol oben rechts (mit Anzahl), Schließen mit ×.
  - Unten: Papierkorb, *Gruppe informieren*, *Als gepostet markieren*, *Text kopieren*, *Jetzt teilen* (bei Collab erst ein Hinweis, welche Profile einzuladen sind).
- **Public link** (Editor, unter Project files bzw. Sharepic): „Create public link“ erzeugt eine zufällige Adresse
  `…/view/<32 Zeichen>` und kopiert sie. Ohne Login sichtbar: Titel, Status, Termin, Profile, Text, Bilder mit
  Dateinamen, Kommentare (auch die an Bildern). Gäste können nichts ändern und nicht kommentieren; Projektdateien
  und Telegram-Gruppen bleiben verborgen, Suchmaschinen werden ausgesperrt (noindex). „Turn off“ macht die Adresse
  sofort ungültig, ein neuer Link hat eine neue Adresse.
- **Format** (Editor, unter Profiles): *Feed*, *Story* oder *Reel* (Event/Recurring: nur Feed/Story).
  Ein einzelnes Video stellt Mixpost automatisch auf Reel, solange niemand das Format von Hand gewählt hat.
  Telegram-Texte, Vorschau (Story-/Reel-Rahmen mit verdeckten Bereichen), Liste, Kalender und öffentliche Ansicht
  zeigen das Format. API-Feld `format`.
- **Bild-Hinweise**: Beim Hochladen liest der Server Maße, JPEG-Qualität (geschätzt) und Farbprofil aus und speichert
  sie in `mixpost_media.data → kv`; Videos per `ffprobe` (fehlt es, liest der Browser die Maße). Der Editor zeigt je
  nach Format ein „!“ am Bild (zu klein, falsches Seitenverhältnis, anderes Format als Bild 1 im Karussell,
  JPEG < 85 %, Farbprofil nicht sRGB). Nur Hinweise, nichts wird blockiert. Ältere Medien einmal nachprüfen:
  `docker compose exec mixpost php artisan kv:medien-pruefen`.
- **Status** (links unter Posts):
  *Drafts* = Ideen ohne Due date · *Scheduled* = mit Due date, noch nicht gepostet · *Published* = als gepostet markiert.
  Mixpost setzt Draft/Scheduled automatisch nach dem Datum. „Mark as posted“ verschiebt nach Published und sperrt
  den Beitrag; „Not posted“ holt ihn zurück. Mixpost veröffentlicht nichts von selbst.
- **Erinnerungen** (jede Minute geprüft, nur *Scheduled*): Vorwarnung vorher – eigene Zeit des Beitrags
  (Serie/API), sonst die des Hauptprofils, sonst `KV_VORWARNUNG_MINUTEN`; der Editor zeigt beim Due date, welche gilt –,
  „Jetzt posten“ zum Termin und `KV_NACHFRAGE_STUNDEN` (24) danach die Nachfrage „Wurde der Beitrag gepostet?“,
  falls er bis dahin nicht als gepostet markiert ist. Termin verschoben → alles beginnt neu.
- **Titel** (intern): steht in Liste, Kalender, Kopfzeile und in den Telegram-Nachrichten.
- **New post** fragt zuerst: *Regular post* oder *Event post*. Beim Event post nur die Zetkin-ID
  (oder den Zetkin-/Kalender-Link) eintragen – der Editor zeigt das Sharepic-Tool
  (`/insta/<ID>`), „Share now“ öffnet es in einem neuen Tab.
- **Recurring posts** (Seitenleiste): z. B. „jeden 25. um 18 Uhr: Termine Lingen für den nächsten Monat“.
  Mixpost legt die Beiträge `vorlauf_tage` im Voraus an (stündlich geprüft und beim Speichern),
  mit Titel, Profilen, Labels, Due date und Link `/insta/<bereich>/<2027-01 oder 2027-W03>`.
  Eigene Vorwarnung pro Serie möglich. Pausieren/Löschen entfernt nur künftige Beiträge,
  die noch niemand angefasst hat (nicht bearbeitet, nicht kommentiert, nicht gepostet).
- **Project files** (Editor, reguläre Beiträge): Arbeitsdateien (Affinity, Photoshop, Video …) liegen in einem
  öffentlich freigegebenen Ordner der Parteicloud (`KV_CLOUD_SHARE_URL`), je Beitrag ein Unterordner
  `2027/2027-01-12 Titel (fab9a6)/`. „Upload files“ öffnet den Ordner in der Cloud zum Hochladen,
  „Download“ lädt direkt aus der Cloud – über den Mixpost-Server läuft keine Datei.
  Titel/Termin geändert → Mixpost benennt den Ordner beim nächsten Öffnen um. 📎 in der Liste = Anzahl Dateien.
- **Media Library → Cloud**: alle Dateien nach Größe/Alter sortieren, auswählen, löschen; leere Ordner löschen.
  Nichts wird automatisch gelöscht. Ab `KV_CLOUD_WARNUNG_PROZENT` (90) Belegung geht montags 9 Uhr eine
  Nachricht in die Standardgruppe.
- **Kalender** zeigt jetzt auch Entwürfe (= alle unsere Beiträge mit Due date).
- **Media Library**: Uploads; „Stock“ = Links zu Unsplash, Pexels, Lissi.
- **Admin-Konsole** (Benutzermenü oben rechts, nur für den Admin = zuerst angelegter Benutzer „kvemsland“,
  oder die Adressen in `KV_ADMIN_EMAILS`): *Nutzer\*innen*, *Pop-ups*, *Status*, *Logs*. Horizon (Übersicht über die
  Hintergrundaufgaben) steht nicht mehr im Menü, läuft aber weiter und ist für den Admin unter `/<HORIZON_PATH>` erreichbar.
  - *Nutzer\*innen*: Spalte „Zuletzt da“ (Tabelle `kv_nutzer`, höchstens alle 5 Minuten aktualisiert).
  - *Pop-ups* (Tabellen `kv_hinweise`, `kv_hinweis_gesehen`): jedes aktive Pop-up sieht jede Person einmal beim nächsten
    Öffnen; nach langer Pause nur die 3 neuesten (`Nutzer::HOECHSTENS`), die älteren gelten dann als gesehen. Neue Konten
    bekommen nur Pop-ups, die nach ihrem Anlegen entstanden sind. Ein Update bringt sein Pop-up als Migration mit
    (Feld `schluessel`, damit es nur einmal entsteht; Beispiel `2027_01_01_000001_kv_sprache_und_hinweise.php`).
  - *Users*: Liste; „Add user“ mit Vorname, Nachname, E-Mail; „New password“; „Delete“ (Beiträge bleiben).
    Das Passwort wird zufällig erzeugt und **nur einmal** angezeigt („Copy login details“), gespeichert wird nur
    der Hash. Persönlich oder privat weitergeben, nicht in eine Gruppe. Ändern unter *My Settings*.

- **Sprache**: Standard Deutsch, pro Person umstellbar unter *Meine Einstellungen → Sprache* (`kv_nutzer.sprache`).
  Die Texte im Code bleiben Englisch wie bei Mixpost; die deutsche Fassung steht in `mixpost-fork/resources/js/Kv/de.js`.
  Das Vite-Plugin `mixpost-fork/kv-sprache.js` setzt beim Bauen in allen Vue-Vorlagen `$t('…')` für jeden Text ein,
  der in `de.js` steht – neue Texte also einfach dort ergänzen. Im Skript: `t('Text')` aus `@/Kv/sprache`.
  Datumsangaben (date-fns) werden auf Deutsch über `Kv/datum.js` formatiert, auf dem Server über `Util::dateTimeFormat`.
- **Posts-Liste**: sortiert in drei Blöcken mit dicker Linie dazwischen – Geplant (nächster Termin oben, Überfälliges
  ganz oben), Entwürfe (zuletzt geändert oben; zählt Speichern, Kommentare, Projektdateien), Veröffentlicht (neuestes oben).
- **Löschen im Editor**: Papierkorb unten links, Sicherheitsabfrage, danach zurück zur Post-Liste
  (`DELETE /kv/posts/{post}`).

„Jetzt teilen“ braucht **https** oder **localhost** und einen Browser mit Teilen-Dialog
(Chrome/Edge unter Windows, Handy). Über `http://<IP>` gibt es eine Meldung, der Text wird trotzdem kopiert.

## Webhook an n8n

Alle Ereignisse gehen als `POST` (JSON) an `KV_N8N_WEBHOOK_URL`, Header `X-KV-Secret`:

    {
      "ereignis": "update | vorwarnung | termin | nachfrage | erledigt | kommentar | cloud_voll",
      "gruppe":   "<Telegram-Gruppe des Hauptprofils, sonst KV_TELEGRAM_GRUPPE>",
      "text":     "fertiger Nachrichtentext inkl. Link in den Editor",
      "link":     "http://…/posts/<id>",
      "von":      "Name (update/erledigt/kommentar)",
      "beitrag":  { "uuid", "text", "kurz", "termin", "termin_iso", "tags", "bilder", "profile", "link" },
      "zeit":     "…"
    }

n8n schickt nur `text` an `gruppe`. Vorlage: `n8n/1-mixpost-an-telegram.json`.
Nach Änderungen an `.env`: `docker compose up -d`.
Adresse des Sharepic-Tools: `KV_KALENDER_URL` (Standard: https://kalender.dielinke-emsland.de).

## API für n8n

Alle Aufrufe mit Header `Authorization: Bearer <KV_API_TOKEN>`.

| Aufruf | Zweck |
|---|---|
| `POST /api/kv/ideen` | Beitrag anlegen. Gibt es die `extern_id` schon, wird dieser Beitrag aktualisiert. |
| `GET /api/kv/beitraege/{id}` | Beitrag lesen – `{id}` = Mixpost-ID oder `extern_id` |
| `PATCH /api/kv/beitraege/{id}` | Beitrag ändern – nur die mitgeschickten Felder |

Felder: `art` (`normal` / `termin`), `event` (Zetkin-ID oder -Link), `text` (Pflicht nur bei regulären
Beiträgen beim Anlegen), `titel`, `termin` (Due date, `""` = entfernen), `profile` (Handles, erstes =
Hauptprofil), `tags`, `vorwarnung_minuten`, `notiz` + `name` (als Kommentar), `extern_id`.

Beispiel offene Fraktionssitzung – Event post 2 Tage vor der Sitzung, Vorwarnung 4 Stunden vorher:

    POST /api/kv/ideen
    {
      "art": "termin",
      "event": "32763",
      "titel": "Offene Fraktionssitzung Lingen",
      "termin": "2027-02-06 18:00",
      "profile": ["die.linke.lingen"],
      "tags": ["Fraktion"],
      "vorwarnung_minuten": 240,
      "extern_id": "fraktionssitzung-lingen-2027-02"
    }

Sitzung verschoben:

    PATCH /api/kv/beitraege/fraktionssitzung-lingen-2027-02
    { "termin": "2027-02-13 18:00", "notiz": "Sitzung um eine Woche verschoben" }

Die Antwort enthält u. a. `uuid`, `link` (Editor), `kalender_url` und `neu` (true = neu angelegt).

Lokal testen:

    $t = (Select-String '^KV_API_TOKEN=' .env).Line.Split('=',2)[1]
    Invoke-RestMethod -Method Post -Uri http://localhost:9000/api/kv/ideen `
      -Headers @{ Authorization = "Bearer $t" } -ContentType 'application/json; charset=utf-8' `
      -Body '{"art":"termin","event":"32763","titel":"Test Fraktionssitzung","termin":"2027-02-06 18:00","profile":["die.linke.lingen"],"extern_id":"test-fraktion-1"}'

## Sicherung (Server)

`backup/mixpost-sichern.sh` sichert jede Nacht die Datenbank (14 Tage) und die hochgeladenen Medien (7 Tage)
nach `/opt/mixpost-backups`. Projektdateien liegen in der Parteicloud und sind nicht dabei.
Die Sicherung liegt auf demselben Server – ab und zu eine Datenbank-Sicherung herunterladen
(`scp netcup:/opt/mixpost-backups/db/<datei> .`).

Einrichten (einmal, als root auf dem Server):

    cat > /etc/systemd/system/mixpost-backup.service <<'EOT'
    [Unit]
    Description=Mixpost Sicherung
    After=docker.service
    [Service]
    Type=oneshot
    ExecStart=/bin/bash /opt/mixpost/backup/mixpost-sichern.sh
    EOT
    cat > /etc/systemd/system/mixpost-backup.timer <<'EOT'
    [Unit]
    Description=Mixpost Sicherung jede Nacht
    [Timer]
    OnCalendar=*-*-* 03:17
    Persistent=true
    [Install]
    WantedBy=timers.target
    EOT
    systemctl daemon-reload && systemctl enable --now mixpost-backup.timer
    systemctl start mixpost-backup.service && journalctl -u mixpost-backup -n 20   # sofort testen

Zurückspielen (überschreibt die Datenbank!):

    cd /opt/mixpost
    zcat /opt/mixpost-backups/db/<datei>.sql.gz | docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"'
    docker compose exec -T mixpost tar xzf - -C /var/www/html/storage < /opt/mixpost-backups/medien/<datei>.tar.gz

## Mixpost-Update später

Der Fork gehört zu Mixpost **3.0.1**; das Basis-Image ist im `Dockerfile` fest auf `inovector/mixpost:v3.0.1` gesetzt.
Der Build bricht ab, wenn das Basis-Image eine andere Version hat.
Update = neue Mixpost-Version holen, die Dateien aus `mixpost-fork/KV-AENDERUNGEN.md` übertragen, testen.

## Später auf den Server

- `APP_URL` in `.env` auf die Adresse setzen, unter der Mixpost erreichbar ist (alle Telegram-Links bauen darauf auf).
- Ordner ohne `inspect` kopieren, `docker compose up -d --build`, einmal `migrate`.
- Für „Share now“ HTTPS einrichten (Subdomain).

## Lizenz

AGPL-3.0 (Mixpost und Erweiterung). Wer das Tool über das Netz nutzt, muss an den geänderten Quellcode kommen können.

## Fehlersuche

    docker compose logs -f mixpost
    docker compose exec mixpost sh -c "tail -n 50 storage/logs/*.log"
    docker compose exec mixpost php artisan kv:benachrichtigungen
    docker compose exec mixpost php artisan kv:serien
    docker compose exec mixpost php artisan kv:cloud-pruefen --immer   # Cloud-Warnung testen
    docker compose exec mixpost php artisan kv:medien-pruefen          # Bild-Hinweise für alte Medien
    docker compose exec mixpost php artisan route:list --path=kv
