(function () {
    const CFG = window.DRACO_CONFIG || {};

    function ensureToolStyles() {
        if (document.getElementById('draco-tools-css')) return;
        const st = document.createElement('style');
        st.id = 'draco-tools-css';
        st.textContent = `
.dt-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:12px}
.dt-field{padding:13px 14px;border-radius:var(--draco-radius,14px);background:rgba(var(--draco-card-rgb,16,33,31),var(--draco-opacity,.82));backdrop-filter:blur(var(--draco-blur,14px));border:1px solid rgba(255,255,255,.08);display:flex;flex-direction:column;gap:7px}
.dt-flbl{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12.5px;font-weight:700;color:#fff}
.dt-fsub{font-size:11px;color:var(--draco-muted);line-height:1.35}
.dt-in,.dt-sel{width:100%;padding:8px 11px;font-size:13px}
.dt-sw-row{display:flex;justify-content:space-between;align-items:center;gap:12px;cursor:pointer}
.dt-sw{position:relative;width:44px;height:24px;flex-shrink:0}
.dt-sw input{opacity:0;width:0;height:0;position:absolute}
.dt-sw-track{position:absolute;inset:0;border-radius:99px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.12);transition:background .18s ease}
.dt-sw-track::after{content:"";position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .18s ease}
.dt-sw input:checked + .dt-sw-track{background:var(--draco-accent,#10b981);border-color:transparent}
.dt-sw input:checked + .dt-sw-track::after{transform:translateX(20px)}
.dt-motd-pv{padding:9px 12px;border-radius:9px;background:rgba(4,8,12,.82);border:1px solid rgba(255,255,255,.08);font-family:'JetBrains Mono',monospace;font-size:12.5px;min-height:36px;line-height:1.45;word-break:break-word}
.dt-sticky-bar{position:sticky;bottom:14px;z-index:20;margin-top:16px;padding:12px 16px;border-radius:var(--draco-radius,14px);background:rgba(var(--draco-sidebar-rgb,10,21,20),.95);backdrop-filter:blur(16px);border:1px solid rgba(var(--draco-accent-rgb,16,185,129),.42);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;box-shadow:0 16px 40px rgba(0,0,0,.55)}

/* Statistics Graphs */
.dt-stat-top{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-bottom:16px}
.dt-kpi{padding:14px 16px;border-radius:var(--draco-radius,14px);background:rgba(var(--draco-card-rgb,16,33,31),var(--draco-opacity,.82));backdrop-filter:blur(var(--draco-blur,14px));border:1px solid rgba(255,255,255,.08)}
.dt-kpi-lbl{font-size:11.5px;color:var(--draco-muted);font-weight:600}
.dt-kpi-val{font-size:20px;font-weight:800;color:#fff;margin-top:4px;font-family:'JetBrains Mono',monospace}
.dt-kpi-sub{font-size:11px;color:var(--draco-muted);margin-top:3px}
.dt-chart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
@media(max-width:920px){.dt-chart-grid{grid-template-columns:1fr}}
.dt-chart-card{padding:16px;border-radius:var(--draco-radius,14px);background:rgba(var(--draco-card-rgb,16,33,31),var(--draco-opacity,.82));backdrop-filter:blur(var(--draco-blur,14px));border:1px solid rgba(255,255,255,.09);display:flex;flex-direction:column;gap:10px}
.dt-chart-hd{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.dt-chart-title{font-size:14px;font-weight:700;color:#fff}
.dt-chart-now{font-size:15px;font-weight:800;color:#fff;font-family:'JetBrains Mono',monospace;text-align:right}
.dt-chart-svg{width:100%;height:155px;display:block;border-radius:10px;background:rgba(4,8,12,.45);border:1px solid rgba(255,255,255,.06)}
.dt-chart-ft{display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:11.5px;color:var(--draco-muted)}
        `;
        document.head.appendChild(st);
    }

    function boot() {
        const API = window.DRACO_API;
        if (!API) { setTimeout(boot, 120); return; }
        ensureToolStyles();

        const { esc, fmtBytes, fetch: apiFetch, toast, openPanel, closePanel, registerAddon } = API;

        // ==================== MINECRAFT MOTD PREVIEW HELPER ====================
        const MC_COLORS = {
            '0': '#000000', '1': '#0000aa', '2': '#00aa00', '3': '#00aaaa',
            '4': '#aa0000', '5': '#aa00aa', '6': '#ffaa00', '7': '#aaaaaa',
            '8': '#555555', '9': '#5555ff', 'a': '#55ff55', 'b': '#55ffff',
            'c': '#ff5555', 'd': '#ff55ff', 'e': '#ffff55', 'f': '#ffffff',
        };
        function renderMotd(raw) {
            const txt = String(raw || '').replace(/\\u00a7/gi, '§').replace(/\\n/g, '\n');
            let html = '', color = '#e5e7eb', bold = false, italic = false, under = false, strike = false;
            let buf = '';
            const flush = () => {
                if (!buf) return;
                const deco = [under ? 'underline' : '', strike ? 'line-through' : ''].filter(Boolean).join(' ') || 'none';
                html += `<span style="color:${color};font-weight:${bold ? 700 : 400};font-style:${italic ? 'italic' : 'normal'};text-decoration:${deco}">${esc(buf).replace(/\n/g, '<br>')}</span>`;
                buf = '';
            };
            for (let i = 0; i < txt.length; i++) {
                const ch = txt[i];
                if ((ch === '§' || ch === '&') && i + 1 < txt.length) {
                    const code = txt[i + 1].toLowerCase();
                    if (MC_COLORS[code]) { flush(); color = MC_COLORS[code]; bold = italic = under = strike = false; i++; continue; }
                    if (code === 'l') { flush(); bold = true; i++; continue; }
                    if (code === 'o') { flush(); italic = true; i++; continue; }
                    if (code === 'n') { flush(); under = true; i++; continue; }
                    if (code === 'm') { flush(); strike = true; i++; continue; }
                    if (code === 'r') { flush(); color = '#e5e7eb'; bold = italic = under = strike = false; i++; continue; }
                }
                buf += ch;
            }
            flush();
            return html || '<span style="opacity:.45">Empty MOTD</span>';
        }

        // ==================== VISUAL SERVER.PROPERTIES EDITOR ====================
        const CORE_FIELDS = [
            { key: 'motd',                 label: 'Server MOTD',           type: 'motd',   desc: 'Message shown in the Minecraft multiplayer server list (supports § / & colors).', full: true },
            { key: 'online-mode',          label: 'Online Mode',           type: 'bool',   desc: 'ON = Official Mojang accounts only. OFF = Cracked / offline players allowed.' },
            { key: 'max-players',          label: 'Max Players',           type: 'number', min: 1, max: 10000, desc: 'Maximum concurrent players allowed.' },
            { key: 'difficulty',           label: 'Difficulty',            type: 'select', options: ['peaceful', 'easy', 'normal', 'hard'], desc: 'World combat & hunger difficulty.' },
            { key: 'gamemode',             label: 'Default Gamemode',      type: 'select', options: ['survival', 'creative', 'adventure', 'spectator'], desc: 'Gamemode assigned to new players.' },
            { key: 'pvp',                  label: 'PvP Combat',            type: 'bool',   desc: 'Allow players to damage each other.' },
            { key: 'white-list',           label: 'Whitelist',             type: 'bool',   desc: 'Restrict access to whitelisted players only.' },
            { key: 'enforce-whitelist',    label: 'Enforce Whitelist',     type: 'bool',   desc: 'Kick non-whitelisted players on whitelist reload.' },
            { key: 'allow-flight',         label: 'Allow Flight',          type: 'bool',   desc: 'Prevent flight kicks (useful for modded servers).' },
            { key: 'enable-command-block', label: 'Command Blocks',        type: 'bool',   desc: 'Enable Redstone command blocks.' },
            { key: 'hardcore',             label: 'Hardcore Mode',         type: 'bool',   desc: 'Switch players to Spectator upon death.' },
            { key: 'force-gamemode',       label: 'Force Gamemode',        type: 'bool',   desc: 'Reset players to default gamemode on join.' },
            { key: 'allow-nether',         label: 'Allow Nether',          type: 'bool',   desc: 'Enable Nether portals and dimension.' },
            { key: 'view-distance',        label: 'View Distance',         type: 'number', min: 2, max: 32, desc: 'Chunk render radius sent to clients (8–12 recommended).' },
            { key: 'simulation-distance',  label: 'Simulation Distance',   type: 'number', min: 3, max: 32, desc: 'Active entity/redstone tick radius (6–10 recommended).' },
            { key: 'spawn-protection',     label: 'Spawn Protection',      type: 'number', min: 0, max: 256, desc: 'Protected radius around world spawn (0 = disabled).' },
            { key: 'spawn-monsters',       label: 'Spawn Monsters',        type: 'bool',   desc: 'Allow hostile mobs to spawn.' },
            { key: 'spawn-animals',        label: 'Spawn Animals',         type: 'bool',   desc: 'Allow passive animals to spawn.' },
            { key: 'spawn-npcs',           label: 'Spawn Villagers (NPCs)',type: 'bool',   desc: 'Allow villagers to spawn.' },
            { key: 'level-name',           label: 'World Folder Name',     type: 'text',   desc: 'Directory name of the main world (default: world).' },
            { key: 'level-seed',           label: 'World Seed',            type: 'text',   desc: 'Custom seed for generating a fresh world.' },
        ];
        const CORE_KEY_SET = new Set(CORE_FIELDS.map(f => f.key));

        async function openProperties(serverId) {
            const root = openPanel('properties');
            let state = {};
            let dirty = false;
            let activeTab = 'core';

            root.innerHTML = `
                <div class="da-head">
                    <div>
                        <h2 class="da-h1">Server Properties</h2>
                        <p class="da-sub">Visual editor for <code>/server.properties</code> — preserves comments &amp; modded keys.</p>
                    </div>
                    <div class="da-tabs">
                        <button type="button" class="da-tab active" data-ptab="core">Core Settings</button>
                        <button type="button" class="da-tab" data-ptab="all">All Properties</button>
                        <button type="button" class="da-tab" id="prReload">↻ Reload</button>
                        <button type="button" class="da-tab" id="prBack">← Console</button>
                    </div>
                </div>
                <div id="prBody"><div class="da-empty">Reading /server.properties...</div></div>
            `;

            document.getElementById('prBack').addEventListener('click', closePanel);
            document.getElementById('prReload').addEventListener('click', loadProps);

            root.querySelectorAll('[data-ptab]').forEach(btn => {
                btn.addEventListener('click', () => {
                    activeTab = btn.dataset.ptab;
                    root.querySelectorAll('[data-ptab]').forEach(b => b.classList.toggle('active', b === btn));
                    renderEditor();
                });
            });

            async function loadProps() {
                const body = document.getElementById('prBody');
                body.innerHTML = '<div class="da-empty">Reading /server.properties...</div>';
                try {
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/properties`);
                    if (!data.exists) {
                        body.innerHTML = `
                            <div class="da-empty">
                                <div style="font-size:15px;font-weight:700;color:#fff;margin-bottom:6px">server.properties not found</div>
                                <p style="margin:0 0 14px;font-size:12.5px">Start your Minecraft server once to generate it, or create a clean default file now.</p>
                                <button type="button" class="da-btn" id="prCreateDef">Create Default server.properties</button>
                            </div>
                        `;
                        document.getElementById('prCreateDef').addEventListener('click', async function () {
                            this.disabled = true;
                            this.textContent = 'Creating...';
                            try {
                                const res = await apiFetch(`/api/client/servers/${serverId}/draco/properties`, {
                                    method: 'POST',
                                    body: JSON.stringify({ create_default: true }),
                                });
                                toast(res.message || 'Created!');
                                state = res.properties || {};
                                dirty = false;
                                renderEditor();
                            } catch (err) {
                                toast(err.message, true);
                                this.disabled = false;
                                this.textContent = 'Create Default server.properties';
                            }
                        });
                        return;
                    }
                    state = Object.assign({}, data.properties || {});
                    dirty = false;
                    renderEditor();
                } catch (err) {
                    body.innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }

            function markDirty() {
                dirty = true;
                const badge = document.getElementById('prDirtyText');
                if (badge) {
                    badge.textContent = 'Unsaved changes — click Save to write server.properties.';
                    badge.style.color = '#fcd34d';
                }
            }

            function renderEditor() {
                const body = document.getElementById('prBody');
                if (!body) return;

                let contentHtml = '';
                if (activeTab === 'core') {
                    contentHtml = `<div class="dt-grid">${CORE_FIELDS.map(f => {
                        const val = state[f.key] !== undefined ? String(state[f.key]) : '';
                        if (f.type === 'motd') {
                            return `
                                <div class="dt-field" style="grid-column:1/-1">
                                    <div class="dt-flbl"><span>${esc(f.label)}</span><code style="font-size:11px;opacity:.65">${esc(f.key)}</code></div>
                                    <input type="text" class="dt-in pr-inp" data-pkey="${esc(f.key)}" value="${esc(val)}" placeholder="A Minecraft Server">
                                    <div class="dt-motd-pv" id="prMotdPreview">${renderMotd(val)}</div>
                                    <div class="dt-fsub">${esc(f.desc)}</div>
                                </div>
                            `;
                        }
                        if (f.type === 'bool') {
                            const checked = val.toLowerCase() === 'true';
                            return `
                                <div class="dt-field">
                                    <label class="dt-sw-row">
                                        <div>
                                            <div class="dt-flbl" style="margin:0">${esc(f.label)}</div>
                                            <div class="dt-fsub" style="margin-top:3px">${esc(f.desc)}</div>
                                        </div>
                                        <span class="dt-sw">
                                            <input type="checkbox" class="pr-bool" data-pkey="${esc(f.key)}" ${checked ? 'checked' : ''}>
                                            <span class="dt-sw-track"></span>
                                        </span>
                                    </label>
                                </div>
                            `;
                        }
                        if (f.type === 'select') {
                            const opts = f.options.includes(val) || val === '' ? f.options : [val, ...f.options];
                            return `
                                <div class="dt-field">
                                    <div class="dt-flbl"><span>${esc(f.label)}</span><code style="font-size:11px;opacity:.65">${esc(f.key)}</code></div>
                                    <select class="dt-sel pr-inp" data-pkey="${esc(f.key)}">
                                        ${opts.map(o => `<option value="${esc(o)}" ${val === o ? 'selected' : ''}>${esc(o)}</option>`).join('')}
                                    </select>
                                    <div class="dt-fsub">${esc(f.desc)}</div>
                                </div>
                            `;
                        }
                        return `
                            <div class="dt-field">
                                <div class="dt-flbl"><span>${esc(f.label)}</span><code style="font-size:11px;opacity:.65">${esc(f.key)}</code></div>
                                <input type="${f.type === 'number' ? 'number' : 'text'}" class="dt-in pr-inp" data-pkey="${esc(f.key)}" value="${esc(val)}" ${f.min !== undefined ? `min="${f.min}"` : ''} ${f.max !== undefined ? `max="${f.max}"` : ''}>
                                <div class="dt-fsub">${esc(f.desc)}</div>
                            </div>
                        `;
                    }).join('')}</div>`;
                } else {
                    const allKeys = Object.keys(state).sort((a, b) => a.localeCompare(b));
                    contentHtml = `
                        <div class="da-bar" style="margin-bottom:12px">
                            <input type="text" id="prFilter" placeholder="Filter all ${allKeys.length} properties (e.g. spawn, rcon, resource-pack, query)...">
                        </div>
                        <div class="dt-grid" id="prAllGrid">
                            ${allKeys.map(k => {
                                const v = String(state[k] ?? '');
                                const low = v.toLowerCase();
                                const isBool = low === 'true' || low === 'false';
                                return `
                                    <div class="dt-field pr-all-item" data-search="${esc(k.toLowerCase())}">
                                        ${isBool ? `
                                            <label class="dt-sw-row">
                                                <span style="font-size:12.5px;font-weight:700;color:#fff;word-break:break-all">${esc(k)}</span>
                                                <span class="dt-sw">
                                                    <input type="checkbox" class="pr-bool" data-pkey="${esc(k)}" ${low === 'true' ? 'checked' : ''}>
                                                    <span class="dt-sw-track"></span>
                                                </span>
                                            </label>
                                        ` : `
                                            <div class="dt-flbl"><span style="word-break:break-all">${esc(k)}</span>${CORE_KEY_SET.has(k) ? '<span class="da-pill" style="font-size:9.5px;padding:2px 6px">Core</span>' : ''}</div>
                                            <input type="text" class="dt-in pr-inp" data-pkey="${esc(k)}" value="${esc(v)}">
                                        `}
                                    </div>
                                `;
                            }).join('')}
                        </div>
                    `;
                }

                body.innerHTML = contentHtml + `
                    <div class="dt-sticky-bar">
                        <span id="prDirtyText" style="font-size:12.5px;color:${dirty ? '#fcd34d' : 'var(--draco-muted)'}">
                            ${dirty ? 'Unsaved changes — click Save to write server.properties.' : 'All changes synced with server.properties.'}
                        </span>
                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                            <button type="button" class="da-btn" id="prSaveBtn">Save Properties</button>
                            <button type="button" class="da-btn da-btn-ghost" id="prSaveRestartBtn">Save &amp; Restart</button>
                        </div>
                    </div>
                `;

                body.querySelectorAll('.pr-inp').forEach(el => {
                    el.addEventListener('input', () => {
                        const k = el.dataset.pkey;
                        state[k] = el.value;
                        if (k === 'motd') {
                            const pv = document.getElementById('prMotdPreview');
                            if (pv) pv.innerHTML = renderMotd(el.value);
                        }
                        markDirty();
                    });
                });

                body.querySelectorAll('.pr-bool').forEach(el => {
                    el.addEventListener('change', () => {
                        state[el.dataset.pkey] = el.checked ? 'true' : 'false';
                        markDirty();
                    });
                });

                const filter = document.getElementById('prFilter');
                if (filter) {
                    filter.addEventListener('input', () => {
                        const q = filter.value.trim().toLowerCase();
                        body.querySelectorAll('.pr-all-item').forEach(item => {
                            item.style.display = (!q || item.dataset.search.includes(q)) ? '' : 'none';
                        });
                    });
                }

                async function saveNow(andRestart) {
                    const b1 = document.getElementById('prSaveBtn');
                    const b2 = document.getElementById('prSaveRestartBtn');
                    b1.disabled = true; b2.disabled = true;
                    b1.textContent = 'Saving...';
                    try {
                        const res = await apiFetch(`/api/client/servers/${serverId}/draco/properties`, {
                            method: 'POST',
                            body: JSON.stringify({ properties: state }),
                        });
                        state = Object.assign({}, res.properties || state);
                        dirty = false;
                        if (andRestart) {
                            await apiFetch(`/api/client/servers/${serverId}/power`, {
                                method: 'POST',
                                body: JSON.stringify({ signal: 'restart' }),
                            });
                            toast('Saved server.properties & sent Restart signal!');
                        } else {
                            toast(res.message || 'Saved server.properties!');
                        }
                        renderEditor();
                    } catch (err) {
                        toast(err.message, true);
                        b1.disabled = false; b2.disabled = false;
                        b1.textContent = 'Save Properties';
                    }
                }

                document.getElementById('prSaveBtn').addEventListener('click', () => saveNow(false));
                document.getElementById('prSaveRestartBtn').addEventListener('click', () => saveNow(true));
            }

            loadProps();
        }

        // ==================== LIVE STATISTICS & RESOURCE GRAPHS ====================
        function fmtUptime(ms) {
            let sec = Math.max(0, Math.floor((Number(ms) || 0) / 1000));
            const d = Math.floor(sec / 86400); sec %= 86400;
            const h = Math.floor(sec / 3600);  sec %= 3600;
            const m = Math.floor(sec / 60);    sec %= 60;
            const parts = [];
            if (d) parts.push(d + 'd');
            if (h || d) parts.push(h + 'h');
            parts.push(m + 'm', sec + 's');
            return parts.join(' ');
        }

        function buildSvgChart(series, maxY, strokeColor, gradId, secondarySeries, secondaryColor) {
            const W = 520, H = 155, padT = 12, padB = 10;
            const innerH = H - padT - padB;
            const count = Math.max(2, series.length);
            const safeMax = Math.max(maxY || 1, 1);

            const toPoints = arr => arr.map((val, idx) => {
                const x = arr.length <= 1 ? W : ((idx / (count - 1)) * W);
                const ratio = Math.max(0, Math.min(1, (Number(val) || 0) / safeMax));
                const y = padT + innerH - (ratio * innerH);
                return [x.toFixed(1), y.toFixed(1)];
            });

            const pts = toPoints(series.length ? series : [0, 0]);
            const lineD = pts.map((p, i) => (i === 0 ? 'M' : 'L') + p[0] + ',' + p[1]).join(' ');
            const areaD = lineD + ` L${pts[pts.length - 1][0]},${H} L${pts[0][0]},${H} Z`;

            let secHtml = '';
            if (Array.isArray(secondarySeries) && secondarySeries.length) {
                const pts2 = toPoints(secondarySeries);
                const line2 = pts2.map((p, i) => (i === 0 ? 'M' : 'L') + p[0] + ',' + p[1]).join(' ');
                secHtml = `<path d="${line2}" fill="none" stroke="${secondaryColor}" stroke-width="2" stroke-dasharray="4 3" stroke-linejoin="round" stroke-linecap="round"/>`;
            }

            return `
                <svg class="dt-chart-svg" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="${gradId}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="${strokeColor}" stop-opacity="0.38"/>
                            <stop offset="100%" stop-color="${strokeColor}" stop-opacity="0.02"/>
                        </linearGradient>
                    </defs>
                    <line x1="0" y1="${(padT + innerH * 0.25).toFixed(1)}" x2="${W}" y2="${(padT + innerH * 0.25).toFixed(1)}" stroke="rgba(255,255,255,0.06)" stroke-width="1"/>
                    <line x1="0" y1="${(padT + innerH * 0.5).toFixed(1)}"  x2="${W}" y2="${(padT + innerH * 0.5).toFixed(1)}"  stroke="rgba(255,255,255,0.06)" stroke-width="1"/>
                    <line x1="0" y1="${(padT + innerH * 0.75).toFixed(1)}" x2="${W}" y2="${(padT + innerH * 0.75).toFixed(1)}" stroke="rgba(255,255,255,0.06)" stroke-width="1"/>
                    <path d="${areaD}" fill="url(#${gradId})"/>
                    <path d="${lineD}" fill="none" stroke="${strokeColor}" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>
                    ${secHtml}
                </svg>
            `;
        }

        async function openStatistics(serverId) {
            const root = openPanel('statistics');
            const MAX_POINTS = 60;
            let pollMs = 2000;
            let paused = false;
            let timer = null;
            let limits = { cpu: 100, memory: 0, disk: 0 };
            let prevNet = null;

            const hist = {
                cpu: [],
                mem: [],
                disk: [],
                rxRate: [],
                txRate: [],
                peakCpu: 0,
                peakMem: 0,
                lastState: 'offline',
                lastUptime: 0,
                totalRx: 0,
                totalTx: 0,
            };

            root.innerHTML = `
                <div class="da-head">
                    <div>
                        <h2 class="da-h1">Live Statistics</h2>
                        <p class="da-sub">Real-time CPU, Memory, Network throughput, and Disk telemetry.</p>
                    </div>
                    <div class="da-tabs">
                        <select id="stInterval" style="padding:7px 10px;font-size:12px">
                            <option value="2000">Poll: 2s</option>
                            <option value="5000">Poll: 5s</option>
                        </select>
                        <button type="button" class="da-tab" id="stPause">Pause</button>
                        <button type="button" class="da-tab" id="stClear">Clear</button>
                        <button type="button" class="da-tab" id="stBack">← Console</button>
                    </div>
                </div>
                <div id="stBody"><div class="da-empty">Connecting to Wings telemetry...</div></div>
            `;

            const stopPolling = () => { if (timer) { clearInterval(timer); timer = null; } };
            window.DRACO_ON_PANEL_CLOSE = stopPolling;

            document.getElementById('stBack').addEventListener('click', closePanel);
            document.getElementById('stPause').addEventListener('click', function () {
                paused = !paused;
                this.textContent = paused ? 'Resume' : 'Pause';
                this.classList.toggle('active', paused);
            });
            document.getElementById('stClear').addEventListener('click', () => {
                hist.cpu = []; hist.mem = []; hist.disk = []; hist.rxRate = []; hist.txRate = [];
                hist.peakCpu = 0; hist.peakMem = 0; prevNet = null;
                renderStats();
            });
            document.getElementById('stInterval').addEventListener('change', function () {
                pollMs = Number(this.value) || 2000;
                stopPolling();
                timer = setInterval(sampleOnce, pollMs);
            });

            try {
                const srvRes = await apiFetch(`/api/client/servers/${serverId}`);
                const lim = srvRes.attributes?.limits || {};
                limits = {
                    cpu: Number(lim.cpu || 0),
                    memory: Number(lim.memory || 0) * 1048576,
                    disk: Number(lim.disk || 0) * 1048576,
                };
            } catch (e) {
                // Continue with auto-scaled graphs even if limits fetch fails
            }

            async function sampleOnce() {
                if (paused || window.DRACO_ACTIVE_ADDON !== 'statistics') return;
                try {
                    const res = await apiFetch(`/api/client/servers/${serverId}/resources`);
                    const attr = res.attributes || {};
                    const cur = attr.resources || {};
                    const now = Date.now();

                    const cpu = Number(cur.cpu_absolute || 0);
                    const mem = Number(cur.memory_bytes || 0);
                    const disk = Number(cur.disk_bytes || 0);
                    const rx = Number(cur.network_rx_bytes || 0);
                    const tx = Number(cur.network_tx_bytes || 0);

                    let rxRate = 0, txRate = 0;
                    if (prevNet) {
                        const dt = Math.max(0.5, (now - prevNet.t) / 1000);
                        rxRate = Math.max(0, (rx - prevNet.rx) / dt);
                        txRate = Math.max(0, (tx - prevNet.tx) / dt);
                    }
                    prevNet = { t: now, rx, tx };

                    hist.lastState = String(attr.current_state || 'offline').toLowerCase();
                    hist.lastUptime = Number(cur.uptime || 0);
                    hist.totalRx = rx;
                    hist.totalTx = tx;
                    if (cpu > hist.peakCpu) hist.peakCpu = cpu;
                    if (mem > hist.peakMem) hist.peakMem = mem;

                    const push = (arr, v) => { arr.push(v); if (arr.length > MAX_POINTS) arr.shift(); };
                    push(hist.cpu, cpu);
                    push(hist.mem, mem);
                    push(hist.disk, disk);
                    push(hist.rxRate, rxRate);
                    push(hist.txRate, txRate);

                    renderStats();
                } catch (err) {
                    if (!hist.cpu.length) {
                        const b = document.getElementById('stBody');
                        if (b) b.innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                    }
                }
            }

            function avg(arr) {
                if (!arr.length) return 0;
                return arr.reduce((a, b) => a + b, 0) / arr.length;
            }

            function renderStats() {
                const body = document.getElementById('stBody');
                if (!body || window.DRACO_ACTIVE_ADDON !== 'statistics') return;

                const curCpu = hist.cpu[hist.cpu.length - 1] || 0;
                const curMem = hist.mem[hist.mem.length - 1] || 0;
                const curDisk = hist.disk[hist.disk.length - 1] || 0;
                const curRx = hist.rxRate[hist.rxRate.length - 1] || 0;
                const curTx = hist.txRate[hist.txRate.length - 1] || 0;

                const cpuMaxY = limits.cpu > 0 ? Math.max(limits.cpu, hist.peakCpu) : Math.max(100, hist.peakCpu * 1.25);
                const memMaxY = limits.memory > 0 ? Math.max(limits.memory, hist.peakMem) : Math.max(1048576, hist.peakMem * 1.25);
                const diskMaxY = limits.disk > 0 ? Math.max(limits.disk, curDisk) : Math.max(1048576, curDisk * 1.25);
                const netMaxY = Math.max(10240, ...hist.rxRate, ...hist.txRate) * 1.2;

                const stCls = hist.lastState === 'running' ? 'da-pill-online' : (hist.lastState === 'starting' ? 'da-pill-starting' : 'da-pill-offline');
                const stTxt = hist.lastState === 'running' ? 'Online' : (hist.lastState === 'starting' ? 'Starting' : 'Offline');

                const acc1 = getComputedStyle(document.documentElement).getPropertyValue('--draco-accent').trim() || '#10b981';
                const acc2 = getComputedStyle(document.documentElement).getPropertyValue('--draco-accent-2').trim() || '#06b6d4';

                body.innerHTML = `
                    <div class="dt-stat-top">
                        <div class="dt-kpi">
                            <div class="dt-kpi-lbl">Server Status</div>
                            <div style="margin-top:8px"><span class="da-pill ${stCls}"><span class="da-dot-live"></span>${stTxt}</span></div>
                            <div class="dt-kpi-sub">Uptime: ${hist.lastState === 'running' ? fmtUptime(hist.lastUptime) : 'Offline'}</div>
                        </div>
                        <div class="dt-kpi">
                            <div class="dt-kpi-lbl">Session Peak CPU</div>
                            <div class="dt-kpi-val">${hist.peakCpu.toFixed(1)}%</div>
                            <div class="dt-kpi-sub">Avg: ${avg(hist.cpu).toFixed(1)}% • Limit: ${limits.cpu ? limits.cpu + '%' : 'Unlimited'}</div>
                        </div>
                        <div class="dt-kpi">
                            <div class="dt-kpi-lbl">Session Peak RAM</div>
                            <div class="dt-kpi-val">${fmtBytes(hist.peakMem)}</div>
                            <div class="dt-kpi-sub">Avg: ${fmtBytes(avg(hist.mem))} • Limit: ${limits.memory ? fmtBytes(limits.memory) : 'Unlimited'}</div>
                        </div>
                        <div class="dt-kpi">
                            <div class="dt-kpi-lbl">Total Network I/O</div>
                            <div class="dt-kpi-val" style="font-size:16px">↓ ${fmtBytes(hist.totalRx)}</div>
                            <div class="dt-kpi-sub">↑ ${fmtBytes(hist.totalTx)} • ${hist.cpu.length}/${MAX_POINTS} samples</div>
                        </div>
                    </div>

                    <div class="dt-chart-grid">
                        <div class="dt-chart-card">
                            <div class="dt-chart-hd">
                                <div><div class="dt-chart-title">CPU Load</div><div class="dt-fsub">Live processor utilization</div></div>
                                <div class="dt-chart-now">${curCpu.toFixed(1)}%</div>
                            </div>
                            ${buildSvgChart(hist.cpu, cpuMaxY, acc1, 'dracoGradCpu')}
                            <div class="dt-chart-ft"><span>Avg: ${avg(hist.cpu).toFixed(1)}%</span><span>Peak: ${hist.peakCpu.toFixed(1)}%</span><span>Limit: ${limits.cpu ? limits.cpu + '%' : '∞'}</span></div>
                        </div>

                        <div class="dt-chart-card">
                            <div class="dt-chart-hd">
                                <div><div class="dt-chart-title">Memory (RAM)</div><div class="dt-fsub">Allocated container memory</div></div>
                                <div class="dt-chart-now">${fmtBytes(curMem)}</div>
                            </div>
                            ${buildSvgChart(hist.mem, memMaxY, acc2, 'dracoGradMem')}
                            <div class="dt-chart-ft"><span>Avg: ${fmtBytes(avg(hist.mem))}</span><span>Peak: ${fmtBytes(hist.peakMem)}</span><span>Limit: ${limits.memory ? fmtBytes(limits.memory) : '∞'}</span></div>
                        </div>

                        <div class="dt-chart-card">
                            <div class="dt-chart-hd">
                                <div><div class="dt-chart-title">Network Throughput</div><div class="dt-fsub">Solid = Inbound (RX) • Dashed = Outbound (TX)</div></div>
                                <div class="dt-chart-now" style="font-size:13px">↓ ${fmtBytes(curRx)}/s<br><span style="color:var(--draco-muted)">↑ ${fmtBytes(curTx)}/s</span></div>
                            </div>
                            ${buildSvgChart(hist.rxRate, netMaxY, '#3b82f6', 'dracoGradNet', hist.txRate, '#f59e0b')}
                            <div class="dt-chart-ft"><span>Total RX: ${fmtBytes(hist.totalRx)}</span><span>Total TX: ${fmtBytes(hist.totalTx)}</span></div>
                        </div>

                        <div class="dt-chart-card">
                            <div class="dt-chart-hd">
                                <div><div class="dt-chart-title">Disk Storage</div><div class="dt-fsub">World, plugins, mods &amp; logs footprint</div></div>
                                <div class="dt-chart-now">${fmtBytes(curDisk)}</div>
                            </div>
                            ${buildSvgChart(hist.disk, diskMaxY, '#a855f7', 'dracoGradDisk')}
                            <div class="dt-chart-ft"><span>Used: ${fmtBytes(curDisk)}</span><span>Limit: ${limits.disk ? fmtBytes(limits.disk) : '∞'}</span><span>${limits.disk > 0 ? Math.min(100, Math.round((curDisk / limits.disk) * 100)) + '% Full' : 'Unmetered'}</span></div>
                        </div>
                    </div>
                `;
            }

            await sampleOnce();
            timer = setInterval(sampleOnce, pollMs);
        }

        // Register Phase 5 Tools into Draco Sidebar
        if (CFG.enable_properties !== 0) {
            registerAddon({ id: 'properties', label: 'Properties', icon: 'properties', open: openProperties });
        }
        if (CFG.enable_statistics !== 0) {
            registerAddon({ id: 'statistics', label: 'Statistics', icon: 'statistics', open: openStatistics });
        }
    }

    boot();
})();
// END draco-tools.js
