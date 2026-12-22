<?php

return [
    // n8n-Webhook, an den alle Benachrichtigungen gehen. Leer = es wird nichts verschickt.
    'webhook_url' => env('KV_N8N_WEBHOOK_URL', ''),

    // Wird als Header "X-KV-Secret" mitgeschickt, damit n8n prüfen kann, dass der Aufruf von Mixpost kommt.
    'webhook_secret' => env('KV_N8N_WEBHOOK_SECRET', ''),

    // Wird im Webhook als "gruppe" mitgeschickt (z. B. Telegram-Chat-ID der Social-Media-Gruppe).
    'gruppe' => env('KV_TELEGRAM_GRUPPE', ''),

    // Wie viele Minuten vor dem Termin die Vorwarnung kommt. 0 = keine Vorwarnung.
    'vorwarnung_minuten' => (int) env('KV_VORWARNUNG_MINUTEN', 60),

    // Bis wie viele Minuten nach dem Termin die "Jetzt posten"-Nachricht noch nachgeholt wird
    // (z. B. wenn der Server kurz aus war). Ältere Termine werden ignoriert.
    'termin_nachholen_minuten' => (int) env('KV_TERMIN_NACHHOLEN_MINUTEN', 360),

    // So viele Stunden nach dem Termin wird nachgefragt, ob der Beitrag gepostet wurde (0 = aus).
    'nachfrage_stunden' => (int) env('KV_NACHFRAGE_STUNDEN', 24),

    // Token, mit dem n8n die Ideen-API aufruft (Header "Authorization: Bearer <token>"). Leer = API aus.
    'api_token' => env('KV_API_TOKEN', ''),

    // Tag, den neue Ideen aus dem Formular bekommen.
    'ideen_tag' => env('KV_IDEEN_TAG', 'Idee'),


    // Sharepic-Tool (linke-calendar, /insta)
    'kalender_url' => rtrim(env('KV_KALENDER_URL', 'https://kalender.dielinke-emsland.de'), '/'),

    // Bereiche, wie sie im Sharepic-Tool in der Adresse stehen: /insta/{bereich}/{zeitraum}
    'kalender_bereiche' => [
        'kv' => 'Ganzer Kreisverband',
        'ov-el-nord' => 'OV EL Nord',
        'ov-el-mitte' => 'OV EL Mitte',
        'ov-el-sued' => 'OV EL Süd',
        'lingen' => 'Lingen',
        'meppen' => 'Meppen',
        'papenburg' => 'Papenburg',
        'haren' => 'Haren',
    ],

    // Öffentlich freigegebener Nextcloud-Ordner für Projektdateien (Affinity, Photoshop, Video …).
    // Dateien laufen nie über den Mixpost-Server: Hochladen im Cloud-Tab, Herunterladen direkt aus der Cloud.
    'cloud_share_url' => env('KV_CLOUD_SHARE_URL', ''),
    'cloud_passwort' => env('KV_CLOUD_SHARE_PASSWORT', ''),

    // Ab dieser Belegung (Prozent) geht einmal pro Woche eine Warnung in die Standardgruppe.
    'cloud_warnung_prozent' => (int) env('KV_CLOUD_WARNUNG_PROZENT', 90),

    // Wer die Admin Console (Users, Status, Logs, Horizon) sieht. Leer = der zuerst angelegte Benutzer.
    'admin_emails' => env('KV_ADMIN_EMAILS', ''),
];
