cat << 'EOF' > /root/Yuvii-petro-theme/src/admin/view.blade.php
<style>
  .draco-editor { font-family: system-ui, -apple-system, sans-serif; color: #e5e7eb; }
  .draco-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; background: #0d1118; border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; margin-bottom: 18px; }
  .draco-header h2 { margin: 0; font-size: 20px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 10px; }
  .draco-badge { font-size: 11px; padding: 3px 9px; border-radius: 999px; background: rgba(34,197,94,0.16); color: #4ade80; border: 1px solid rgba(34,197,94,0.35); }
  .draco-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
  .draco-tab-btn { background: #0d1118; color: #9ca3af; border: 1px solid rgba(255,255,255,0.08); padding: 10px 16px; border-radius: 10px; font-weight: 600; font-size: 13px; cursor: pointer; transition: all .15s ease; }
  .draco-tab-btn:hover { color: #fff; border-color: rgba(255,255,255,0.22); }
  .draco-tab-btn.active { background: var(--draco-accent, #22c55e); color: #05080d; border-color: transparent; }
  .draco-panel { display: none; background: #0d1118; border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 20px; margin-bottom: 18px; }
  .draco-panel.active { display: block; }
  .draco-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
  .draco-card { background: #131823; border: 1px solid rgba(255,255,255,0.07); border-radius: 12px; padding: 16px; }
  .draco-lbl { display: block; font-size: 13px; font-weight: 600; color: #f3f4f6; margin-bottom: 5px; }
  .draco-help { font-size: 12px; color: #9ca3af; margin-bottom: 10px; display: block; }
  .draco-dropzone { position: relative; border: 2px dashed rgba(255,255,255,0.18); border-radius: 12px; padding: 16px; text-align: center; background: #0a0d14; cursor: pointer; transition: all .15s ease; margin-bottom: 10px; }
  .draco-dropzone:hover, .draco-dropzone.dragover { border-color: var(--draco-accent, #22c55e); background: rgba(34,197,94,0.06); }
  .draco-dropzone input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
  .draco-preview { max-height: 105px; max-width: 100%; border-radius: 8px; margin: 0 auto 8px; display: block; object-fit: cover; border: 1px solid rgba(255,255,255,0.12); }
  .draco-drop-text { font-size: 12px; color: #cbd5e1; }
  .draco-input { width: 100%; background: #090c12 !important; border: 1px solid rgba(255,255,255,0.12) !important; color: #f3f4f6 !important; border-radius: 8px !important; padding: 9px 12px !important; font-size: 13px; }
  .draco-input:focus { outline: none; border-color: var(--draco-accent, #22c55e) !important; }
  .draco-color-row { display: flex; align-items: center; gap: 10px; }
  .draco-color-row input[type="color"] { width: 44px; height: 38px; border: none; background: transparent; cursor: pointer; padding: 0; }
  .draco-presets { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
  .draco-preset { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 10px; background: #131823; border: 1px solid rgba(255,255,255,0.1); color: #e5e7eb; font-size: 12px; font-weight: 600; cursor: pointer; }
  .draco-preset:hover { border-color: rgba(255,255,255,0.35); }
  .draco-dot { width: 14px; height: 14px; border-radius: 999px; display: inline-block; }
  .draco-switch { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; background: #0a0d14; border: 1px solid rgba(255,255,255,0.07); border-radius: 10px; margin-bottom: 10px; }
  .draco-actions { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 20px; background: #0d1118; border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; }
  .draco-btn-save { background: var(--draco-accent, #22c55e); color: #05080d; border: none; padding: 11px 24px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; }
  .draco-btn-reset { background: rgba(239,68,68,0.14); color: #f87171; border: 1px solid rgba(239,68,68,0.35); padding: 10px 18px; border-radius: 10px; font-weight: 600; font-size: 13px; cursor: pointer; }
  .draco-alert-ok { background: rgba(34,197,94,0.14); border: 1px solid rgba(34,197,94,0.35); color: #86efac; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 600; }
  .draco-alert-err { background: rgba(239,68,68,0.14); border: 1px solid rgba(239,68,68,0.35); color: #fca5a5; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 600; }
  .draco-clear-row { display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; font-size: 12px; color: #f87171; cursor: pointer; }
</style>

<div class="draco-editor">
  @if(session('draco_saved'))
    <div class="draco-alert-ok">{{ session('draco_saved') }}</div>
  @endif
  @if(session('draco_error'))
    <div class="draco-alert-err">{{ session('draco_error') }}</div>
  @endif
  @if($errors->any())
    <div class="draco-alert-err">
      @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
    </div>
  @endif

  <div class="draco-header">
    <h2>DRACO Theme Control Center <span class="draco-badge">v1.0.0 Native</span></h2>
    <span style="font-size:12px;color:#9ca3af;">Uploads save locally to <code>/draco-uploads/</code></span>
  </div>

  <div class="draco-tabs">
    <button type="button" class="draco-tab-btn active" data-tab="media">1. Media &amp; Uploads</button>
    <button type="button" class="draco-tab-btn" data-tab="branding">2. White-Label Branding</button>
    <button type="button" class="draco-tab-btn" data-tab="visuals">3. Visuals &amp; Presets</button>
    <button type="button" class="draco-tab-btn" data-tab="layout">4. Layout &amp; Safety</button>
  </div>

  <form method="POST" action="" enctype="multipart/form-data">
    {{ csrf_field() }}
    <input type="hidden" name="_method" value="PATCH">

    <div class="draco-panel active" id="draco-tab-media">
      <div class="draco-grid">
        @php
          $uploadCards = [
            ['title' => 'Panel Background', 'desc' => 'PNG, JPG, WEBP, GIF (max 5 MB)', 'file' => 'file_bg_panel', 'url' => 'url_bg_panel', 'clear' => 'clear_bg_panel', 'val' => $cfg['bg_panel'], 'accept' => '.png,.jpg,.jpeg,.webp,.gif'],
            ['title' => 'Login Page Background', 'desc' => 'Optional separate login wallpaper (max 5 MB)', 'file' => 'file_bg_login', 'url' => 'url_bg_login', 'clear' => 'clear_bg_login', 'val' => $cfg['bg_login'], 'accept' => '.png,.jpg,.jpeg,.webp,.gif'],
            ['title' => 'Brand Logo', 'desc' => 'Transparent PNG or WEBP recommended (max 2 MB)', 'file' => 'file_logo', 'url' => 'url_logo', 'clear' => 'clear_logo', 'val' => $cfg['logo_url'], 'accept' => '.png,.jpg,.jpeg,.webp,.gif'],
            ['title' => 'Browser Favicon', 'desc' => 'Square PNG or ICO (max 1 MB)', 'file' => 'file_favicon', 'url' => 'url_favicon', 'clear' => 'clear_favicon', 'val' => $cfg['favicon_url'], 'accept' => '.png,.ico,.webp,.jpg,.jpeg'],
          ];
        @endphp
        @foreach($uploadCards as $card)
          <div class="draco-card">
            <label class="draco-lbl">{{ $card['title'] }}</label>
            <span class="draco-help">{{ $card['desc'] }}</span>
            <div class="draco-dropzone" data-dropzone>
              <input type="file" name="{{ $card['file'] }}" accept="{{ $card['accept'] }}" data-file-input>
              <img class="draco-preview" src="{{ $card['val'] }}" style="{{ $card['val'] ? '' : 'display:none;' }}" data-preview alt="Preview">
              <div class="draco-drop-text" data-drop-label><strong>Drag &amp; drop image here</strong><br>or tap to browse files</div>
            </div>
            <input type="text" class="draco-input" name="{{ $card['url'] }}" value="{{ $card['val'] }}" placeholder="Or paste direct image URL (https://...)">
            <input type="hidden" name="{{ $card['clear'] }}" value="0">
            <label class="draco-clear-row"><input type="checkbox" name="{{ $card['clear'] }}" value="1"> Remove / reset on save</label>
          </div>
        @endforeach
      </div>
    </div>

    <div class="draco-panel" id="draco-tab-branding">
      <div class="draco-grid">
        <div class="draco-card">
          <label class="draco-lbl">Panel Brand Name</label>
          <span class="draco-help">Replaces navbar &amp; admin branding text.</span>
          <input type="text" class="draco-input" name="brand_name" value="{{ $cfg['brand_name'] }}" placeholder="DRACO">
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Custom Footer Text</label>
          <span class="draco-help">Shown at the bottom of dashboard and admin pages.</span>
          <input type="text" class="draco-input" name="footer_text" value="{{ $cfg['footer_text'] }}" placeholder="Powered by DRACO Panel">
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Discord URL (Optional)</label>
          <input type="text" class="draco-input" name="link_discord" value="{{ $cfg['link_discord'] }}" placeholder="https://discord.gg/yourserver">
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Billing / Store URL (Optional)</label>
          <input type="text" class="draco-input" name="link_store" value="{{ $cfg['link_store'] }}" placeholder="https://billing.yourdomain.com">
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Status Page URL (Optional)</label>
          <input type="text" class="draco-input" name="link_status" value="{{ $cfg['link_status'] }}" placeholder="https://status.yourdomain.com">
        </div>
      </div>
    </div>

    <div class="draco-panel" id="draco-tab-visuals">
      <label class="draco-lbl" style="margin-bottom:8px;">One-Click Color Presets</label>
      <div class="draco-presets">
        <button type="button" class="draco-preset" data-preset="#22c55e|#07090d|#10141d"><span class="draco-dot" style="background:#22c55e"></span>Draco Emerald</button>
        <button type="button" class="draco-preset" data-preset="#38bdf8|#060913|#0f172a"><span class="draco-dot" style="background:#38bdf8"></span>Midnight Cyan</button>
        <button type="button" class="draco-preset" data-preset="#f43f5e|#0b070a|#171016"><span class="draco-dot" style="background:#f43f5e"></span>Crimson Dark</button>
        <button type="button" class="draco-preset" data-preset="#a855f7|#090712|#141022"><span class="draco-dot" style="background:#a855f7"></span>Royal Violet</button>
        <button type="button" class="draco-preset" data-preset="#f59e0b|#0b0907|#171411"><span class="draco-dot" style="background:#f59e0b"></span>Warm Obsidian</button>
      </div>
      <div class="draco-grid">
        <div class="draco-card">
          <label class="draco-lbl">Primary Accent Color</label>
          <div class="draco-color-row">
            <input type="color" id="pk_accent" value="{{ $cfg['accent_color'] }}">
            <input type="text" class="draco-input" id="tx_accent" name="accent_color" value="{{ $cfg['accent_color'] }}">
          </div>
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Base Background Color</label>
          <div class="draco-color-row">
            <input type="color" id="pk_bg" value="{{ $cfg['bg_color'] }}">
            <input type="text" class="draco-input" id="tx_bg" name="bg_color" value="{{ $cfg['bg_color'] }}">
          </div>
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Card Surface Color</label>
          <div class="draco-color-row">
            <input type="color" id="pk_surface" value="{{ $cfg['surface_color'] }}">
            <input type="text" class="draco-input" id="tx_surface" name="surface_color" value="{{ $cfg['surface_color'] }}">
          </div>
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Background Blur: <span id="val_blur">{{ $cfg['bg_blur'] }}</span>px</label>
          <input type="range" min="0" max="24" name="bg_blur" value="{{ $cfg['bg_blur'] }}" style="width:100%;" oninput="document.getElementById('val_blur').textContent=this.value">
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Card Opacity: <span id="val_opacity">{{ $cfg['card_opacity'] }}</span>%</label>
          <input type="range" min="40" max="100" name="card_opacity" value="{{ $cfg['card_opacity'] }}" style="width:100%;" oninput="document.getElementById('val_opacity').textContent=this.value">
        </div>
        <div class="draco-card">
          <label class="draco-lbl">Corner Radius: <span id="val_radius">{{ $cfg['border_radius'] }}</span>px</label>
          <input type="range" min="0" max="24" name="border_radius" value="{{ $cfg['border_radius'] }}" style="width:100%;" oninput="document.getElementById('val_radius').textContent=this.value">
        </div>
      </div>
    </div>

    <div class="draco-panel" id="draco-tab-layout">
      <div class="draco-switch">
        <div>
          <strong style="color:#fff;">Theme Admin Panel</strong>
          <div style="font-size:12px;color:#9ca3af;">Style Admin sidebar, boxes, and tables to match your DRACO theme.</div>
        </div>
        <div>
          <input type="hidden" name="enable_admin_theme" value="0">
          <input type="checkbox" name="enable_admin_theme" value="1" {{ $cfg['enable_admin_theme'] === '1' ? 'checked' : '' }} style="width:20px;height:20px;cursor:pointer;">
        </div>
      </div>
      <div class="draco-switch">
        <div>
          <strong style="color:#fff;">Hover Accent Glow</strong>
          <div style="font-size:12px;color:#9ca3af;">Subtle accent border highlight on cards, inputs, and permission rows.</div>
        </div>
        <div>
          <input type="hidden" name="enable_glow" value="0">
          <input type="checkbox" name="enable_glow" value="1" {{ $cfg['enable_glow'] === '1' ? 'checked' : '' }} style="width:20px;height:20px;cursor:pointer;">
        </div>
      </div>
    </div>

    <div class="draco-actions">
      <button type="submit" name="action" value="reset_all" class="draco-btn-reset" onclick="return confirm('Reset all DRACO settings and delete uploaded images?');">Reset All to Defaults</button>
      <button type="submit" name="action" value="save" class="draco-btn-save">Save Theme Settings</button>
    </div>
  </form>
</div>

<script>
(function () {
  document.querySelectorAll('.draco-tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.draco-tab-btn').forEach(function (b) { b.classList.remove('active'); });
      document.querySelectorAll('.draco-panel').forEach(function (p) { p.classList.remove('active'); });
      btn.classList.add('active');
      var target = document.getElementById('draco-tab-' + btn.dataset.tab);
      if (target) target.classList.add('active');
    });
  });

  document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
    var input = zone.querySelector('[data-file-input]');
    var preview = zone.querySelector('[data-preview]');
    var label = zone.querySelector('[data-drop-label]');

    function showPreview(file) {
      if (!file || !file.type.startsWith('image/')) return;
      var reader = new FileReader();
      reader.onload = function (e) {
        preview.src = e.target.result;
        preview.style.display = 'block';
        label.innerHTML = '<strong>Ready to upload:</strong> ' + file.name;
      };
      reader.readAsDataURL(file);
    }

    input.addEventListener('change', function () {
      if (input.files && input.files[0]) showPreview(input.files[0]);
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
      zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('dragover'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('dragover'); });
    });

    zone.addEventListener('drop', function (e) {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        var dt = new DataTransfer();
        dt.items.add(e.dataTransfer.files[0]);
        input.files = dt.files;
        showPreview(e.dataTransfer.files[0]);
      }
    });
  });

  function bindColor(pkId, txId) {
    var pk = document.getElementById(pkId), tx = document.getElementById(txId);
    if (!pk || !tx) return;
    pk.addEventListener('input', function () { tx.value = pk.value; });
    tx.addEventListener('input', function () { if (/^#[0-9A-Fa-f]{6}$/.test(tx.value)) pk.value = tx.value; });
  }
  bindColor('pk_accent', 'tx_accent');
  bindColor('pk_bg', 'tx_bg');
  bindColor('pk_surface', 'tx_surface');

  document.querySelectorAll('.draco-preset').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var p = btn.dataset.preset.split('|');
      document.getElementById('pk_accent').value = document.getElementById('tx_accent').value = p[0];
      document.getElementById('pk_bg').value = document.getElementById('tx_bg').value = p[1];
      document.getElementById('pk_surface').value = document.getElementById('tx_surface').value = p[2];
    });
  });
})();
</script>
EOF
