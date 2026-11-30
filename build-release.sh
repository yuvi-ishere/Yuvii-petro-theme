#!/usr/bin/env bash
set -Eeuo pipefail

VERSION="${1:-1.0.0}"
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
DIST_DIR="$ROOT_DIR/dist"
STAGE_DIR="$DIST_DIR/Draco-Suite-v${VERSION}"
ZIP_PATH="$DIST_DIR/Draco-Suite-v${VERSION}.zip"

die()  { printf '\033[1;31m[ERROR]\033[0m %s\n' "$*" >&2; exit 1; }
info() { printf '\033[1;36m[BUILD]\033[0m %s\n' "$*"; }
ok()   { printf '\033[1;32m[OK]\033[0m %s\n' "$*"; }

command -v php >/dev/null 2>&1 || die "PHP CLI is required to lint release files."
command -v zip >/dev/null 2>&1 || die "zip utility is required (apt install -y zip)."

info "Linting all PHP files..."
while IFS= read -r -d '' file; do
    php -l "$file" >/dev/null || die "PHP syntax error in $file"
done < <(find "$ROOT_DIR" -path "$ROOT_DIR/dist" -prune -o -name '*.php' -print0)
ok "All PHP files passed syntax check."

rm -rf "$STAGE_DIR" "$ZIP_PATH"
mkdir -p "$STAGE_DIR"

for item in install.sh setup.sh verify.php README.md LICENSE.txt scripts src; do
    [[ -e "$ROOT_DIR/$item" ]] || die "Missing required release file/folder: $item"
    cp -r "$ROOT_DIR/$item" "$STAGE_DIR/"
done

chmod +x "$STAGE_DIR/install.sh" "$STAGE_DIR/setup.sh" "$STAGE_DIR/scripts/remove-theme.sh"

info "Creating release archive: $ZIP_PATH"
(cd "$DIST_DIR" && zip -rq "Draco-Suite-v${VERSION}.zip" "Draco-Suite-v${VERSION}")
rm -rf "$STAGE_DIR"

ok "Release package ready: $ZIP_PATH"
# END build-release.sh
