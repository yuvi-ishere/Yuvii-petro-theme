# Draco Suite — Standalone Pterodactyl Theme & Addon Pack

A zero-lag, glassmorphism Pterodactyl theme and inbuilt Minecraft addon suite that installs in seconds — **no Blueprint, no Node.js, and no Yarn/Webpack rebuilds required**.

## Included Features
- **4-Tab Admin Control Center** (`/admin/draco` under Basic Administration → Application API)
- **Drag-and-Drop 4-Slot Media Uploader** (Panel Background, Login Background, Brand Logo, Favicon) stored locally in `/public/draco-uploads/` with auto-cleanup
- **5 One-Click Presets, Google Fonts & Live Mini-Preview** (Blur, Darkness Overlay, Opacity, Corner Radius, Hover Glow, Admin Dark Sync)
- **3 Auth/Login Layouts** (Centered Glass, Split-Screen + Welcome Message, Minimalist Floating Box) covering Login, Forgot/Reset Password & 2FA
- **Modern Client UI** — Collapsible sidebar, Topbar Quick Search, Welcome Hero + 4 Shortcut Cards, Grid/List server cards, 4-style dismissible Announcement Banner, full `#modal-portal` dark fix, and toggleable smooth animations
- **Inbuilt Server Tools (No Blueprint Required)**:
  - **Overview** (live specs, power buttons & quick tools)
  - **Plugins Downloader** (Modrinth, Hangar, Spiget — 0 API keys)
  - **Mods Downloader** (Modrinth — Forge, Fabric, NeoForge, Quilt)
  - **Modpacks Installer** (Modrinth `.mrpack` with overrides & batched progress)
  - **Visual `server.properties` Editor** (with live Minecraft MOTD color preview)
  - **Minecraft Version Switcher** (Paper, Purpur, Vanilla, Fabric, Velocity, Folia)
  - **Egg Switcher** (with Docker/Java image picker & optional clean wipe)
  - **Live Statistics** (real-time CPU, RAM, Network RX/TX & Disk graphs)

## Requirements
- Pterodactyl Panel `v1.11.x`
- PHP `8.0` – `8.4` with `php-zip` extension enabled
- Root SSH access to your panel server

## Quick Installation (3 Seconds)
Upload and unzip `Draco-Suite-v1.0.0.zip` on your panel VPS, then run:

```bash
cd Draco-Suite-v1.0.0
sudo bash install.sh install
