@extends('layouts.admin')

@section('title')
    Edit Theme — Draco Suite
@endsection

@section('content-header')
    <h1>Edit Theme<small>4-Tab Control Center — Media, Visuals, Dashboard, Auth &amp; Addons.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Edit Theme</li>
    </ol>
@endsection

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Outfit:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
.ds-wrap{background:#0b1116;border:1px solid rgba(255,255,255,.09);border-radius:16px;overflow:hidden;color:#f3f4f6;box-shadow:0 22px 54px rgba(0,0,0,.45)}
.ds-top{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding:14px 18px;background:#101920;border-bottom:1px solid rgba(255,255,255,.08)}
.ds-brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:15px}
.ds-badge{width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#10b981,#06b6d4);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800}
.ds-tabs{display:flex;flex-wrap:wrap;gap:6px}
.ds-tab{padding:8px 14px;border-radius:9px;border:1px solid rgba(255,255,255,.09);background:rgba(255,255,255,.03);color:#94a3b8;font-size:12.5px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:7px;transition:all .16s ease}
.ds-tab:hover{color:#fff;background:rgba(255,255,255,.07)}
.ds-tab.active{background:linear-gradient(135deg,#10b981,#06b6d4);color:#fff;border-color:transparent}
.ds-grid{display:grid;grid-template-columns:minmax(320px,460px) 1fr;min-height:660px}
@media(max-width:1120px){.ds-grid{grid-template-columns:1fr}}
.ds-left{display:flex;flex-direction:column;border-right:1px solid rgba(255,255,255,.08);background:#0e161d}
.ds-scroll{padding:18px;max-height:680px;overflow-y:auto;flex:1}
.ds-foot{padding:13px 18px;background:#0a1015;border-top:1px solid rgba(255,255,255,.08);display:flex;gap:10px}
.ds-pane{display:none}.ds-pane.active{display:block}
.ds-sec{font-size:13px;font-weight:700;color:#fff;margin:16px 0 10px;padding-bottom:6px;border-bottom:1px solid rgba(255,255,255,.07)}
.ds-sec:first-child{margin-top:0}
.ds-f{margin-bottom:12px}
.ds-lbl{display:flex;justify-content:space-between;align-items:center;font-size:12px;font-weight:600;color:#cbd5e1;margin-bottom:5px}
.ds-chip{background:rgba(16,185,129,.2);color:#6ee7b7;padding:2px 7px;border-radius:6px;font-size:11px;font-family:monospace}
.ds-in,.ds-sel,.ds-ta{width:100%;background:#070c10!important;color:#f3f4f6!important;border:1px solid rgba(255,255,255,.11)!important;border-radius:9px!important;padding:8px 11px!important;font-size:12.5px!important}
.ds-rng{width:100%;accent-color:#10b981;cursor:pointer}
.ds-row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
@media(max-width:560px){.ds-row2{grid-template-columns:1fr}}
.ds-tog{display:flex;justify-content:space-between;align-items:center;padding:9px 12px;border-radius:9px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);margin-bottom:9px;cursor:pointer;font-size:12.5px;font-weight:500}
.ds-tog input{width:17px;height:17px;accent-color:#10b981;margin:0;cursor:pointer}
.ds-cbox{display:flex;align-items:center;gap:8px;padding:5px 8px;border-radius:9px;background:#070c10;border:1px solid rgba(255,255,255,.11)}
.ds-cbox input[type=color]{width:26px;height:26px;border:none;background:none;padding:0;cursor:pointer}
.ds-cbox span{font-size:11px;font-family:monospace;color:#cbd5e1}
.ds-presets{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:14px}
.ds-pbtn{padding:8px 10px;border-radius:9px;border:1px solid rgba(255,255,255,.1);background:#070c10;color:#e2e8f0;font-size:12px;font-weight:600;display:flex;align-items:center;gap:8px;cursor:pointer}
.ds-pbtn:hover{border-color:#10b981}
.ds-dot{width:11px;height:11px;border-radius:50%;flex-shrink:0}

/* Drag & Drop Media Cards */
.ds-drop{border:2px dashed rgba(255,255,255,.16);border-radius:12px;padding:12px;background:rgba(255,255,255,.02);margin-bottom:12px;transition:border-color .16s ease,background .16s ease}
.ds-drop.dragover{border-color:#10b981;background:rgba(16,185,129,.1)}
.ds-drop-top{display:flex;gap:12px;align-items:center;margin-bottom:8px}
.ds-thumb{width:62px;height:46px;border-radius:8px;background:#070c10;border:1px solid rgba(255,255,255,.1);overflow:hidden;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:11px;flex-shrink:0}
.ds-thumb img{width:100%;height:100%;object-fit:cover}
.ds-drop-acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.ds-mini-btn{padding:5px 10px;border-radius:7px;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);color:#fff;font-size:11.5px;font-weight:600;cursor:pointer}
.ds-mini-btn:hover{background:rgba(16,185,129,.25);border-color:#10b981}
.ds-mini-del{background:rgba(239,68,68,.15);border-color:rgba(239,68,68,.35);color:#fca5a5}
.ds-status{font-size:11px;color:#6ee7b7;margin-top:4px;min-height:14px}

/* Login Layout Selector */
.ds-lgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px}
.ds-lcard{border:2px solid rgba(255,255,255,.1);border-radius:10px;padding:8px;background:#070c10;cursor:pointer;text-align:center;font-size:11px;font-weight:600}
.ds-lcard.selected{border-color:#10b981;background:rgba(16,185,129,.14)}
.ds-lcard input{display:none}

/* Shortcut Card Box */
.ds-scbox{padding:10px;border-radius:10px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);margin-bottom:9px}

/* Save & Reset Buttons */
.ds-save{flex:1;padding:10px 14px;border:none;border-radius:10px;background:linear-gradient(135deg,#10b981,#06b6d4);color:#fff;font-weight:700;font-size:13px;cursor:pointer}
.ds-rst{padding:10px 14px;border-radius:10px;border:1px solid rgba(239,68,68,.4);background:rgba(239,68,68,.12);color:#fca5a5;font-weight:600;font-size:12.5px;cursor:pointer}

/* Live Interactive Mini-Preview */
.ds-right{padding:18px;background:#060a0d;display:flex;flex-direction:column;gap:12px}
.ds-pvbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
.ds-ptabs{display:flex;gap:5px;background:rgba(255,255,255,.05);padding:4px;border-radius:9px}
.ds-ptab{padding:5px 11px;border:none;border-radius:6px;background:none;color:#94a3b8;font-size:11.5px;font-weight:600;cursor:pointer}
.ds-ptab.active{background:#10b981;color:#fff}
.ds-stage{flex:1;min-height:560px;border-radius:14px;border:1px solid rgba(255,255,255,.1);overflow:hidden;position:relative;display:flex;background-size:cover;background-position:center}
.ds-dim{position:absolute;inset:0;pointer-events:none;z-index:0}
.ds-pvshell{position:relative;z-index:1;display:flex;width:100%;height:100%}
.ds-pvside{width:176px;padding:12px 9px;border-right:1px solid rgba(255,255,255,.08);display:flex;flex-direction:column;gap:8px;flex-shrink:0}
.ds-pvmain{flex:1;padding:12px;display:flex;flex-direction:column;gap:10px;overflow:hidden}
.ds-pvtop{display:flex;justify-content:space-between;align-items:center;padding:8px 11px;border:1px solid rgba(255,255,255,.08)}
.ds-pvann{padding:7px 11px;font-size:11.5px;border-left:3px solid #3b82f6;background:rgba(59,130,246,.16);display:flex;justify-content:space-between;align-items:center}
.ds-pvcat{font-size:9px;font-weight:700;letter-spacing:.12em;opacity:.55;margin:4px 0 2px 5px}
.ds-pvitem{padding:5px 8px;border-radius:7px;font-size:11px}
.ds-pvcards{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.ds-pvcards.list-mode{grid-template-columns:1fr}
.ds-pvcard{padding:11px;border:1px solid rgba(255,255,255,.09);transition:box-shadow .2s ease}
.ds-pvbar-track{height:4px;border-radius:99px;background:rgba(255,255,255,.1);overflow:hidden;margin-top:4px}
.ds-pvbar-fill{height:100%;border-radius:99px}
.ds-pvcon{flex:1;min-height:190px;padding:11px;border:1px solid rgba(255,255,255,.08);font-family:'JetBrains Mono',monospace;font-size:11px;display:flex;flex-direction:column;justify-content:space-between}
</style>

<form method="POST" action="{{ route('admin.draco.update') }}" id="dracoSuiteForm">
@csrf
<input type="hidden" name="draco_action" id="dracoAction" value="save">

<div class="ds-wrap">
    <div class="ds-top">
        <div class="ds-brand">
            <div class="ds-badge">D</div>
            <span>Draco Control Center</span>
        </div>
        <div class="ds-tabs">
            <button type="button" class="ds-tab active" data-tab="media"><i class="fa fa-image"></i> 1. Media &amp; Branding</button>
            <button type="button" class="ds-tab" data-tab="visuals"><i class="fa fa-paint-brush"></i> 2. Visuals &amp; Fonts</button>
            <button type="button" class="ds-tab" data-tab="dashboard"><i class="fa fa-th-large"></i> 3. Dashboard &amp; Auth</button>
            <button type="button" class="ds-tab" data-tab="addons"><i class="fa fa-puzzle-piece"></i> 4. Addons &amp; Advanced</button>
        </div>
    </div>

    <div class="ds-grid">
        <div class="ds-left">
            <div class="ds-scroll">

                {{-- TAB 1: MEDIA & BRANDING --}}
                <div class="ds-pane active" id="pane-media">
                    <div class="ds-sec">4 Local Media Slots (Drag &amp; Drop or Tap to Browse)</div>
                    @php
                        $slots = [
                            ['key' => 'panel_bg',    'label' => 'Panel Background',      'accept' => '.jpg,.jpeg,.png,.webp', 'hint' => 'JPG/PNG/WebP up to 6 MB'],
                            ['key' => 'login_bg',    'label' => 'Login Page Background', 'accept' => '.jpg,.jpeg,.png,.webp', 'hint' => 'JPG/PNG/WebP up to 6 MB'],
                            ['key' => 'logo_url',    'label' => 'Brand Logo',            'accept' => '.jpg,.jpeg,.png,.webp', 'hint' => 'PNG/WebP up to 2 MB'],
                            ['key' => 'favicon_url', 'label' => 'Browser Favicon',       'accept' => '.ico,.png,.jpg,.jpeg,.webp', 'hint' => 'ICO/PNG up to 2 MB'],
                        ];
                    @endphp
                    @foreach($slots as $s)
                        <div class="ds-drop" data-slot="{{ $s['key'] }}">
                            <div class="ds-drop-top">
                                <div class="ds-thumb" id="thumb_{{ $s['key'] }}">
                                    @if(!empty($cfg[$s['key']]))
                                        <img src="{{ $cfg[$s['key']] }}" alt="">
                                    @else
                                        <span>Empty</span>
                                    @endif
                                </div>
                                <div style="flex:1;min-width:0">
                                    <div style="font-size:12.5px;font-weight:700;color:#fff">{{ $s['label'] }}</div>
                                    <div style="font-size:11px;color:#94a3b8">Drop file here or tap Browse ({{ $s['hint'] }})</div>
                                    <div class="ds-drop-acts">
                                        <label class="ds-mini-btn" style="margin:0">
                                            Browse
                                            <input type="file" accept="{{ $s['accept'] }}" data-file-slot="{{ $s['key'] }}" style="display:none">
                                        </label>
                                        <button type="button" class="ds-mini-btn ds-mini-del" data-clear-slot="{{ $s['key'] }}">Clear</button>
                                    </div>
                                </div>
                            </div>
                            <input type="text" class="ds-in" name="{{ $s['key'] }}" id="f_{{ $s['key'] }}" value="{{ $cfg[$s['key']] }}" placeholder="Or paste external https:// image URL...">
                            <div class="ds-status" id="st_{{ $s['key'] }}"></div>
                        </div>
                    @endforeach

                    <div class="ds-sec">White-Label Branding &amp; Navbar Links</div>
                    <div class="ds-f">
                        <label class="ds-lbl">Brand / Panel Name</label>
                        <input type="text" class="ds-in" name="panel_name" id="f_panel_name" value="{{ $cfg['panel_name'] }}">
                    </div>
                    <div class="ds-row2">
                        <div class="ds-f"><label class="ds-lbl">Discord URL</label><input type="text" class="ds-in" name="nav_discord" value="{{ $cfg['nav_discord'] }}" placeholder="https://discord.gg/..."></div>
                        <div class="ds-f"><label class="ds-lbl">Store / Billing URL</label><input type="text" class="ds-in" name="nav_store" value="{{ $cfg['nav_store'] }}" placeholder="https://billing..."></div>
                        <div class="ds-f"><label class="ds-lbl">Status Page URL</label><input type="text" class="ds-in" name="nav_status" value="{{ $cfg['nav_status'] }}" placeholder="https://status..."></div>
                        <div class="ds-f"><label class="ds-lbl">Support URL</label><input type="text" class="ds-in" name="nav_support" value="{{ $cfg['nav_support'] }}" placeholder="https://support..."></div>
                    </div>

                    <div class="ds-sec">Custom Footer</div>
                    <div class="ds-f"><label class="ds-lbl">Footer Copyright Text</label><input type="text" class="ds-in" name="footer_text" value="{{ $cfg['footer_text'] }}"></div>
                    <div class="ds-row2">
                        <div class="ds-f"><label class="ds-lbl">About URL</label><input type="text" class="ds-in" name="footer_about" value="{{ $cfg['footer_about'] }}" placeholder="https://..."></div>
                        <div class="ds-f"><label class="ds-lbl">Privacy URL</label><input type="text" class="ds-in" name="footer_privacy" value="{{ $cfg['footer_privacy'] }}" placeholder="https://..."></div>
                    </div>
                    <div class="ds-f"><label class="ds-lbl">Terms of Service URL</label><input type="text" class="ds-in" name="footer_terms" value="{{ $cfg['footer_terms'] }}" placeholder="https://..."></div>
                </div>

                {{-- TAB 2: VISUALS & FONTS --}}
                <div class="ds-pane" id="pane-visuals">
                    <div class="ds-sec">5 One-Click Color Presets</div>
                    <div class="ds-presets">
                        <button type="button" class="ds-pbtn" onclick="dracoPreset('emerald')"><span class="ds-dot" style="background:#10b981"></span>Draco Emerald</button>
                        <button type="button" class="ds-pbtn" onclick="dracoPreset('cyan')"><span class="ds-dot" style="background:#06b6d4"></span>Midnight Cyan</button>
                        <button type="button" class="ds-pbtn" onclick="dracoPreset('crimson')"><span class="ds-dot" style="background:#ef4444"></span>Crimson Dark</button>
                        <button type="button" class="ds-pbtn" onclick="dracoPreset('violet')"><span class="ds-dot" style="background:#7c3aed"></span>Royal Violet</button>
                        <button type="button" class="ds-pbtn" style="grid-column:1/-1" onclick="dracoPreset('obsidian')"><span class="ds-dot" style="background:#f59e0b"></span>Warm Obsidian</button>
                    </div>

                    <div class="ds-sec">Typography (Google Fonts)</div>
                    <div class="ds-f">
                        <label class="ds-lbl">UI Font Family <span class="ds-chip">Console: JetBrains Mono</span></label>
                        <select class="ds-sel" name="font_family" id="f_font_family">
                            @foreach($fonts as $fn)
                                <option value="{{ $fn }}" {{ $cfg['font_family'] === $fn ? 'selected' : '' }}>{{ $fn }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ds-sec">Glassmorphism &amp; Overlay Sliders</div>
                    <div class="ds-f">
                        <label class="ds-lbl">Background Blur <span class="ds-chip" id="v_blur">{{ $cfg['bg_blur'] }}px</span></label>
                        <input type="range" class="ds-rng" name="bg_blur" id="f_bg_blur" min="0" max="24" value="{{ $cfg['bg_blur'] }}">
                    </div>
                    <div class="ds-f">
                        <label class="ds-lbl">Background Darkness Overlay <span class="ds-chip" id="v_dim">{{ $cfg['bg_dim'] }}%</span></label>
                        <input type="range" class="ds-rng" name="bg_dim" id="f_bg_dim" min="0" max="90" value="{{ $cfg['bg_dim'] }}">
                    </div>
                    <div class="ds-f">
                        <label class="ds-lbl">Card Opacity <span class="ds-chip" id="v_op">{{ $cfg['card_opacity'] }}%</span></label>
                        <input type="range" class="ds-rng" name="card_opacity" id="f_card_opacity" min="20" max="100" value="{{ $cfg['card_opacity'] }}">
                    </div>
                    <div class="ds-f">
                        <label class="ds-lbl">Corner Radius <span class="ds-chip" id="v_rad">{{ $cfg['border_radius'] }}px</span></label>
                        <input type="range" class="ds-rng" name="border_radius" id="f_border_radius" min="6" max="24" value="{{ $cfg['border_radius'] }}">
                    </div>

                    <label class="ds-tog"><span>Hover Accent Glow</span><input type="checkbox" name="hover_glow" id="f_hover_glow" {{ $cfg['hover_glow'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Smooth UI Animations</span><input type="checkbox" name="animations_enabled" id="f_animations_enabled" {{ $cfg['animations_enabled'] ? 'checked' : '' }}></label>

                    <div class="ds-sec">Custom Hex Colors</div>
                    <div class="ds-row2">
                        @foreach([
                            ['accent_primary','Primary Accent'],['accent_secondary','Secondary Accent'],
                            ['bg_color','Base Background'],['sidebar_color','Sidebar Surface'],
                            ['card_color','Card Surface'],['console_color','Console Box'],
                            ['text_color','Primary Text'],['muted_color','Muted Text'],
                        ] as $c)
                        <div class="ds-f">
                            <label class="ds-lbl">{{ $c[1] }}</label>
                            <div class="ds-cbox">
                                <input type="color" name="{{ $c[0] }}" id="f_{{ $c[0] }}" value="{{ $cfg[$c[0]] }}">
                                <span>{{ $cfg[$c[0]] }}</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- TAB 3: DASHBOARD & AUTH --}}
                <div class="ds-pane" id="pane-dashboard">
                    <div class="ds-sec">Login &amp; Auth Screen Layout</div>
                    <div class="ds-lgrid">
                        <label class="ds-lcard {{ $cfg['login_layout'] == 1 ? 'selected' : '' }}">
                            <input type="radio" name="login_layout" value="1" {{ $cfg['login_layout'] == 1 ? 'checked' : '' }}>
                            1. Centered Glass
                        </label>
                        <label class="ds-lcard {{ $cfg['login_layout'] == 2 ? 'selected' : '' }}">
                            <input type="radio" name="login_layout" value="2" {{ $cfg['login_layout'] == 2 ? 'checked' : '' }}>
                            2. Split-Screen
                        </label>
                        <label class="ds-lcard {{ $cfg['login_layout'] == 3 ? 'selected' : '' }}">
                            <input type="radio" name="login_layout" value="3" {{ $cfg['login_layout'] == 3 ? 'checked' : '' }}>
                            3. Floating Box
                        </label>
                    </div>
                    <div class="ds-f"><label class="ds-lbl">Split-Screen Welcome Title</label><input type="text" class="ds-in" name="login_welcome_title" id="f_login_welcome_title" value="{{ $cfg['login_welcome_title'] }}"></div>
                    <div class="ds-f"><label class="ds-lbl">Split-Screen Welcome Message</label><input type="text" class="ds-in" name="login_welcome_text" id="f_login_welcome_text" value="{{ $cfg['login_welcome_text'] }}"></div>

                    <div class="ds-sec">Global Announcement Banner</div>
                    <label class="ds-tog"><span>Enable Announcement Banner</span><input type="checkbox" name="announcement_enabled" id="f_announcement_enabled" {{ $cfg['announcement_enabled'] ? 'checked' : '' }}></label>
                    <div class="ds-row2">
                        <div class="ds-f">
                            <label class="ds-lbl">Preset Style</label>
                            <select class="ds-sel" name="announcement_style" id="f_announcement_style">
                                <option value="info" {{ $cfg['announcement_style'] === 'info' ? 'selected' : '' }}>Info (Blue)</option>
                                <option value="maintenance" {{ $cfg['announcement_style'] === 'maintenance' ? 'selected' : '' }}>Maintenance (Amber)</option>
                                <option value="warning" {{ $cfg['announcement_style'] === 'warning' ? 'selected' : '' }}>Warning (Red)</option>
                                <option value="promo" {{ $cfg['announcement_style'] === 'promo' ? 'selected' : '' }}>Sale / Promo (Emerald)</option>
                            </select>
                        </div>
                        <div class="ds-f">
                            <label class="ds-lbl">Default Server View</label>
                            <select class="ds-sel" name="dashboard_view" id="f_dashboard_view">
                                <option value="grid" {{ $cfg['dashboard_view'] === 'grid' ? 'selected' : '' }}>Grid Cards</option>
                                <option value="list" {{ $cfg['dashboard_view'] === 'list' ? 'selected' : '' }}>List Rows</option>
                            </select>
                        </div>
                    </div>
                    <div class="ds-f"><label class="ds-lbl">Announcement Message</label><input type="text" class="ds-in" name="announcement_text" id="f_announcement_text" value="{{ $cfg['announcement_text'] }}"></div>
                    <div class="ds-row2">
                        <div class="ds-f"><label class="ds-lbl">Optional Link Label</label><input type="text" class="ds-in" name="announcement_link_text" id="f_announcement_link_text" value="{{ $cfg['announcement_link_text'] }}" placeholder="Learn more"></div>
                        <div class="ds-f"><label class="ds-lbl">Optional Link URL</label><input type="text" class="ds-in" name="announcement_link_url" value="{{ $cfg['announcement_link_url'] }}" placeholder="https://..."></div>
                    </div>

                    <div class="ds-sec">Welcome Banner &amp; Quick Shortcut Cards</div>
                    <label class="ds-tog"><span>Show "Welcome back, [Username]" Bar</span><input type="checkbox" name="welcome_banner" id="f_welcome_banner" {{ $cfg['welcome_banner'] ? 'checked' : '' }}></label>
                    @foreach($cfg['shortcuts'] as $i => $sc)
                        <div class="ds-scbox">
                            <label class="ds-tog" style="margin-bottom:7px;padding:5px 8px">
                                <span>Shortcut Card #{{ $i + 1 }}</span>
                                <input type="checkbox" name="shortcut_enabled_{{ $i }}" {{ !empty($sc['enabled']) ? 'checked' : '' }}>
                            </label>
                            <div class="ds-row2">
                                <input type="text" class="ds-in" name="shortcut_title_{{ $i }}" value="{{ $sc['title'] }}" placeholder="Title">
                                <input type="text" class="ds-in" name="shortcut_subtitle_{{ $i }}" value="{{ $sc['subtitle'] }}" placeholder="Subtitle">
                            </div>
                            <div class="ds-row2" style="margin-top:6px">
                                <input type="text" class="ds-in" name="shortcut_url_{{ $i }}" value="{{ $sc['url'] }}" placeholder="https://...">
                                <select class="ds-sel" name="shortcut_icon_{{ $i }}">
                                    @foreach(['discord'=>'Discord','billing'=>'Billing','docs'=>'Docs','status'=>'Status','globe'=>'Website','server'=>'Server'] as $ik => $il)
                                        <option value="{{ $ik }}" {{ ($sc['icon'] ?? 'globe') === $ik ? 'selected' : '' }}>Icon: {{ $il }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- TAB 4: ADDONS & ADVANCED --}}
                <div class="ds-pane" id="pane-addons">
                    <div class="ds-sec">Inbuilt Server Tools (No Blueprint Required)</div>
                    <label class="ds-tog"><span>Overview Dashboard Tab</span><input type="checkbox" name="enable_overview" {{ $cfg['enable_overview'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Plugins Downloader (Modrinth / Hangar / Spiget)</span><input type="checkbox" name="enable_plugins" {{ $cfg['enable_plugins'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Mods Downloader (Modrinth)</span><input type="checkbox" name="enable_mods" {{ $cfg['enable_mods'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Modpacks Installer (Modrinth .mrpack)</span><input type="checkbox" name="enable_modpacks" {{ $cfg['enable_modpacks'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Visual server.properties Editor</span><input type="checkbox" name="enable_properties" {{ $cfg['enable_properties'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Minecraft Version Switcher (Paper/Purpur/Fabric/Vanilla)</span><input type="checkbox" name="enable_versions" {{ $cfg['enable_versions'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Egg / Software Switcher</span><input type="checkbox" name="enable_egg_switcher" {{ $cfg['enable_egg_switcher'] ? 'checked' : '' }}></label>
                    <label class="ds-tog"><span>Live Statistics &amp; Resource Graphs</span><input type="checkbox" name="enable_statistics" {{ $cfg['enable_statistics'] ? 'checked' : '' }}></label>

                    <div class="ds-sec">Admin Theme &amp; Custom CSS</div>
                    <label class="ds-tog"><span>Enable Dark Theme on Admin Panel</span><input type="checkbox" name="sync_admin" {{ $cfg['sync_admin'] ? 'checked' : '' }}></label>
                    <div class="ds-f">
                        <label class="ds-lbl">Custom CSS Overrides</label>
                        <textarea class="ds-ta" name="custom_css" rows="7" placeholder="/* Optional custom CSS */">{{ $cfg['custom_css'] }}</textarea>
                    </div>
                </div>

            </div>
            <div class="ds-foot">
                <button type="submit" class="ds-save" onclick="document.getElementById('dracoAction').value='save'">Save All Settings</button>
                <button type="submit" class="ds-rst" onclick="if(!confirm('Reset all Draco settings and delete local uploads?'))return false;document.getElementById('dracoAction').value='reset'">Reset Defaults</button>
            </div>
        </div>

        {{-- LIVE INTERACTIVE MINI-PREVIEW --}}
        <div class="ds-right">
            <div class="ds-pvbar">
                <span style="font-size:12.5px;font-weight:700;color:#cbd5e1">Live Interactive Mini-Preview</span>
                <div class="ds-ptabs">
                    <button type="button" class="ds-ptab active" data-pm="dashboard">Dashboard</button>
                    <button type="button" class="ds-ptab" data-pm="console">Console</button>
                    <button type="button" class="ds-ptab" data-pm="login">Login</button>
                </div>
            </div>

            <div class="ds-stage" id="pvStage">
                <div class="ds-dim" id="pvDim"></div>

                <div class="ds-pvshell" id="pvApp">
                    <div class="ds-pvside" id="pvSide">
                        <div style="display:flex;align-items:center;gap:8px;font-weight:800;font-size:13px">
                            <div id="pvLogo" style="width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;color:#fff;overflow:hidden">D</div>
                            <span id="pvName">{{ $cfg['panel_name'] }}</span>
                        </div>
                        <div class="ds-pvcat">HOME</div>
                        <div class="ds-pvitem">Menu</div>
                        <div class="ds-pvitem">Account</div>
                        <div class="ds-pvcat">SERVER</div>
                        <div class="ds-pvitem" id="pvAct">Overview</div>
                        <div class="ds-pvitem">Console</div>
                        <div class="ds-pvitem">Files</div>
                        <div class="ds-pvitem">Plugins</div>
                        <div class="ds-pvitem">Mods &amp; Modpacks</div>
                        <div class="ds-pvitem">Properties</div>
                        <div class="ds-pvitem">Versions</div>
                        <div class="ds-pvitem">Statistics</div>
                    </div>

                    <div class="ds-pvmain">
                        <div class="ds-pvtop pv-surf" id="pvTop">
                            <span style="font-size:11.5px;font-weight:700">Search servers &amp; tools...</span>
                            <span style="font-size:10.5px;opacity:.75">Discord • Store • Admin</span>
                        </div>
                        <div class="ds-pvann" id="pvAnn">
                            <span id="pvAnnTxt">{{ $cfg['announcement_text'] }}</span>
                            <span id="pvAnnBtn" style="font-weight:700;text-decoration:underline;font-size:10.5px"></span>
                        </div>

                        <div id="pvDashPane" style="display:flex;flex-direction:column;gap:10px">
                            <div class="pv-surf" id="pvWelcome" style="padding:10px 12px;border:1px solid rgba(255,255,255,.08)">
                                <div style="font-size:13px;font-weight:800">Welcome back, Admin</div>
                                <div style="font-size:10.5px;opacity:.7">2 active servers • All nodes operational</div>
                            </div>
                            <div class="ds-pvcards" id="pvCards">
                                <div class="ds-pvcard pv-surf">
                                    <div style="display:flex;justify-content:space-between;align-items:center"><strong style="font-size:12px">Survival SMP</strong><span style="background:rgba(16,185,129,.22);color:#6ee7b7;font-size:9px;padding:2px 7px;border-radius:99px;font-weight:700">ONLINE</span></div>
                                    <div style="font-size:10px;opacity:.65;margin-top:3px">play.example.com:25565</div>
                                    <div style="margin-top:8px;font-size:9.5px">CPU 22%<div class="ds-pvbar-track"><div class="ds-pvbar-fill pv-acc" style="width:22%"></div></div></div>
                                    <div style="margin-top:5px;font-size:9.5px">RAM 3.2 / 8 GiB<div class="ds-pvbar-track"><div class="ds-pvbar-fill pv-acc" style="width:40%"></div></div></div>
                                </div>
                                <div class="ds-pvcard pv-surf">
                                    <div style="display:flex;justify-content:space-between;align-items:center"><strong style="font-size:12px">Modded Forge</strong><span style="background:rgba(245,158,11,.22);color:#fcd34d;font-size:9px;padding:2px 7px;border-radius:99px;font-weight:700">STARTING</span></div>
                                    <div style="font-size:10px;opacity:.65;margin-top:3px">play.example.com:25566</div>
                                    <div style="margin-top:8px;font-size:9.5px">CPU 64%<div class="ds-pvbar-track"><div class="ds-pvbar-fill pv-acc" style="width:64%"></div></div></div>
                                    <div style="margin-top:5px;font-size:9.5px">RAM 4.8 / 8 GiB<div class="ds-pvbar-track"><div class="ds-pvbar-fill pv-acc" style="width:60%"></div></div></div>
                                </div>
                            </div>
                        </div>

                        <div id="pvConPane" style="display:none;flex:1;flex-direction:column;gap:9px">
                            <div style="display:flex;gap:6px">
                                <span style="padding:4px 12px;border-radius:99px;background:#16a34a;font-size:10.5px;font-weight:700">Start</span>
                                <span style="padding:4px 12px;border-radius:99px;background:#475569;font-size:10.5px;font-weight:700">Restart</span>
                                <span style="padding:4px 12px;border-radius:99px;background:#dc2626;font-size:10.5px;font-weight:700">Stop</span>
                            </div>
                            <div class="ds-pvcon" id="pvConBox">
                                <div style="opacity:.85">[Daemon]: Starting Paper 1.21.4...<br>[Server/INFO]: Done (2.1s)! For help, type "help"</div>
                                <div style="padding:6px 9px;border-radius:6px;background:rgba(255,255,255,.06);opacity:.7">&raquo; Type a command...</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="pvLogin" style="display:none;position:relative;z-index:1;width:100%;height:100%;align-items:center;justify-content:center;padding:18px">
                    <div id="pvLoginBox" style="display:flex;width:100%;height:100%;align-items:center;justify-content:center;gap:14px">
                        <div id="pvLoginArt" style="display:none;flex:1;height:100%;border-radius:12px;background-size:cover;background-position:center;padding:18px;flex-direction:column;justify-content:flex-end">
                            <div style="font-size:16px;font-weight:800;text-shadow:0 2px 10px #000" id="pvLwTitle">{{ $cfg['login_welcome_title'] }}</div>
                            <div style="font-size:11px;opacity:.9;text-shadow:0 2px 8px #000" id="pvLwText">{{ $cfg['login_welcome_text'] }}</div>
                        </div>
                        <div id="pvLoginCard" class="pv-surf" style="width:240px;padding:18px;border:1px solid rgba(255,255,255,.12)">
                            <div style="font-weight:800;font-size:14px;margin-bottom:12px" id="pvLoginName">{{ $cfg['panel_name'] }}</div>
                            <div style="height:28px;border-radius:7px;background:rgba(0,0,0,.35);margin-bottom:8px"></div>
                            <div style="height:28px;border-radius:7px;background:rgba(0,0,0,.35);margin-bottom:12px"></div>
                            <div class="pv-acc" style="height:30px;border-radius:8px;text-align:center;line-height:30px;font-size:11.5px;font-weight:700;color:#fff">Sign In</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</form>

<script>
(function(){
    var CSRF = '{{ csrf_token() }}';
    var UPLOAD_URL = '{{ route("admin.draco.upload") }}';
    var CLEAR_URL  = '{{ route("admin.draco.media.clear") }}';

    var PRESETS = {
        emerald:  {accent_primary:'#10b981',accent_secondary:'#06b6d4',bg_color:'#060d0c',sidebar_color:'#0a1514',card_color:'#10211f',console_color:'#040a09'},
        cyan:     {accent_primary:'#06b6d4',accent_secondary:'#3b82f6',bg_color:'#060b14',sidebar_color:'#0a1222',card_color:'#111c33',console_color:'#040810'},
        crimson:  {accent_primary:'#ef4444',accent_secondary:'#f97316',bg_color:'#0c0709',sidebar_color:'#150b0e',card_color:'#1f1116',console_color:'#080406'},
        violet:   {accent_primary:'#7c3aed',accent_secondary:'#3b82f6',bg_color:'#090b16',sidebar_color:'#0e1124',card_color:'#161a33',console_color:'#060812'},
        obsidian: {accent_primary:'#f59e0b',accent_secondary:'#ea580c',bg_color:'#0b0a09',sidebar_color:'#141210',card_color:'#1e1b18',console_color:'#080706'}
    };
    var ANN_STYLES = {
        info:        {bg:'rgba(59,130,246,.18)',  border:'#3b82f6'},
        maintenance: {bg:'rgba(245,158,11,.18)',  border:'#f59e0b'},
        warning:     {bg:'rgba(239,68,68,.18)',   border:'#ef4444'},
        promo:       {bg:'rgba(16,185,129,.18)',  border:'#10b981'}
    };

    window.dracoPreset = function(name){
        var p = PRESETS[name]; if(!p) return;
        Object.keys(p).forEach(function(k){
            var el = document.getElementById('f_' + k);
            if(el){ el.value = p[k]; if(el.nextElementSibling) el.nextElementSibling.textContent = p[k]; }
        });
        renderPreview();
    };

    function hexRgb(h){
        h = (h || '#10211f').replace('#','');
        return [parseInt(h.substr(0,2),16)||16, parseInt(h.substr(2,2),16)||33, parseInt(h.substr(4,2),16)||31].join(',');
    }

    // 4-Tab switching
    document.querySelectorAll('.ds-tab').forEach(function(btn){
        btn.addEventListener('click', function(){
            document.querySelectorAll('.ds-tab').forEach(function(x){ x.classList.remove('active'); });
            document.querySelectorAll('.ds-pane').forEach(function(x){ x.classList.remove('active'); });
            btn.classList.add('active');
            document.getElementById('pane-' + btn.dataset.tab).classList.add('active');
        });
    });

    // Preview mode tabs
    var pmode = 'dashboard';
    function setPm(m){
        pmode = m;
        document.querySelectorAll('.ds-ptab').forEach(function(b){ b.classList.toggle('active', b.dataset.pm === m); });
        document.getElementById('pvApp').style.display = m === 'login' ? 'none' : 'flex';
        document.getElementById('pvLogin').style.display = m === 'login' ? 'flex' : 'none';
        document.getElementById('pvDashPane').style.display = m === 'dashboard' ? 'flex' : 'none';
        document.getElementById('pvConPane').style.display = m === 'console' ? 'flex' : 'none';
        renderPreview();
    }
    document.querySelectorAll('.ds-ptab').forEach(function(b){ b.addEventListener('click', function(){ setPm(b.dataset.pm); }); });

    // Login layout radio cards
    document.querySelectorAll('.ds-lcard input').forEach(function(r){
        r.addEventListener('change', function(){
            document.querySelectorAll('.ds-lcard').forEach(function(c){ c.classList.remove('selected'); });
            r.closest('.ds-lcard').classList.add('selected');
            setPm('login');
        });
    });

    // Drag-and-drop & Browse Media Uploader
    function setThumb(slot, url){
        var th = document.getElementById('thumb_' + slot);
        if(!th) return;
        th.innerHTML = url ? '<img src="' + url.replace(/"/g,'&quot;') + '" alt="">' : '<span>Empty</span>';
    }

    async function uploadFile(slot, file){
        var st = document.getElementById('st_' + slot);
        st.style.color = '#94a3b8';
        st.textContent = 'Uploading ' + file.name + '...';
        var fd = new FormData();
        fd.append('slot', slot);
        fd.append('file', file);
        try {
            var res = await fetch(UPLOAD_URL, {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json'},
                body: fd,
                credentials: 'same-origin'
            });
            var data = await res.json().catch(function(){ return {}; });
            if(!res.ok) throw new Error(data.error || ('Upload failed (HTTP ' + res.status + ')'));
            document.getElementById('f_' + slot).value = data.url;
            setThumb(slot, data.url);
            st.style.color = '#6ee7b7';
            st.textContent = data.message || 'Uploaded!';
            renderPreview();
        } catch(err) {
            st.style.color = '#fca5a5';
            st.textContent = err.message;
        }
    }

    document.querySelectorAll('.ds-drop').forEach(function(zone){
        var slot = zone.dataset.slot;
        zone.addEventListener('dragover', function(e){ e.preventDefault(); zone.classList.add('dragover'); });
        zone.addEventListener('dragleave', function(){ zone.classList.remove('dragover'); });
        zone.addEventListener('drop', function(e){
            e.preventDefault();
            zone.classList.remove('dragover');
            if(e.dataTransfer.files && e.dataTransfer.files[0]) uploadFile(slot, e.dataTransfer.files[0]);
        });
    });

    document.querySelectorAll('[data-file-slot]').forEach(function(inp){
        inp.addEventListener('change', function(){
            if(inp.files && inp.files[0]) uploadFile(inp.dataset.fileSlot, inp.files[0]);
            inp.value = '';
        });
    });

    document.querySelectorAll('[data-clear-slot]').forEach(function(btn){
        btn.addEventListener('click', async function(){
            var slot = btn.dataset.clearSlot;
            var st = document.getElementById('st_' + slot);
            st.style.color = '#94a3b8';
            st.textContent = 'Clearing...';
            try {
                var res = await fetch(CLEAR_URL, {
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({slot: slot}),
                    credentials: 'same-origin'
                });
                if(!res.ok) throw new Error('Clear failed');
                document.getElementById('f_' + slot).value = '';
                setThumb(slot, '');
                st.style.color = '#6ee7b7';
                st.textContent = 'Cleared.';
                renderPreview();
            } catch(err) {
                st.style.color = '#fca5a5';
                st.textContent = err.message;
            }
        });
    });

    // Live Mini-Preview Engine
    function renderPreview(){
        var font = document.getElementById('f_font_family').value;
        var pBg  = document.getElementById('f_panel_bg').value.trim();
        var lBg  = document.getElementById('f_login_bg').value.trim() || pBg;
        var logo = document.getElementById('f_logo_url').value.trim();
        var blur = document.getElementById('f_bg_blur').value;
        var dim  = document.getElementById('f_bg_dim').value / 100;
        var op   = document.getElementById('f_card_opacity').value / 100;
        var rad  = document.getElementById('f_border_radius').value + 'px';
        var glow = document.getElementById('f_hover_glow').checked;
        var a1   = document.getElementById('f_accent_primary').value;
        var a2   = document.getElementById('f_accent_secondary').value;
        var bgC  = document.getElementById('f_bg_color').value;
        var sC   = document.getElementById('f_sidebar_color').value;
        var cC   = document.getElementById('f_card_color').value;
        var conC = document.getElementById('f_console_color').value;
        var tC   = document.getElementById('f_text_color').value;
        var pNam = document.getElementById('f_panel_name').value || 'Draco Panel';
        var lay  = (document.querySelector('input[name="login_layout"]:checked') || {value:'2'}).value;
        var dVw  = document.getElementById('f_dashboard_view').value;
        var wBan = document.getElementById('f_welcome_banner').checked;
        var annOn  = document.getElementById('f_announcement_enabled').checked;
        var annSt  = ANN_STYLES[document.getElementById('f_announcement_style').value] || ANN_STYLES.info;
        var annTxt = document.getElementById('f_announcement_text').value;
        var annBtn = document.getElementById('f_announcement_link_text').value;

        document.getElementById('v_blur').textContent = blur + 'px';
        document.getElementById('v_dim').textContent  = Math.round(dim * 100) + '%';
        document.getElementById('v_op').textContent   = Math.round(op * 100) + '%';
        document.getElementById('v_rad').textContent  = rad;

        var st = document.getElementById('pvStage');
        st.style.fontFamily = "'" + font + "', system-ui, sans-serif";
        st.style.backgroundColor = bgC;
        st.style.color = tC;
        var curBg = pmode === 'login' ? lBg : pBg;
        st.style.backgroundImage = curBg
            ? "url('" + curBg + "')"
            : 'radial-gradient(circle at 15% 15%, rgba(' + hexRgb(a1) + ', .26), transparent 45%), radial-gradient(circle at 85% 85%, rgba(' + hexRgb(a2) + ', .20), transparent 45%)';
        document.getElementById('pvDim').style.background = curBg ? 'rgba(5,7,14,' + dim + ')' : 'transparent';

        var side = document.getElementById('pvSide');
        side.style.background = 'rgba(' + hexRgb(sC) + ',' + op + ')';
        side.style.backdropFilter = 'blur(' + blur + 'px)';

        var act = document.getElementById('pvAct');
        act.style.background = 'linear-gradient(90deg, rgba(' + hexRgb(a1) + ',.32), transparent)';
        act.style.borderLeft = '2px solid ' + a1;

        var lBox = document.getElementById('pvLogo');
        lBox.style.background = 'linear-gradient(135deg,' + a1 + ',' + a2 + ')';
        lBox.innerHTML = logo ? '<img src="' + logo.replace(/"/g,'&quot;') + '" style="width:100%;height:100%;object-fit:cover">' : pNam.charAt(0).toUpperCase();
        document.getElementById('pvName').textContent = pNam;
        document.getElementById('pvLoginName').textContent = pNam;

        var ann = document.getElementById('pvAnn');
        ann.style.display = (annOn && annTxt) ? 'flex' : 'none';
        ann.style.background = annSt.bg;
        ann.style.borderLeftColor = annSt.border;
        ann.style.borderRadius = rad;
        document.getElementById('pvAnnTxt').textContent = annTxt;
        document.getElementById('pvAnnBtn').textContent = annBtn;

        document.getElementById('pvWelcome').style.display = wBan ? 'block' : 'none';
        document.getElementById('pvCards').classList.toggle('list-mode', dVw === 'list');

        var con = document.getElementById('pvConBox');
        con.style.background = 'rgba(' + hexRgb(conC) + ',' + Math.min(1, op + .12) + ')';
        con.style.borderRadius = rad;

        document.querySelectorAll('.pv-surf').forEach(function(el){
            el.style.background = 'rgba(' + hexRgb(cC) + ',' + op + ')';
            el.style.backdropFilter = 'blur(' + blur + 'px)';
            el.style.borderRadius = rad;
            el.style.boxShadow = glow ? '0 0 0 1px rgba(' + hexRgb(a1) + ',.25), 0 8px 24px rgba(' + hexRgb(a1) + ',.14)' : 'none';
        });
        document.querySelectorAll('.pv-acc').forEach(function(el){
            el.style.background = 'linear-gradient(135deg,' + a1 + ',' + a2 + ')';
        });

        // Login layout preview
        var lArt = document.getElementById('pvLoginArt');
        var lCard = document.getElementById('pvLoginCard');
        document.getElementById('pvLwTitle').textContent = document.getElementById('f_login_welcome_title').value || 'Welcome Back';
        document.getElementById('pvLwText').textContent  = document.getElementById('f_login_welcome_text').value || '';
        lArt.style.backgroundImage = lBg ? "linear-gradient(to top,rgba(0,0,0,.7),rgba(0,0,0,.15)),url('" + lBg + "')" : 'linear-gradient(135deg,' + a1 + ',' + a2 + ')';
        if(lay === '2'){
            lArt.style.display = 'flex';
            lCard.style.width = '230px';
            lCard.style.boxShadow = '';
        } else if(lay === '3'){
            lArt.style.display = 'none';
            lCard.style.width = '220px';
            lCard.style.boxShadow = '0 24px 60px rgba(0,0,0,.7)';
        } else {
            lArt.style.display = 'none';
            lCard.style.width = '270px';
        }
    }

    ['panel_bg','login_bg','logo_url','favicon_url'].forEach(function(slot){
        var inp = document.getElementById('f_' + slot);
        if(inp) inp.addEventListener('change', function(){ setThumb(slot, inp.value.trim()); renderPreview(); });
    });

    document.querySelectorAll('#dracoSuiteForm input, #dracoSuiteForm select, #dracoSuiteForm textarea').forEach(function(el){
        if(el.type === 'file') return;
        el.addEventListener('input', function(){
            if(el.type === 'color' && el.nextElementSibling) el.nextElementSibling.textContent = el.value;
            renderPreview();
        });
        el.addEventListener('change', renderPreview);
    });

    renderPreview();
})();
</script>
@endsection
<!-- END admin/index.blade.php -->
