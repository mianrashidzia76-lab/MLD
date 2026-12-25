#!/bin/sh
# Only initialize the isolated staging app. Never run against a non-staging database.
set -eu
cd /var/www/html
if [ "${APP_ENV:-}" != staging ]; then exit 0; fi
if [ "${DB_CONNECTION:-}" != sqlite ] || [ "${DB_DATABASE:-}" != /var/www/html/storage/app/private/staging.sqlite ] || [ "${PUBLIC_INTAKE_SAMPLE_ONLY:-}" != true ] || [ "${PUBLIC_INTAKE_SEND_MAIL:-}" != false ]; then
  echo "Refusing unsafe staging configuration" >&2; exit 1
fi
umask 077
mkdir -p storage/app/private storage/app/.online-intake-signatures
touch "$DB_DATABASE"
keyfile=storage/app/private/staging-app-key
if [ ! -s "$keyfile" ]; then php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$keyfile"; fi
# Server-generated key, never included in Git or output.
printf 'APP_KEY=%s\n' "$(cat "$keyfile")" > .env
chmod 600 "$DB_DATABASE" "$keyfile" .env
