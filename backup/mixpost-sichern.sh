#!/usr/bin/env bash
# Nächtliche Sicherung von Mixpost (KV Emsland): Datenbank + hochgeladene Medien.
# Läuft auf dem Server, z. B. per systemd-Timer (siehe ANLEITUNG-KV.md → „Sicherung“).
#
#   Datenbank  →  $ZIEL/db/mixpost-db-JJJJ-MM-TT_HHMM.sql.gz       (14 Tage aufbewahrt)
#   Medien     →  $ZIEL/medien/mixpost-medien-JJJJ-MM-TT_HHMM.tar.gz (7 Tage aufbewahrt)
#
# Projektdateien (Affinity, Photoshop …) liegen in der Parteicloud und werden hier nicht gesichert.
set -euo pipefail

PROJEKT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ZIEL="${MIXPOST_BACKUP_ZIEL:-/opt/mixpost-backups}"
TAGE_DB="${MIXPOST_BACKUP_TAGE_DB:-14}"
TAGE_MEDIEN="${MIXPOST_BACKUP_TAGE_MEDIEN:-7}"
STEMPEL="$(date +%F_%H%M)"

cd "$PROJEKT"
umask 077
mkdir -p "$ZIEL/db" "$ZIEL/medien"
trap 'rm -f "$ZIEL"/db/*.tmp "$ZIEL"/medien/*.tmp' EXIT

echo "[$(date '+%F %T')] Sicherung startet"

# 1. Datenbank – als root, weil mysqldump für eine konsistente Momentaufnahme (--single-transaction)
#    unter MySQL 8 das Recht RELOAD/FLUSH_TABLES braucht. Das Passwort steht nur im mysql-Container.
db="$ZIEL/db/mixpost-db-$STEMPEL.sql.gz"
docker compose exec -T mysql sh -c \
  'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump --single-transaction --quick --no-tablespaces -uroot "$MYSQL_DATABASE"' \
  | gzip -9 > "$db.tmp"
gzip -t "$db.tmp"
# Ein leerer oder abgebrochener Dump endet nicht mit "Dump completed"
zcat "$db.tmp" | tail -n 1 | grep -q "Dump completed" || { echo "Datenbank-Dump unvollständig"; rm -f "$db.tmp"; exit 1; }
mv "$db.tmp" "$db"
echo "  Datenbank: $db ($(du -h "$db" | cut -f1))"

# 2. Hochgeladene Medien (Media Library)
med="$ZIEL/medien/mixpost-medien-$STEMPEL.tar.gz"
docker compose exec -T mixpost tar czf - -C /var/www/html/storage app > "$med.tmp"
gzip -t "$med.tmp"
mv "$med.tmp" "$med"
echo "  Medien:    $med ($(du -h "$med" | cut -f1))"

# 3. Alte Sicherungen aufräumen
find "$ZIEL/db" -name 'mixpost-db-*.sql.gz' -mtime +"$TAGE_DB" -delete
find "$ZIEL/medien" -name 'mixpost-medien-*.tar.gz' -mtime +"$TAGE_MEDIEN" -delete

echo "[$(date '+%F %T')] fertig – belegt: $(du -sh "$ZIEL" | cut -f1), frei: $(df -h "$ZIEL" | awk 'NR==2{print $4}')"
