(function () {
    const CFG = window.DRACO_CONFIG || {};

    function ensureStyles() {
        if (document.getElementById('draco-switchers-css')) return;
        const st = document.createElement('style');
        st.id = 'draco-switchers-css';
        st.textContent = `
.dsw-ver-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(168px,1fr));gap:11px}
.dsw-vcard{padding:14px;border-radius:var(--draco-radius,14px);background:rgba(var(--draco-card-rgb,16,33,31),var(--draco-opacity,.82));backdrop-filter:blur(var(--draco-blur,14px));border:1px solid rgba(255,255,255,.09);display:flex;flex-direction:column;gap:9px;transition:transform .16s ease,border-color .16s ease,box-shadow .16s ease}
.dsw-vcard:hover{transform:translateY(-2px);border-color:rgba(var(--draco-accent-rgb,16,185,129),.58)}
.dsw-vnum{font-size:17px;font-weight:800;color:#fff;font-family:'JetBrains Mono',monospace}
.dsw-vmeta{font-size:11px;color:var(--draco-muted);display:flex;justify-content:space-between;align-items:center;gap:6px}
.dsw-warn{display:flex;align-items:flex-start;gap:9px;padding:11px 12px;border-radius:10px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.32);font-size:12.5px;color:#fecaca;cursor:pointer}
.dsw-info-box{padding:10px 12px;border-radius:10px;background:rgba(59,130,246,.14);border:1px solid rgba(59,130,246,.32);font-size:12px;color:#bfdbfe}
        `;
        document.head.appendChild(st);
    }

    function boot() {
        const API = window.DRACO_API;
        if (!API) { setTimeout(boot, 120); return; }
        ensureStyles();

        const { esc, fmtBytes, fetch: apiFetch, toast, openPanel, closePanel, registerAddon } = API;

        // ==================== MINECRAFT VERSION SWITCHER ====================
        const SOFTWARES = [
            { id: 'paper',    label: 'Paper',    desc: 'High-performance Spigot/Bukkit fork (Plugins)' },
            { id: 'purpur',   label: 'Purpur',   desc: 'Extra gameplay & config fork of Paper' },
            { id: 'vanilla',  label: 'Vanilla',  desc: 'Official unmodified Mojang Minecraft server' },
            { id: 'fabric',   label: 'Fabric',   desc: 'Lightweight modern mod loader' },
            { id: 'velocity', label: 'Velocity', desc: 'Modern high-performance Minecraft proxy' },
            { id: 'folia',    label: 'Folia',    desc: 'Regionized multithreaded Paper fork' },
        ];

        function openVersionSwitcher(serverId) {
            const root = openPanel('versions');
            let software = 'paper';
            let allVersions = [];
            let jarName = 'server.jar';

            root.innerHTML = `
                <div class="da-head">
                    <div>
                        <h2 class="da-h1">Minecraft Version Switcher</h2>
                        <p class="da-sub">Download official server builds straight to <code id="dswJarTag">server.jar</code> — no Egg change required.</p>
                    </div>
                    <button type="button" class="da-tab" id="dswBack">← Console</button>
                </div>
                <div class="da-tabs" style="margin-bottom:12px" id="dswSwTabs">
                    ${SOFTWARES.map((s, i) => `<button type="button" class="da-tab ${i === 0 ? 'active' : ''}" data-sw="${s.id}" title="${esc(s.desc)}">${esc(s.label)}</button>`).join('')}
                </div>
                <div class="da-bar">
                    <input type="text" id="dswFilter" placeholder="Filter version (e.g. 1.21, 1.20.4, 1.19.4, 1.8.8)...">
                    <span id="dswCount" style="align-self:center;font-size:12px;color:var(--draco-muted)"></span>
                </div>
                <div id="dswGrid"><div class="da-empty">Fetching Paper versions...</div></div>
            `;

            document.getElementById('dswBack').addEventListener('click', closePanel);
            document.getElementById('dswFilter').addEventListener('input', renderVersions);

            root.querySelectorAll('[data-sw]').forEach(btn => {
                btn.addEventListener('click', () => {
                    software = btn.dataset.sw;
                    root.querySelectorAll('[data-sw]').forEach(b => b.classList.toggle('active', b === btn));
                    document.getElementById('dswFilter').value = '';
                    loadVersions();
                });
            });

            async function loadVersions() {
                const grid = document.getElementById('dswGrid');
                grid.innerHTML = `<div class="da-empty">Loading ${esc(software)} versions...</div>`;
                try {
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/versions?software=${encodeURIComponent(software)}`);
                    allVersions = data.versions || [];
                    jarName = data.jar_name || 'server.jar';
                    const jt = document.getElementById('dswJarTag');
                    if (jt) jt.textContent = '/' + jarName;
                    renderVersions();
                } catch (err) {
                    grid.innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }

            function renderVersions() {
                const grid = document.getElementById('dswGrid');
                const q = (document.getElementById('dswFilter')?.value || '').trim().toLowerCase();
                const filtered = q ? allVersions.filter(v => v.id.toLowerCase().includes(q)) : allVersions;
                const countEl = document.getElementById('dswCount');
                if (countEl) countEl.textContent = `${filtered.length} versions`;

                if (!filtered.length) {
                    grid.innerHTML = '<div class="da-empty">No versions match your search.</div>';
                    return;
                }

                const visible = filtered.slice(0, 60);
                grid.innerHTML = `<div class="dsw-ver-grid">${visible.map(v => `
                    <div class="dsw-vcard">
                        <div class="dsw-vmeta">
                            <span class="da-pill" style="font-size:10px;padding:2px 7px">${esc(software)}</span>
                            ${v.java ? `<span>Java ${v.java}+</span>` : `<span>${esc(v.support || '')}</span>`}
                        </div>
                        <div class="dsw-vnum">${esc(v.id)}</div>
                        <button type="button" class="da-btn dsw-pick" data-ver="${esc(v.id)}" data-java="${v.java || ''}">Select Build</button>
                    </div>
                `).join('')}</div>`;

                grid.querySelectorAll('.dsw-pick').forEach(btn => {
                    btn.addEventListener('click', () => openBuildModal(btn.dataset.ver, btn.dataset.java));
                });
            }

            async function openBuildModal(version, javaHint) {
                const bg = document.createElement('div');
                bg.className = 'da-modal-bg';
                bg.innerHTML = `
                    <div class="da-modal">
                        <div class="da-modal-hd">
                            <strong>${esc(software.toUpperCase())} ${esc(version)}</strong>
                            <button type="button" class="da-btn da-btn-ghost" id="dswMx">✕</button>
                        </div>
                        <div class="da-modal-bd" id="dswMbody">
                            <div class="da-empty">Loading builds for ${esc(version)}...</div>
                        </div>
                    </div>
                `;
                document.body.appendChild(bg);
                let busy = false;
                const close = () => { if (!busy) bg.remove(); };
                bg.addEventListener('click', e => { if (e.target === bg) close(); });
                bg.querySelector('#dswMx').addEventListener('click', close);

                try {
                    const qs = new URLSearchParams({ software, version });
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/versions/builds?${qs}`);
                    const builds = data.builds || [];
                    const reqJava = data.java_min || javaHint;
                    const body = bg.querySelector('#dswMbody');

                    if (!builds.length) {
                        body.innerHTML = '<div class="da-empty">No downloadable builds available for this version.</div>';
                        return;
                    }

                    body.innerHTML = `
                        ${reqJava ? `<div class="dsw-info-box">Recommended runtime: <strong>Java ${esc(reqJava)}+</strong> (adjust in Startup → Docker Image if needed).</div>` : ''}
                        <label style="display:flex;align-items:center;gap:9px;padding:9px 11px;border-radius:10px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);font-size:12.5px;cursor:pointer">
                            <input type="checkbox" id="dswDelOld" checked style="width:16px;height:16px">
                            <span>Replace existing <code>/${esc(data.jar_name || jarName)}</code> (keeps worlds, plugins &amp; configs)</span>
                        </label>
                        <label class="dsw-warn">
                            <input type="checkbox" id="dswWipeAll" style="width:16px;height:16px;margin-top:2px">
                            <span><strong>Wipe ALL server files</strong> before installing (use only if starting a fresh world/loader)</span>
                        </label>
                        <div style="font-size:12px;color:var(--draco-muted);margin-top:2px">Choose a build to install:</div>
                        ${builds.map((b, i) => `
                            <div class="da-row">
                                <div style="min-width:0">
                                    <div style="font-weight:700;font-size:13px;color:#fff">${esc(b.label)} <span class="da-pill" style="font-size:9.5px;padding:2px 7px;margin-left:4px">${esc(b.channel)}</span></div>
                                    <div style="font-size:11.5px;color:var(--draco-muted)">${esc(b.filename)}${b.size ? ' • ' + fmtBytes(b.size) : ''}</div>
                                </div>
                                <button type="button" class="da-btn dsw-go" data-bi="${i}">Install</button>
                            </div>
                        `).join('')}
                    `;

                    body.querySelectorAll('.dsw-go').forEach(btn => {
                        btn.addEventListener('click', async () => {
                            const b = builds[+btn.dataset.bi];
                            const wipe = !!body.querySelector('#dswWipeAll')?.checked;
                            const delOld = !!body.querySelector('#dswDelOld')?.checked;
                            if (wipe && !confirm('WARNING: This will permanently delete ALL files on this server before installing. Continue?')) {
                                return;
                            }
                            busy = true;
                            body.querySelectorAll('.dsw-go').forEach(x => { x.disabled = true; });
                            btn.textContent = 'Installing...';
                            try {
                                const res = await apiFetch(`/api/client/servers/${serverId}/draco/versions/install`, {
                                    method: 'POST',
                                    body: JSON.stringify({
                                        software,
                                        version,
                                        build: b.id,
                                        url: b.url,
                                        wipe_files: wipe,
                                        delete_old_jar: delOld,
                                    }),
                                });
                                busy = false;
                                toast(res.message || 'Version installed!');
                                body.innerHTML = `
                                    <div class="dsw-info-box" style="background:rgba(16,185,129,.16);border-color:rgba(16,185,129,.4);color:#a7f3d0">
                                        <strong>Installed!</strong> ${esc(res.message || '')}
                                    </div>
                                    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:6px">
                                        <button type="button" class="da-btn da-btn-ghost" id="dswOk">Close</button>
                                        <button type="button" class="da-btn" id="dswRestartNow">Restart Server Now</button>
                                    </div>
                                `;
                                body.querySelector('#dswOk').addEventListener('click', close);
                                body.querySelector('#dswRestartNow').addEventListener('click', async function () {
                                    this.disabled = true;
                                    this.textContent = 'Restarting...';
                                    try {
                                        await apiFetch(`/api/client/servers/${serverId}/power`, {
                                            method: 'POST',
                                            body: JSON.stringify({ signal: 'restart' }),
                                        });
                                        toast('Restart signal sent!');
                                        close();
                                        closePanel();
                                    } catch (e) {
                                        toast(e.message, true);
                                        this.disabled = false;
                                        this.textContent = 'Restart Server Now';
                                    }
                                });
                            } catch (err) {
                                busy = false;
                                toast(err.message, true);
                                body.querySelectorAll('.dsw-go').forEach(x => { x.disabled = false; });
                                btn.textContent = 'Install';
                            }
                        });
                    });
                } catch (err) {
                    bg.querySelector('#dswMbody').innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }

            loadVersions();
        }

        // ==================== EGG / SOFTWARE SWITCHER ====================
        async function openEggSwitcher(serverId) {
            const root = openPanel('eggs');
            let allEggs = [];
            let activeNest = 'ALL';

            root.innerHTML = `
                <div class="da-head">
                    <div>
                        <h2 class="da-h1">Egg / Software Switcher</h2>
                        <p class="da-sub">Switch server egg, Docker image, and startup template with clean reinstall.</p>
                    </div>
                    <button type="button" class="da-tab" id="egBack">← Console</button>
                </div>
                <div id="egNestTabs" class="da-tabs" style="margin-bottom:12px"></div>
                <div class="da-bar">
                    <input type="text" id="egFilter" placeholder="Search available eggs (Paper, Forge, Fabric, Velocity, Bedrock)...">
                </div>
                <div id="egGrid"><div class="da-empty">Loading available server eggs...</div></div>
            `;

            document.getElementById('egBack').addEventListener('click', closePanel);
            document.getElementById('egFilter').addEventListener('input', renderEggs);

            try {
                const data = await apiFetch(`/api/client/servers/${serverId}/draco/eggs`);
                allEggs = data.eggs || [];
                const nests = Array.from(new Set(allEggs.map(e => e.nest)));
                const tabs = document.getElementById('egNestTabs');
                if (nests.length > 1) {
                    tabs.innerHTML = ['ALL', ...nests].map((n, i) => `
                        <button type="button" class="da-tab ${i === 0 ? 'active' : ''}" data-nest="${esc(n)}">${n === 'ALL' ? 'All Nests' : esc(n)}</button>
                    `).join('');
                    tabs.querySelectorAll('[data-nest]').forEach(btn => {
                        btn.addEventListener('click', () => {
                            activeNest = btn.dataset.nest;
                            tabs.querySelectorAll('[data-nest]').forEach(b => b.classList.toggle('active', b === btn));
                            renderEggs();
                        });
                    });
                }
                renderEggs();
            } catch (err) {
                document.getElementById('egGrid').innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
            }

            function renderEggs() {
                const grid = document.getElementById('egGrid');
                const q = (document.getElementById('egFilter')?.value || '').trim().toLowerCase();
                const list = allEggs.filter(e => {
                    if (activeNest !== 'ALL' && e.nest !== activeNest) return false;
                    if (q && !e.name.toLowerCase().includes(q) && !e.description.toLowerCase().includes(q)) return false;
                    return true;
                });

                if (!list.length) {
                    grid.innerHTML = '<div class="da-empty">No matching server eggs found.</div>';
                    return;
                }

                grid.innerHTML = `<div class="da-grid">${list.map((eg, i) => `
                    <div class="da-card">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                                <h3 style="margin:0;font-size:15px;font-weight:700;color:#fff">${esc(eg.name)}</h3>
                                <span class="da-pill ${eg.current ? 'da-pill-online' : ''}">${eg.current ? 'Active' : esc(eg.nest)}</span>
                            </div>
                            <p style="margin:8px 0 0;font-size:12.5px;color:#cbd5e1;line-height:1.45">${esc(eg.description || 'Pterodactyl server egg template.')}</p>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:1px solid rgba(255,255,255,.07)">
                            <span style="font-size:11.5px;color:var(--draco-muted)">Egg #${eg.id}</span>
                            <button type="button" class="da-btn eg-pick" data-ei="${i}" ${eg.current ? 'disabled' : ''}>${eg.current ? 'Installed' : 'Switch Egg'}</button>
                        </div>
                    </div>
                `).join('')}</div>`;

                grid.querySelectorAll('.eg-pick').forEach(btn => {
                    btn.addEventListener('click', () => openEggConfirm(list[+btn.dataset.ei]));
                });
            }

            function openEggConfirm(egg) {
                const bg = document.createElement('div');
                bg.className = 'da-modal-bg';
                const imgOptions = (egg.images || []).length
                    ? `<div>
                        <label style="display:block;font-size:12px;font-weight:600;color:#cbd5e1;margin-bottom:5px">Docker / Java Image</label>
                        <select id="egImgSel" style="width:100%;padding:8px 11px;font-size:13px">
                            ${egg.images.map(im => `<option value="${esc(im.image)}">${esc(im.label)}</option>`).join('')}
                        </select>
                       </div>`
                    : '';

                bg.innerHTML = `
                    <div class="da-modal">
                        <div class="da-modal-hd">
                            <strong>Switch to ${esc(egg.name)}</strong>
                            <button type="button" class="da-btn da-btn-ghost" id="egX">✕</button>
                        </div>
                        <div class="da-modal-bd">
                            <p style="margin:0;font-size:13px;color:#cbd5e1">This updates your server's startup command, Docker image, and default variables to <strong>${esc(egg.name)}</strong>, then triggers a clean reinstall.</p>
                            ${imgOptions}
                            <label class="dsw-warn">
                                <input type="checkbox" id="egWipe" style="width:16px;height:16px;margin-top:2px">
                                <span><strong>Wipe all server files</strong> before switching (recommended when changing between Vanilla / Paper / Forge / Fabric)</span>
                            </label>
                            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:6px">
                                <button type="button" class="da-btn da-btn-ghost" id="egCancel">Cancel</button>
                                <button type="button" class="da-btn" id="egGo">Confirm Switch</button>
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(bg);
                const close = () => bg.remove();
                bg.addEventListener('click', e => { if (e.target === bg) close(); });
                bg.querySelector('#egX').addEventListener('click', close);
                bg.querySelector('#egCancel').addEventListener('click', close);

                bg.querySelector('#egGo').addEventListener('click', async function () {
                    const wipe = !!bg.querySelector('#egWipe')?.checked;
                    const dockerImage = bg.querySelector('#egImgSel')?.value || '';
                    if (wipe && !confirm('All files on this server will be permanently deleted before reinstalling. Continue?')) return;

                    this.disabled = true;
                    this.textContent = 'Switching...';
                    try {
                        const res = await apiFetch(`/api/client/servers/${serverId}/draco/eggs/switch`, {
                            method: 'POST',
                            body: JSON.stringify({ egg_id: egg.id, wipe_files: wipe, docker_image: dockerImage }),
                        });
                        toast(res.message || 'Egg switched! Reinstalling...');
                        close();
                        closePanel();
                    } catch (err) {
                        toast(err.message, true);
                        this.disabled = false;
                        this.textContent = 'Confirm Switch';
                    }
                });
            }
        }

        // Register Phase 6 Switchers into Draco Sidebar
        if (CFG.enable_versions !== 0) {
            registerAddon({ id: 'versions', label: 'Versions', icon: 'versions', open: openVersionSwitcher });
        }
        if (CFG.enable_egg_switcher !== 0) {
            registerAddon({ id: 'eggs', label: 'Egg Switcher', icon: 'eggs', open: openEggSwitcher });
        }
    }

    boot();
})();
// END draco-switchers.js
