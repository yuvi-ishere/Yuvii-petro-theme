cat <<'EOF' > /opt/Yuvii-petro-theme/src/backend/Services/DracoConfig.php
<?php

namespace Pterodactyl\Services\Draco;

use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class DracoConfig
{
    public const SETTINGS_KEY = 'draco::suite_config';

    public const FONTS = [
        'Plus Jakarta Sans' => 'Plus+Jakarta+Sans:wght@400;500;600;700;800',
        'Inter'             => 'Inter:wght@400;600;700;800',
        'Outfit'            => 'Outfit:wght@400;500;600;700;800',
        'Poppins'           => 'Poppins:wght@400;500;600;700;800',
    ];

    public const MEDIA_SLOTS = ['panel_bg', 'login_bg', 'logo_url', 'favicon_url'];

    public static function defaults(): array
    {
        return [
            'panel_name'             => 'Draco Panel',
            'panel_bg'               => '',
            'login_bg'               => '',
            'logo_url'               => '',
            'favicon_url'            => '',
            'footer_text'            => '© 2026 Draco Panel. All rights reserved.',
            'footer_about'           => '',
            'footer_privacy'         => '',
            'footer_terms'           => '',
            'nav_discord'            => '',
            'nav_store'              => '',
            'nav_status'             => '',
            'nav_support'            => '',

            'font_family'            => 'Plus Jakarta Sans',
            'accent_primary'         => '#10b981',
            'accent_secondary'       => '#06b6d4',
            'bg_color'               => '#060d0c',
            'sidebar_color'          => '#0a1514',
            'card_color'             => '#10211f',
            'console_color'          => '#040a09',
            'text_color'             => '#f3f4f6',
            'muted_color'            => '#94a3b8',
            'bg_blur'                => 14,
            'bg_dim'                 => 50,
            'card_opacity'           => 80,
            'border_radius'          => 14,
            'hover_glow'             => 1,
            'animations_enabled'     => 1,

            'login_layout'           => 2,
            'login_welcome_title'    => 'Welcome Back',
            'login_welcome_text'     => 'Manage your game servers with speed, glass aesthetics, and instant tools.',
            'dashboard_view'         => 'grid',
            'welcome_banner'         => 1,
            'shortcuts'              => [
                ['enabled' => 1, 'title' => 'Discord Support', 'subtitle' => 'Join our community', 'url' => '', 'icon' => 'discord'],
                ['enabled' => 1, 'title' => 'Billing Portal',  'subtitle' => 'Manage invoices',    'url' => '', 'icon' => 'billing'],
                ['enabled' => 1, 'title' => 'Knowledgebase',   'subtitle' => 'Guides & tutorials', 'url' => '', 'icon' => 'docs'],
                ['enabled' => 1, 'title' => 'Server Status',   'subtitle' => 'Live node uptime',   'url' => '', 'icon' => 'status'],
            ],
            'announcement_enabled'   => 1,
            'announcement_style'     => 'info',
            'announcement_text'      => 'Welcome to Draco Suite — Fast, modern game server management.',
            'announcement_link_text' => '',
            'announcement_link_url'  => '',

            'enable_overview'        => 1,
            'enable_plugins'         => 1,
            'enable_mods'            => 1,
            'enable_modpacks'        => 1,
            'enable_properties'      => 1,
            'enable_versions'        => 1,
            'enable_egg_switcher'    => 1,
            'enable_statistics'      => 1,
            'sync_admin'             => 1,
            'custom_css'             => '',
        ];
    }

    public static function get(): array
    {
        $defaults = self::defaults();
        try {
            $raw = app(SettingsRepositoryInterface::class)->get(self::SETTINGS_KEY);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $merged = array_merge($defaults, $decoded);
                    $validShortcuts = isset($merged['shortcuts'])
                        && is_array($merged['shortcuts'])
                        && count($merged['shortcuts']) === 4;
                    if (!$validShortcuts) {
                        $merged['shortcuts'] = $defaults['shortcuts'];
                    }
                    return $merged;
                }
            }
        } catch (\Throwable $e) {
            // Fall back safely to defaults
        }
        return $defaults;
    }

    public static function save(array $config): void
    {
        app(SettingsRepositoryInterface::class)->set(
            self::SETTINGS_KEY,
            (string) json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    public static function hexToRgb(string $hex): string
    {
        $h = ltrim(trim($hex), '#');
        if (strlen($h) !== 6) {
            return '16, 33, 31';
        }
        if (!ctype_xdigit($h)) {
            return '16, 33, 31';
        }
        return hexdec(substr($h, 0, 2)) . ', ' . hexdec(substr($h, 2, 2)) . ', ' . hexdec(substr($h, 4, 2));
    }

    public static function cleanHex(?string $value, string $fallback): string
    {
        $v = trim((string) $value);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $fallback;
    }

    public static function cleanUrl(?string $value): string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return '';
        }
        if (str_starts_with($v, '/draco-uploads/')) {
            return '/draco-uploads/' . basename($v);
        }
        if (preg_match('#^https?://#i', $v)) {
            return mb_substr($v, 0, 500);
        }
        return '';
    }

    public static function googleFontUrl(string $fontFamily): string
    {
        $uiQuery = self::FONTS[$fontFamily] ?? self::FONTS['Plus Jakarta Sans'];
        return 'https://fonts.googleapis.com/css2?family=' . $uiQuery . '&family=JetBrains+Mono:wght@400;500;600&display=swap';
    }

    public static function deleteLocalUpload(?string $path): void
    {
        $p = trim((string) $path);
        if (!str_starts_with($p, '/draco-uploads/')) {
            return;
        }
        $name = basename($p);
        if (in_array($name, ['', '.', '..', '.htaccess', 'index.html'], true)) {
            return;
        }
        $full = public_path('draco-uploads' . DIRECTORY_SEPARATOR . $name);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
EOF
bash /opt/Yuvii-petro-theme/install.sh install
