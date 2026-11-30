<?php

namespace Pterodactyl\Http\Controllers\Admin\Draco;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Draco\DracoConfig;

class ThemeController extends Controller
{
    private AlertsMessageBag $alert;

    public function __construct(AlertsMessageBag $alert)
    {
        $this->alert = $alert;
    }

    public function index(): View
    {
        return view('admin.draco.index', [
            'cfg'   => DracoConfig::get(),
            'fonts' => array_keys(DracoConfig::FONTS),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $current  = DracoConfig::get();
        $defaults = DracoConfig::defaults();

        if ($request->input('draco_action') === 'reset') {
            foreach (DracoConfig::MEDIA_SLOTS as $slot) {
                DracoConfig::deleteLocalUpload($current[$slot] ?? '');
            }
            DracoConfig::save($defaults);$this->alert->success('Draco Suite reset to default settings and uploaded media cleared.')->flash();
            return redirect()->route('admin.draco.index');
        }

        // Clean media URLs and auto-delete replaced local uploads
        $media = [];
        foreach (DracoConfig::MEDIA_SLOTS as $slot) {
            $newVal = DracoConfig::cleanUrl($request->input($slot));$oldVal = (string) ($current[$slot] ?? '');
            if ($oldVal !== '' && $oldVal !==$newVal) {
                DracoConfig::deleteLocalUpload($oldVal);
            }
            $media[$slot] =$newVal;
        }

        $font = (string) $request->input('font_family',$defaults['font_family']);
        if (!array_key_exists($font, DracoConfig::FONTS)) {
            $font =$defaults['font_family'];
        }

        $layout = (int)$request->input('login_layout', 2);
        if (!in_array($layout, [1, 2, 3], true)) {$layout = 2;
        }

        $annStyle = (string)$request->input('announcement_style', 'info');
        if (!in_array($annStyle, ['info', 'maintenance', 'warning', 'promo'], true)) {$annStyle = 'info';
        }

        $dashView =$request->input('dashboard_view') === 'list' ? 'list' : 'grid';

        $shortcuts = [];$allowedIcons = ['discord', 'billing', 'docs', 'status', 'globe', 'server'];
        foreach ($defaults['shortcuts'] as$i => $def) {$icon = (string) $request->input("shortcut_icon_{$i}", $def['icon']);$shortcuts[] = [
                'enabled'  => $request->has("shortcut_enabled_{$i}") ? 1 : 0,
                'title'    => mb_substr(trim((string) $request->input("shortcut_title_{$i}", $def['title'])), 0, 40) ?:$def['title'],
                'subtitle' => mb_substr(trim((string) $request->input("shortcut_subtitle_{$i}", $def['subtitle'])), 0, 70),
                'url'      => DracoConfig::cleanUrl($request->input("shortcut_url_{$i}", '')),
                'icon'     => in_array($icon,$allowedIcons, true) ? $icon :$def['icon'],
            ];
        }

        $config = array_merge($media, [
            'panel_name'            => mb_substr(trim((string) $request->input('panel_name', 'Draco Panel')), 0, 48) ?: 'Draco Panel',
            'footer_text'           => mb_substr(trim((string) $request->input('footer_text', $defaults['footer_text'])), 0, 140),
            'footer_about'          => DracoConfig::cleanUrl($request->input('footer_about')),
            'footer_privacy'        => DracoConfig::cleanUrl($request->input('footer_privacy')),
            'footer_terms'          => DracoConfig::cleanUrl($request->input('footer_terms')),
            'nav_discord'           => DracoConfig::cleanUrl($request->input('nav_discord')),
            'nav_store'             => DracoConfig::cleanUrl($request->input('nav_store')),
            'nav_status'            => DracoConfig::cleanUrl($request->input('nav_status')),
            'nav_support'           => DracoConfig::cleanUrl($request->input('nav_support')),

            'font_family'           => $font,
            'accent_primary'        => DracoConfig::cleanHex($request->input('accent_primary'),$defaults['accent_primary']),
            'accent_secondary'      => DracoConfig::cleanHex($request->input('accent_secondary'),$defaults['accent_secondary']),
            'bg_color'              => DracoConfig::cleanHex($request->input('bg_color'),$defaults['bg_color']),
            'sidebar_color'         => DracoConfig::cleanHex($request->input('sidebar_color'),$defaults['sidebar_color']),
            'card_color'            => DracoConfig::cleanHex($request->input('card_color'),$defaults['card_color']),
            'console_color'         => DracoConfig::cleanHex($request->input('console_color'),$defaults['console_color']),
            'text_color'            => DracoConfig::cleanHex($request->input('text_color'),$defaults['text_color']),
            'muted_color'           => DracoConfig::cleanHex($request->input('muted_color'),$defaults['muted_color']),
            'bg_blur'               => max(0, min(24, (int) $request->input('bg_blur', 14))),
            'bg_dim'                => max(0, min(90, (int)$request->input('bg_dim', 50))),
            'card_opacity'          => max(20, min(100, (int) $request->input('card_opacity', 80))),
            'border_radius'         => max(6, min(24, (int)$request->input('border_radius', 14))),
            'hover_glow'            => $request->has('hover_glow') ? 1 : 0,
            'animations_enabled'    =>$request->has('animations_enabled') ? 1 : 0,

            'login_layout'          => $layout,
            'login_welcome_title'   => mb_substr(trim((string) $request->input('login_welcome_title', $defaults['login_welcome_title'])), 0, 70),
            'login_welcome_text'    => mb_substr(trim((string)$request->input('login_welcome_text', $defaults['login_welcome_text'])), 0, 220),
            'dashboard_view'        =>$dashView,
            'welcome_banner'        => $request->has('welcome_banner') ? 1 : 0,
            'shortcuts'             =>$shortcuts,
            'announcement_enabled'  => $request->has('announcement_enabled') ? 1 : 0,
            'announcement_style'    =>$annStyle,
            'announcement_text'     => mb_substr(trim((string) $request->input('announcement_text', '')), 0, 260),
            'announcement_link_text'=> mb_substr(trim((string) $request->input('announcement_link_text', '')), 0, 40),
            'announcement_link_url' => DracoConfig::cleanUrl($request->input('announcement_link_url')),

            'enable_overview'       => $request->has('enable_overview') ? 1 : 0,
            'enable_plugins'        =>$request->has('enable_plugins') ? 1 : 0,
            'enable_mods'           => $request->has('enable_mods') ? 1 : 0,
            'enable_modpacks'       =>$request->has('enable_modpacks') ? 1 : 0,
            'enable_properties'     => $request->has('enable_properties') ? 1 : 0,
            'enable_versions'       =>$request->has('enable_versions') ? 1 : 0,
            'enable_egg_switcher'   => $request->has('enable_egg_switcher') ? 1 : 0,
            'enable_statistics'     =>$request->has('enable_statistics') ? 1 : 0,
            'sync_admin'            => $request->has('sync_admin') ? 1 : 0,
            'custom_css'            => mb_substr((string)$request->input('custom_css', ''), 0, 20000),
        ]);

        DracoConfig::save($config);$this->alert->success('Draco Suite theme settings saved successfully!')->flash();

        return redirect()->route('admin.draco.index');
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $slot = (string)$request->input('slot', '');
        if (!in_array($slot, DracoConfig::MEDIA_SLOTS, true)) {
            return response()->json(['error' => 'Invalid media slot.'], 422);
        }

        $file =$request->file('file');
        if (!$file || !$file->isValid()) {
            return response()->json(['error' => 'Upload failed or file is missing.'], 422);
        }

        // Strict size limit: 6 MB for wallpapers, 2 MB for logo/favicon
        $maxBytes = in_array($slot, ['logo_url', 'favicon_url'], true) ? (2 * 1024 * 1024) : (6 * 1024 * 1024);
        if ($file->getSize() >$maxBytes) {
            $mb = (int) ($maxBytes / 1048576);
            return response()->json(['error' => "File too large. Maximum allowed size for this slot is {$mb} MB."], 422);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $allowedExt =$slot === 'favicon_url'
            ? ['jpg', 'jpeg', 'png', 'webp', 'ico']
            : ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext,$allowedExt, true)) {
            return response()->json(['error' => 'Allowed formats: ' . implode(', ', $allowedExt)], 422);
        }

        // Real MIME verification via file bytes
        $tmpPath = $file->getRealPath();$finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime =$tmpPath ? (string) $finfo->file($tmpPath) : '';

        $allowedMime = [
            'image/jpeg',
            'image/png',
            'image/webp',
        ];
        if ($slot === 'favicon_url') {
            $allowedMime[] = 'image/x-icon';$allowedMime[] = 'image/vnd.microsoft.icon';
        }
        if (!in_array($mime,$allowedMime, true)) {
            return response()->json(['error' => 'Invalid image content detected (' . $mime . ').'], 422);
        }

        if ($ext !== 'ico' && @getimagesize($tmpPath) === false) {
            return response()->json(['error' => 'Corrupted or unreadable image file.'], 422);
        }

        $dir = public_path('draco-uploads');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            return response()->json(['error' => 'Cannot create /public/draco-uploads directory. Check permissions.'], 500);
        }

        $safeExt = $ext === 'jpeg' ? 'jpg' :$ext;
        $filename = $slot . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;

        try {
            $file->move($dir,$filename);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Could not save uploaded file: ' . $e->getMessage()], 500);
        }

        $publicUrl = '/draco-uploads/' .$filename;

        // Auto-delete previous local upload and persist immediately
        $config = DracoConfig::get();
        DracoConfig::deleteLocalUpload($config[$slot] ?? '');$config[$slot] =$publicUrl;
        DracoConfig::save($config);

        return response()->json([
            'url'     => $publicUrl,
            'message' => 'Uploaded and saved successfully.',
        ]);
    }

    public function clearMedia(Request $request): JsonResponse
    {
        $slot = (string)$request->input('slot', '');
        if (!in_array($slot, DracoConfig::MEDIA_SLOTS, true)) {
            return response()->json(['error' => 'Invalid media slot.'], 422);
        }

        $config = DracoConfig::get();
        DracoConfig::deleteLocalUpload($config[$slot] ?? '');
        $config[$slot] = '';
        DracoConfig::save($config);

        return response()->json([
            'message' => 'Media cleared.',
        ]);
    }
}
// END ThemeController.php
