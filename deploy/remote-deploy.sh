#!/usr/bin/env bash
#
# Activates a release on the Hostinger server. Run by .github/workflows/deploy.yml over SSH.
#
# Layout under $APP_BASE (outside the web root):
#   releases/<id>/      one folder per deploy (code, vendor, built assets)
#   shared/.env         production settings (kept between deploys)
#   shared/storage/     uploads, logs, cache — incl. private CNIC images (kept between deploys)
#   current -> releases/<id>
# The sub-domain document root ($PUBLIC_PATH) is a link to current/public.
#
# Required env: APP_BASE, PUBLIC_PATH, RELEASE_ID.
# Optional: KEEP_RELEASES (5), PHP_BIN (auto-detected), SEED_DEMO ("true" loads demo data once).

set -euo pipefail

: "${APP_BASE:?APP_BASE is required}"
: "${PUBLIC_PATH:?PUBLIC_PATH is required}"
: "${RELEASE_ID:?RELEASE_ID is required}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"

UPLOAD="${APP_BASE}/.deploy-upload"
RELEASE="${APP_BASE}/releases/${RELEASE_ID}"
SHARED="${APP_BASE}/shared"

log() { printf '\n==> %s\n' "$*"; }
fail() { printf '\n::error::%s\n' "$*" >&2; exit 1; }

# ------------------------------------------------------------------ PHP binary
# Hostinger can run a different PHP on the command line than the website uses.
# Prefer an explicit PHP_BIN (GitHub repository variable), then known 8.4/8.3 binaries.
find_php() {
    local candidate
    for candidate in "${PHP_BIN:-}" /opt/alt/php84/usr/bin/php /usr/bin/php8.4 /opt/alt/php83/usr/bin/php /usr/bin/php8.3 php; do
        [ -n "${candidate}" ] || continue
        if command -v "${candidate}" >/dev/null 2>&1 \
            && "${candidate}" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' >/dev/null 2>&1; then
            echo "${candidate}"
            return 0
        fi
    done
    return 1
}

PHP="$(find_php)" || fail "PHP 8.3+ was not found on the server. Set the GitHub repository variable PHP_BIN to the full path of PHP 8.4 (run 'ls /opt/alt/' or 'which php' over SSH)."
log "Using $(${PHP} -r 'echo PHP_BINARY, " (PHP ", PHP_VERSION, ")";')"

# ------------------------------------------------------------------ shared files
log "Preparing shared folders"
mkdir -p "${APP_BASE}/releases" \
    "${SHARED}/storage/app/public" \
    "${SHARED}/storage/app/private" \
    "${SHARED}/storage/framework/cache/data" \
    "${SHARED}/storage/framework/sessions" \
    "${SHARED}/storage/framework/views" \
    "${SHARED}/storage/logs"

if [ -f "${UPLOAD}/production.env" ]; then
    log "Updating shared/.env from the PROD_ENV secret"
    mv -f "${UPLOAD}/production.env" "${SHARED}/.env"
fi

[ -f "${SHARED}/.env" ] || fail "No production settings found. Add the PROD_ENV secret in GitHub (see deploy/production.env.example), or create ${SHARED}/.env on the server, then re-run the workflow."
chmod 600 "${SHARED}/.env"
grep -q '^APP_KEY=base64:' "${SHARED}/.env" || fail "APP_KEY is missing in the production .env. Generate one with 'ddev artisan key:generate --show' and add it."

# ------------------------------------------------------------------ unpack release
log "Unpacking release ${RELEASE_ID}"
rm -rf "${RELEASE}"
mkdir -p "${RELEASE}"
tar -xzf "${UPLOAD}/release.tar.gz" -C "${RELEASE}"
rm -f "${UPLOAD}/release.tar.gz"

ln -sfn "${SHARED}/.env" "${RELEASE}/.env"
rm -rf "${RELEASE}/storage"
ln -sfn "${SHARED}/storage" "${RELEASE}/storage"
# Public uploads (photos, logos, product images). CNIC images stay in storage/app/private.
ln -sfn "${SHARED}/storage/app/public" "${RELEASE}/public/storage"

cd "${RELEASE}"

# ------------------------------------------------------------------ database + caches
log "Running database migrations"
"${PHP}" artisan migrate --force --no-interaction

log "Seeding roles, permissions and units (safe to repeat)"
"${PHP}" artisan db:seed --class='Database\Seeders\RolesAndPermissionsSeeder' --force --no-interaction
"${PHP}" artisan db:seed --class='Database\Seeders\UnitSeeder' --force --no-interaction

if [ "${SEED_DEMO:-}" = "true" ]; then
    log "Loading demo data (only the first time; GitHub variable SEED_DEMO=true)"
    "${PHP}" artisan dukan:demo-data --force --no-interaction
fi

log "Caching config, routes, views and events"
"${PHP}" artisan optimize --no-interaction

# ------------------------------------------------------------------ go live
log "Switching to the new release"
ln -sfn "${RELEASE}" "${APP_BASE}/current.tmp"
mv -Tf "${APP_BASE}/current.tmp" "${APP_BASE}/current"

if [ -e "${PUBLIC_PATH}" ] && [ ! -L "${PUBLIC_PATH}" ]; then
    BACKUP="${PUBLIC_PATH}_backup_$(date -u +%Y%m%d%H%M%S)"
    log "Moving the existing ${PUBLIC_PATH} folder to ${BACKUP}"
    mv "${PUBLIC_PATH}" "${BACKUP}"
fi
ln -sfn "${APP_BASE}/current/public" "${PUBLIC_PATH}"

"${PHP}" artisan queue:restart --no-interaction >/dev/null 2>&1 || true

# ------------------------------------------------------------------ cleanup
log "Removing old releases (keeping ${KEEP_RELEASES})"
# Release folder names start with a UTC timestamp, so a reverse name sort is newest-first.
find "${APP_BASE}/releases" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -r | tail -n +"$((KEEP_RELEASES + 1))" | while read -r old; do
    [ -n "${old}" ] && [ "${old}" != "${RELEASE_ID}" ] && rm -rf "${APP_BASE}/releases/${old:?}"
done

rm -f "${UPLOAD}/remote-deploy.sh"

log "Deployed ${RELEASE_ID} → $(readlink "${APP_BASE}/current")"
