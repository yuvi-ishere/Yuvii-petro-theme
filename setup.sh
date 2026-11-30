#!/usr/bin/env bash
set -Eeuo pipefail

BASE_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
PANEL_DIR="${1:-/var/www/pterodactyl}"
BACKUP_DIR="$PANEL_DIR/.draco-backup"
UPLOAD_DIR="$PANEL_DIR/public/draco-uploads"

info() { printf '\033[1;36m[DRACO]\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33m[WARN]\033[0m %s\n' "$*"; }
ok()   { printf '\033[1;32m[OK]\033[0m %s\n' "$*"; }
die()  { printf '\033[1;31m[ERROR]\033[0m %s\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Must be run as root."
[[ -f "$PANEL_DIR/artisan" ]] || die "Pterodactyl panel not found at $PANEL_DIR"
[[ -f "$PANEL_DIR/routes/admin.php" ]] || die "routes/admin.php missing in $PANEL_DIR"
[[ -f "$PANEL_DIR/routes/api-client.php" ]] || die "routes/api-client.php missing in $PANEL_DIR"

if [[ -d "$PANEL_DIR/.blueprint" ]]; then
    warn "Blueprint directory detected in $PANEL_DIR. Remove any conflicting Blueprint themes/addons to avoid duplicate sidebar tabs."
fi

# 1. Create clean vanilla backup ONCE (preserved across future updates)
if [[ ! -d "$BACKUP_DIR" ]]; then
    info "Creating vanilla backup at $BACKUP_DIR..."
    mkdir -p "$BACKUP_DIR/routes" "$BACKUP_DIR/resources/views/layouts" "$BACKUP_DIR/resources/views/templates"
    cp -a "$PANEL_DIR/routes/admin.php" "$BACKUP_DIR/routes/admin.php"
    cp -a "$PANEL_DIR/routes/api-client.php" "$BACKUP_DIR/routes/api-client.php"
    cp -a "$PANEL_DIR/resources/views/layouts/admin.blade.php" "$BACKUP_DIR/resources/views/layouts/admin.blade.php"
    cp -a "$PANEL_DIR/resources/views/templates/wrapper.blade.php" "$BACKUP_DIR/resources/views/templates/wrapper.blade.php"
    ok "Vanilla backup saved."
else
    info "Existing vanilla backup found at $BACKUP_DIR (preserved)."
fi

# 2. Deploy source files (automatically picks up Phases 2–6 as added)
if [[ -d "$BASE_DIR/src/backend/Controllers/Admin" ]]; then
    info "Installing Admin controllers..."
    mkdir -p "$PANEL_DIR/app/Http/Controllers/Admin/Draco"
    cp -r "$BASE_DIR/src/backend/Controllers/Admin/"* "$PANEL_DIR/app/Http/Controllers/Admin/Draco/" 2>/dev/null || true
fi

if [[ -d "$BASE_DIR/src/backend/Controllers/Client" ]]; then
    info "Installing Client API controllers..."
    mkdir -p "$PANEL_DIR/app/Http/Controllers/Api/Client/Draco"
    cp -r "$BASE_DIR/src/backend/Controllers/Client/"* "$PANEL_DIR/app/Http/Controllers/Api/Client/Draco/" 2>/dev/null || true
fi

if [[ -d "$BASE_DIR/src/backend/Services" ]]; then
    info "Installing Draco backend services..."
    mkdir -p "$PANEL_DIR/app/Services/Draco"
    cp -r "$BASE_DIR/src/backend/Services/"* "$PANEL_DIR/app/Services/Draco/" 2>/dev/null || true
fi

if [[ -d "$BASE_DIR/src/backend/routes" ]]; then
    info "Installing Draco route files..."
    cp -r "$BASE_DIR/src/backend/routes/"* "$PANEL_DIR/routes/" 2>/dev/null || true
fi

if [[ -d "$BASE_DIR/src/views/admin" ]]; then
    info "Installing Admin views..."
    mkdir -p "$PANEL_DIR/resources/views/admin/draco"
    cp -r "$BASE_DIR/src/views/admin/"* "$PANEL_DIR/resources/views/admin/draco/" 2>/dev/null || true
fi

if [[ -d "$BASE_DIR/src/views/dashboard" ]]; then
    info "Installing Dashboard views..."
    mkdir -p "$PANEL_DIR/resources/views/templates/draco"
    cp -r "$BASE_DIR/src/views/dashboard/"* "$PANEL_DIR/resources/views/templates/draco/" 2>/dev/null || true
fi

if [[ -d "$BASE_DIR/src/frontend/public" ]]; then
    info "Installing public CSS/JS assets..."
    mkdir -p "$PANEL_DIR/public/draco"
    cp -r "$BASE_DIR/src/frontend/public/"* "$PANEL_DIR/public/draco/" 2>/dev/null || true
fi

# 3. Prepare local media upload storage with script-execution protection
info "Configuring media upload directory ($UPLOAD_DIR)..."
mkdir -p "$UPLOAD_DIR"
cat > "$UPLOAD_DIR/.htaccess" <<'HTACCESS'
Options -Indexes
<FilesMatch "\.(php|phtml|php3|php4|php5|phar|sh|cgi|pl)$">
    Require all denied
</FilesMatch>
HTACCESS
[[ -f "$UPLOAD_DIR/index.html" ]] || : > "$UPLOAD_DIR/index.html"

# 4. Apply native Pterodactyl hooks safely via PHP
info "Applying native Pterodactyl hooks..."
php "$BASE_DIR/scripts/patch.php" "$PANEL_DIR"

# 5. Permissions & targeted Laravel cache clears
info "Setting permissions and clearing panel caches..."
WEB_USER="www-data"
if ! id -u www-data >/dev/null 2>&1; then
    if id -u nginx >/dev/null 2>&1; then
        WEB_USER="nginx"
    elif id -u apache >/dev/null 2>&1; then
        WEB_USER="apache"
    fi
fi

chown -R "$WEB_USER:$WEB_USER" \
    "$PANEL_DIR/routes" \
    "$PANEL_DIR/resources/views" \
    "$PANEL_DIR/storage" \
    "$PANEL_DIR/bootstrap/cache" \
    "$UPLOAD_DIR" 2>/dev/null || true

chmod 775 "$UPLOAD_DIR"

for d in \
    "$PANEL_DIR/app/Http/Controllers/Admin/Draco" \
    "$PANEL_DIR/app/Http/Controllers/Api/Client/Draco" \
    "$PANEL_DIR/app/Services/Draco" \
    "$PANEL_DIR/public/draco"; do
    [[ -d "$d" ]] && chown -R "$WEB_USER:$WEB_USER" "$d" || true
done

cd "$PANEL_DIR"
php artisan view:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true
php artisan config:clear >/dev/null 2>&1 || true

# 6. Run post-install health verification
info "Running post-install verification..."
php "$BASE_DIR/verify.php" "$PANEL_DIR"
ok "Draco Suite setup completed successfully."
# END setup.sh
