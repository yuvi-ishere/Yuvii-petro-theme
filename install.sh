#!/usr/bin/env bash
set -Eeuo pipefail

BASE_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
PANEL_DIR="${2:-/var/www/pterodactyl}"

die() { printf '\033[1;31mERROR:\033[0m %s\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Run this script as root (sudo bash install.sh)."

banner() {
    clear 2>/dev/null || true
    printf '\033[1;35m=============================================\033[0m\n'
    printf '\033[1;37m     DRACO SUITE — STANDALONE INSTALLER      \033[0m\n'
    printf '\033[1;35m=============================================\033[0m\n'
    printf 'Panel Path: %s\n\n' "$PANEL_DIR"
}

mode="${1:-menu}"

case "$mode" in
    install|update)
        bash "$BASE_DIR/setup.sh" "$PANEL_DIR"
        ;;
    remove|uninstall)
        bash "$BASE_DIR/scripts/remove-theme.sh" "$PANEL_DIR"
        ;;
    purge)
        bash "$BASE_DIR/scripts/remove-theme.sh" "$PANEL_DIR" --purge
        ;;
    verify)
        php "$BASE_DIR/verify.php" "$PANEL_DIR"
        ;;
    menu)
        while true; do
            banner
            printf '  1) Install / Update Draco Suite\n'
            printf '  2) Remove Theme & Restore Vanilla Panel (Keep Uploads)\n'
            printf '  3) Full Purge (Restore Vanilla Panel + Delete Uploads)\n'
            printf '  4) Verify Panel Health & Routes\n'
            printf '  5) Exit\n\n'
            read -r -p 'Choose [1-5]: ' choice || exit 0
            case "$choice" in
                1) bash "$BASE_DIR/setup.sh" "$PANEL_DIR"; read -r -p "Press Enter to continue..." _ ;;
                2) bash "$BASE_DIR/scripts/remove-theme.sh" "$PANEL_DIR"; read -r -p "Press Enter to continue..." _ ;;
                3) bash "$BASE_DIR/scripts/remove-theme.sh" "$PANEL_DIR" --purge; read -r -p "Press Enter to continue..." _ ;;
                4) php "$BASE_DIR/verify.php" "$PANEL_DIR"; read -r -p "Press Enter to continue..." _ ;;
                5) exit 0 ;;
                *) printf 'Invalid option.\n'; sleep 1 ;;
            esac
        done
        ;;
    *)
        printf 'Usage: bash install.sh [install|update|remove|purge|verify] [/var/www/pterodactyl]\n'
        exit 1
        ;;
esac
# END install.sh
