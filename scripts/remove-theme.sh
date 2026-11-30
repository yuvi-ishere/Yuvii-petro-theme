#!/usr/bin/env bash
set -Eeuo pipefail

PANEL_DIR="${1:-/var/www/pterodactyl}"
PURGE_FLAG="${2:-}"
BACKUP_DIR="$PANEL_DIR/.draco-backup"
UPLOAD_DIR="$PANEL_DIR/public/draco-uploads"

info() { printf '\033[1;36m[DRACO REMOVE]\033[0m %s\n' "$*"; }
ok()   { printf '\033[1;32m[OK]\033[0m %s\n' "$*"; }
die()  { printf '\033[1;31m[ERROR]\033[0m %s\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Must be run as root."
[[ -d "$PANEL_DIR" ]] || die "Panel directory not found: $PANEL_DIR"

if [[ -d "$BACKUP_DIR" ]]; then
    info "Restoring original vanilla Pterodactyl files..."
    [[ -f "$BACKUP_DIR/routes/admin.php" ]] && cp -a "$BACKUP_DIR/routes/admin.php" "$PANEL_DIR/routes/admin.php"
    [[ -f "$BACKUP_DIR/routes/api-client.php" ]] && cp -a "$BACKUP_DIR/routes/api-client.php" "$PANEL_DIR/routes/api-client.php"
    [[ -f "$BACKUP_DIR/resources/views/layouts/admin.blade.php" ]] && cp -a "$BACKUP_DIR/resources/views/layouts/admin.blade.php" "$PANEL_DIR/resources/views/layouts/admin.blade.php"
    [[ -f "$BACKUP_DIR/resources/views/templates/wrapper.blade.php" ]] && cp -a "$BACKUP_DIR/resources/views/templates/wrapper.blade.php" "$PANEL_DIR/resources/views/templates/wrapper.blade.php"
    rm -rf "$BACKUP_DIR"
else
    info "No backup directory found; skipping file restore."
fi

info "Removing Draco Suite code files..."
rm -rf \
    "$PANEL_DIR/app/Http/Controllers/Admin/Draco" \
    "$PANEL_DIR/app/Http/Controllers/Api/Client/Draco" \
    "$PANEL_DIR/app/Services/Draco" \
    "$PANEL_DIR/resources/views/admin/draco" \
    "$PANEL_DIR/resources/views/templates/draco" \
    "$PANEL_DIR/public/draco" \
    "$PANEL_DIR/routes/draco-admin.php" \
    "$PANEL_DIR/routes/draco-client.php"

if [[ "$PURGE_FLAG" == "--purge" ]]; then
    info "Purging uploaded media directory ($UPLOAD_DIR)..."
    rm -rf "$UPLOAD_DIR"
elif [[ -d "$UPLOAD_DIR" ]]; then
    info "Kept uploaded media at $UPLOAD_DIR (run with --purge to delete uploads)."
fi

cd "$PANEL_DIR"
php artisan view:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true
php artisan config:clear >/dev/null 2>&1 || true

ok "Vanilla Pterodactyl panel restored cleanly."
# END remove-theme.sh
