# Draco Suite — Standalone Pterodactyl Theme & Addon Pack

A fast, glassmorphism Pterodactyl theme and inbuilt Minecraft addon suite that installs in seconds — **no Blueprint, no Node.js, and no Yarn/Webpack rebuilds required**.

---

## Included Features

### Theme, Media & Live Customization
- **4-Tab Admin Control Center** — Located natively under **Basic Administration → Edit Theme** (`/admin/draco`), right below Application API.
- **Drag-and-Drop 4-Slot Media Uploader** — Upload **Panel Background**, **Login Background**, **Brand Logo**, and **Browser Favicon** straight from desktop or mobile into `/public/draco-uploads/` with automatic cleanup of replaced files.
- **Live Mini-Preview & Styling Controls** — 5 one-click presets (*Draco Emerald, Midnight Cyan, Crimson Dark, Royal Violet, Warm Obsidian*), custom hex color pickers, Google Font selector (*Plus Jakarta Sans, Inter, Outfit, Poppins* + *JetBrains Mono*), Background Blur, Darkness Overlay, Card Opacity, Corner Radius, Hover Glow, and toggleable Admin Dark Theme.
- **3 Auth & Login Layouts** — Centered Glass Card, Split-Screen (custom wallpaper + welcome message), and Minimalist Floating Box covering Login, Forgot Password, Reset Password, and 2FA.
- **Modern Client Experience** — Collapsible left sidebar, Topbar Quick Search, `"Welcome back"` hero banner, 4 customizable shortcut cards, Grid/List server cards, 4-style dismissible Announcement Banner, complete dark modal fix (`#modal-portal` & Headless UI), and toggleable GPU-only animations.

### Inbuilt Server Tools (Zero Blueprint Required)
- **Overview** — Live status pill, copyable IP, power controls, resource bars, and quick tool shortcuts.
- **Plugins Downloader** — Browse, filter, install, and delete `.jar` files from **Modrinth**, **Hangar (PaperMC)**, and **Spiget (SpigotMC)** with zero API keys.
- **Mods Downloader** — 1-click Modrinth mod installs for **Fabric, Forge, NeoForge, and Quilt**.
- **Modpacks Installer** — Full Modrinth `.mrpack` installer with automatic server overrides and batched progress tracking.
- **Visual `server.properties` Editor** — Toggles, dropdowns, live Minecraft MOTD color preview, full-key search, and 1-click Save & Restart.
- **Minecraft Version Switcher** — Switch builds for **Paper, Purpur, Vanilla, Fabric, Velocity, and Folia** straight to your server JAR.
- **Egg Switcher** — Switch server eggs and Docker/Java images with optional clean wipe and automatic reinstall.
- **Live Statistics** — Real-time CPU, RAM, Network RX/TX throughput, and Disk area graphs with session peak and uptime tracking.

---

## Requirements

- **Pterodactyl Panel:** `v1.11.x` (or compatible `v1.x` panel)
- **PHP:** `8.0` – `8.4` with `php-zip` enabled (required for `.mrpack` modpacks)
- **Access:** Root SSH access (`root` or `sudo`)

---

## Step 1: Remove Any Old Theme First

Always start from a clean vanilla Pterodactyl panel so old hooks or CSS do not conflict. Run the option that matches your current setup:

### A. Removing a Blueprint Theme or Conflicting Blueprint Addons
```bash
cd /var/www/pterodactyl
blueprint -remove <theme_identifier>
```
*(Optional: remove overlapping Blueprint addons like `addonbrowser` or `eggswitch` to avoid duplicate sidebar items.)*

### B. Removing an Older Draco / Standalone Build
```bash
sudo bash /opt/vercel-draco/install.sh remove
```
*(Or if you previously installed an older copy of this suite: `sudo bash /opt/yuvi-petro-theme/install.sh remove`.)*

### C. Resetting a Heavily Modified Theme Back to Vanilla Pterodactyl
> **Warning:** Only run this if your panel has broken custom edits and you do not have an uninstaller for your old theme. Your `.env`, database, and game servers are **not** deleted.

```bash
cd /var/www/pterodactyl
php artisan down
curl -L [https://github.com/pterodactyl/panel/releases/latest/download/panel.tar.gz](https://github.com/pterodactyl/panel/releases/latest/download/panel.tar.gz) | tar -xzv
chmod -R 755 storage/* bootstrap/cache
composer install --no-dev --optimize-autoloader
php artisan view:clear && php artisan config:clear && php artisan route:clear
chown -R www-data:www-data /var/www/pterodactyl/*
php artisan up
```

---

## Step 2: Install Draco Suite (Step-by-Step)

### 1. Upload & Extract the Package
Upload `Draco-Suite-v1.0.0.zip` to `/opt` on your panel VPS, then unzip it:

```bash
cd /opt
unzip -o Draco-Suite-v1.0.0.zip
cd Draco-Suite-v1.0.0
```

### 2. Run the Standalone Installer
```bash
sudo bash install.sh install
```

*(If your panel is installed in a custom directory instead of `/var/www/pterodactyl`, pass the path as the second argument:)*
```bash
sudo bash install.sh install /path/to/your/panel
```

### 3. Verify Installation
The installer automatically backs up your vanilla files to `.draco-backup`, patches native hooks, sets permissions on `/public/draco-uploads`, clears Laravel caches, and runs `verify.php`.

Look for this final confirmation line:
```text
[PASSED] PHP 8.x, hooks, upload storage, and Laravel routing are all healthy.
```

### 4. Customize Your Panel
1. Hard refresh your browser (`Ctrl + Shift + R` or open an Incognito window).
2. Log into `/admin` and go to **Basic Administration → Edit Theme**.
3. Upload your **Brand Logo**, **Favicon**, and **Wallpapers**, pick a color preset & font, configure your shortcut cards and announcement bar, and click **Save All Settings**.

---

## Management Commands

Run any command from inside your `Draco-Suite-v1.0.0` directory (or launch the interactive menu with `sudo bash install.sh`):

| Command | Action |
| :--- | :--- |
| `sudo bash install.sh` | Open the interactive CLI installer menu |
| `sudo bash install.sh install` | Install or update Draco Suite |
| `sudo bash install.sh verify` | Run PHP syntax, Blade hook, upload storage, and route health checks |
| `sudo bash install.sh remove` | Restore vanilla Pterodactyl files (keeps `/public/draco-uploads`) |
| `sudo bash install.sh purge` | Restore vanilla Pterodactyl files **and** delete `/public/draco-uploads` |

---

## Updating Pterodactyl Core Later

1. Temporarily restore vanilla files:
   ```bash
   sudo bash /opt/Draco-Suite-v1.0.0/install.sh remove
   ```
2. Follow Pterodactyl's official panel update guide.
3. Re-apply Draco Suite (your saved settings and uploads remain intact):
   ```bash
   sudo bash /opt/Draco-Suite-v1.0.0/install.sh install
   ```

---

## Troubleshooting FAQ

- **"We're having some trouble connecting to your server, please wait..."**
  This alert comes from the Wings daemon WebSocket, not the theme. Run `systemctl status wings` on your node, verify your SSL certificates, and check that Cloudflare Proxy (orange cloud) is not blocking your node WebSocket port.
- **Image upload fails in Edit Theme**
  Verify `/var/www/pterodactyl/public/draco-uploads` is owned by your web server user (`www-data` or `nginx`) and ensure Nginx has `client_max_body_size 20M;` (or higher).
- **Modpacks Installer says `php-zip` is missing**
  Install the PHP zip extension for your PHP version and reload PHP-FPM:
  ```bash
  sudo apt install -y php8.3-zip && sudo systemctl restart php8.3-fpm
  ```
- **Still seeing the old panel look after installing**
  Clear your browser cache (`Ctrl + Shift + R`) or purge Cloudflare cache if your panel domain is proxied.
