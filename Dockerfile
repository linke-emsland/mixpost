# Mixpost Lite, umgebaut für den KV Emsland
#  1. Stufe: Oberfläche aus dem Fork (mixpost-fork/) bauen
#  2. Stufe: offizielles Image, Mixpost-Paket durch den Fork ersetzen, KV-Erweiterung (packages/kv-teilen) dazu
#
# Der Fork basiert auf inovector/mixpost 3.0.1. Das Basis-Image muss genau diese Version enthalten,
# sonst bricht der Build unten mit einer Meldung ab.

# Fest auf die Version des Forks – nicht :latest, sonst bricht ein neues Mixpost-Release den Build
ARG MIXPOST_IMAGE=inovector/mixpost:v3.0.1

FROM node:22-slim AS oberflaeche
WORKDIR /src
COPY mixpost-fork/package.json mixpost-fork/package-lock.json ./
RUN npm ci --no-audit --no-fund --loglevel=error
COPY mixpost-fork/ ./
RUN npm run build && rm -rf node_modules

FROM ${MIXPOST_IMAGE}

ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /var/www/html

# Passt die Mixpost-Version im Basis-Image zum Fork?
RUN php -r '$l=json_decode(file_get_contents("composer.lock"),true); foreach($l["packages"] as $p){ if($p["name"]==="inovector/mixpost"){ if($p["version"]!=="3.0.1"){ fwrite(STDERR,"\n*** Basis-Image enthält Mixpost ".$p["version"].", der Fork ist für 3.0.1. MIXPOST_IMAGE auf ein passendes Image setzen. ***\n\n"); exit(1);} exit(0);} } exit(1);'

# Mixpost-Paket durch den Fork ersetzen
COPY --from=oberflaeche /src /tmp/mixpost-fork
RUN rm -rf vendor/inovector/mixpost \
 && mv /tmp/mixpost-fork vendor/inovector/mixpost

# KV-Erweiterung
COPY packages/kv-teilen /var/www/html/packages/kv-teilen

RUN composer config repositories.kv-teilen '{"type":"path","url":"packages/kv-teilen","options":{"symlink":false}}' \
 && composer require kv-emsland/mixpost-teilen:@dev --no-interaction --no-progress --update-no-dev --no-scripts \
 && composer dump-autoload --optimize --no-dev --no-scripts \
 && (php artisan package:discover --ansi || rm -f bootstrap/cache/packages.php bootstrap/cache/services.php) \
 && (php artisan mixpost:publish-assets --force=true || (rm -rf public/vendor/mixpost && cp -r vendor/inovector/mixpost/resources/dist/vendor/mixpost public/vendor/mixpost && cp vendor/inovector/mixpost/resources/img/favicon.ico public/vendor/mixpost/)) \
 && chown -R www-data:www-data packages vendor bootstrap/cache public/vendor composer.json composer.lock
