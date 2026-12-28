# Mixpost für den KV Emsland

**Kurzanleitung für die Nutzung:** [docs/Anleitung.md](docs/Anleitung.md) · **API und Webhook für n8n:** [docs/API-und-Webhook.md](docs/API-und-Webhook.md)

Social-Media-Planung für Die Linke Emsland – auf Basis von [Mixpost Lite](https://github.com/inovector/mixpost) 3.0.1,
umgebaut zu einem schlanken Tool für Instagram/Facebook ohne verbundene Konten:

- Beiträge mit Titel, Profilen (+ Collab), Kommentaren (auch zu einzelnen Bildern), Vorschau und **„Share now“**
  (Text kopieren + „Teilen in …“)
- **Event posts** und **Recurring posts** mit dem Sharepic-Tool (kalender.dielinke-emsland.de)
- Telegram-Benachrichtigungen über **n8n** (Updates, Vorwarnung, Termin) – Gruppe pro Profil
- **Projektdateien** (Affinity, Photoshop, Video) in einem Ordner der Parteicloud, ohne Umweg über den Server

## Aufbau

| Pfad | Inhalt |
|---|---|
| `mixpost-fork/` | Mixpost-Quellcode mit unseren Änderungen (`mixpost-fork/KV-AENDERUNGEN.md`) |
| `packages/kv-teilen/` | Zusatzpaket: Profile, Kommentare, Serien, Cloud, Webhooks, Ideen-API |
| `Dockerfile` | baut die Oberfläche und setzt alles auf `inovector/mixpost` |
| `n8n/` | Workflow-Vorlagen |
| `.github/workflows/docker.yml` | baut das Image `ghcr.io/linke-emsland/mixpost` |

## Starten

    cp .env.example .env      # ausfüllen
    docker compose up -d       # zieht ghcr.io/linke-emsland/mixpost:latest (oder: --build für lokalen Bau)
    docker compose exec mixpost php artisan migrate --force

Ausführliche Anleitung: [ANLEITUNG-KV.md](ANLEITUNG-KV.md)

## Lizenz

AGPL-3.0 – wie Mixpost. Siehe [LICENSE](LICENSE).
