cat << 'EOF' > /root/Yuvii-petro-theme/src/admin/controller.php
<?php

namespace Pterodactyl\Http\Controllers\Admin\Extensions\draco;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\View;
use Pterodactyl\BlueprintFramework\Libraries\ExtensionLibrary\Admin\BlueprintAdminLibrary as BlueprintExtensionLibrary;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Http\Requests\Admin\AdminFormRequest;

class dracoExtensionController extends Controller
{
    public function __construct(
        private ViewFactory $view,
        private BlueprintExtensionLibrary $blueprint,
    ) {}

    private function defaults(): array
    {
        return [
            'brand_name'         => 'DRACO',
            'footer_text'        => 'Powered by DRACO Panel',
            'link_discord'       => '',
            'link_store'         => '',
            'link_status'        => '',
            'bg_panel'           => '',
            'bg_login'           => '',
            'logo_url'           => '',
            'favicon_url'        => '',
            'accent_color'       => '#22c55e',
            'bg_color'           => '#07090d',
            'surface_color'      => '#10141d',
            'bg_blur'            => '8',
            'card_opacity'       => '84',
            'border_radius'      => '12',
            'enable_admin_theme' => '1',
            'enable_glow'        => '1',
        ];
    }

    private function getSettings(): array
    {
        $cfg = [];
        foreach ($this->defaults() as $key => $default) {
            try {
                $val = $this->blueprint->dbGet('draco', $key);
                $cfg[$key] = ($val !== null) ? (string) $val : $default;
            } catch (\Throwable $e) {
                $cfg[$key] = $default;
            }
        }
        return $cfg;
    }

    public function index(): View
    {
        return $this->view->make('admin.extensions.draco.index', [
            'root'      => '/admin/extensions/draco',
            'blueprint' => $this->blueprint,
            'cfg'       => $this->getSettings(),
        ]);
    }

    public function update(dracoSettingsFormRequest $request): RedirectResponse
    {
        $uploadDir = public_path('draco-uploads');

        if ($request->input('action') === 'reset_all') {
            if (File::isDirectory($uploadDir)) {
                foreach (File::files($uploadDir) as $file) {
                    @unlink($file->getPathname());
                }
            }
            foreach ($this->defaults() as $key => $default) {
                $this->blueprint->dbSet('draco', $key, $default);
            }
            return redirect()->back()->with('draco_saved', 'All DRACO settings and uploads were reset to defaults.');
        }

        try {
            File::ensureDirectoryExists($uploadDir, 0755, true);
        } catch (\Throwable $e) {
            return redirect()->back()->with('draco_error', 'Cannot write to public/draco-uploads. Check www-data permissions.');
        }

        $current = $this->getSettings();
        $mediaSlots = [
            ['db' => 'bg_panel',    'file' => 'file_bg_panel', 'url' => 'url_bg_panel', 'clear' => 'clear_bg_panel', 'prefix' => 'bg-panel'],
            ['db' => 'bg_login',    'file' => 'file_bg_login', 'url' => 'url_bg_login', 'clear' => 'clear_bg_login', 'prefix' => 'bg-login'],
            ['db' => 'logo_url',    'file' => 'file_logo',     'url' => 'url_logo',     'clear' => 'clear_logo',     'prefix' => 'logo'],
            ['db' => 'favicon_url', 'file' => 'file_favicon',  'url' => 'url_favicon',  'clear' => 'clear_favicon',  'prefix' => 'favicon'],
        ];

        foreach ($mediaSlots as $slot) {
            $value = $current[$slot['db']];

            if ($request->input($slot['clear']) === '1') {
                $this->deleteOldSlotFiles($uploadDir, $slot['prefix']);
                $value = '';
            } elseif ($request->hasFile($slot['file']) && $request->file($slot['file'])->isValid()) {
                $uploaded = $request->file($slot['file']);
                $ext = strtolower($uploaded->getClientOriginalExtension() ?: $uploaded->guessExtension() ?: 'png');
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'ico'], true)) {
                    $ext = 'png';
                }
                $this->deleteOldSlotFiles($uploadDir, $slot['prefix']);
                $filename = $slot['prefix'] . '.' . $ext;
                $uploaded->move($uploadDir, $filename);
                @chmod($uploadDir . '/' . $filename, 0644);
                $value = '/draco-uploads/' . $filename . '?v=' . time();
            } else {
                $manualUrl = trim((string) $request->input($slot['url'], ''));
                if ($manualUrl !== $value) {
                    $value = $manualUrl;
                }
            }

            $this->blueprint->dbSet('draco', $slot['db'], $value);
        }

        $defaults = $this->defaults();
        $fields = [
            'brand_name', 'footer_text', 'link_discord', 'link_store', 'link_status',
            'accent_color', 'bg_color', 'surface_color', 'bg_blur', 'card_opacity',
            'border_radius', 'enable_admin_theme', 'enable_glow',
        ];

        foreach ($fields as $key) {
            $val = $request->input($key, $defaults[$key]);
            $this->blueprint->dbSet('draco', $key, $val === null ? '' : trim((string) $val));
        }

        return redirect()->back()->with('draco_saved', 'DRACO theme settings saved!');
    }

    private function deleteOldSlotFiles(string $dir, string $prefix): void
    {
        foreach (glob($dir . '/' . $prefix . '.*') ?: [] as $old) {
            @unlink($old);
        }
    }
}

class dracoSettingsFormRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'action'             => ['nullable', 'string', 'in:save,reset_all'],
            'brand_name'         => ['nullable', 'string', 'max:60'],
            'footer_text'        => ['nullable', 'string', 'max:160'],
            'link_discord'       => ['nullable', 'string', 'max:255'],
            'link_store'         => ['nullable', 'string', 'max:255'],
            'link_status'        => ['nullable', 'string', 'max:255'],
            'url_bg_panel'       => ['nullable', 'string', 'max:500'],
            'url_bg_login'       => ['nullable', 'string', 'max:500'],
            'url_logo'           => ['nullable', 'string', 'max:500'],
            'url_favicon'        => ['nullable', 'string', 'max:500'],
            'clear_bg_panel'     => ['nullable', 'in:0,1'],
            'clear_bg_login'     => ['nullable', 'in:0,1'],
            'clear_logo'         => ['nullable', 'in:0,1'],
            'clear_favicon'      => ['nullable', 'in:0,1'],
            'file_bg_panel'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'file_bg_login'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'file_logo'          => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'file_favicon'       => ['nullable', 'file', 'mimes:png,ico,webp,jpg,jpeg', 'max:1024'],
            'accent_color'       => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bg_color'           => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'surface_color'      => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bg_blur'            => ['nullable', 'integer', 'min:0', 'max:24'],
            'card_opacity'       => ['nullable', 'integer', 'min:40', 'max:100'],
            'border_radius'      => ['nullable', 'integer', 'min:0', 'max:24'],
            'enable_admin_theme' => ['nullable', 'in:0,1'],
            'enable_glow'        => ['nullable', 'in:0,1'],
        ];
    }
}
EOF
