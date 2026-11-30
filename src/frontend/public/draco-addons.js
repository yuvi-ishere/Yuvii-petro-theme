(function () {
    const CFG = window.DRACO_CONFIG || {};

    function ensureExtraStyles() {
        if (document.getElementById('draco-addons-extra-css')) return;
        const st = document.createElement('style');
        st.id = 'draco-addons-extra-css';
        st.textContent = `
.da-card-top{display:flex;gap:12px;align-items:flex-start}
.da-ico{width:46px;height:46px;border-radius:11px;object-fit:cover;background:rgba(255,255,255,.06);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:17px;color:#fff}
.da-name{font-size:14.5px;font-weight:700;color:#fff;margin:0;line-height:1.3}
.da-meta{font-size:11.5px;color:var(--draco-muted);margin-top:3px}
.da-desc{font-size:12.5px;color:#cbd5e1;line-height:1.45;margin:9px 0 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.da-card-foot{display:flex;justify-content:space-between;align-items:center;gap:8px;padding-top:10px;border-top:1px solid rgba(255,255,255,.07)}
.da-list{display:flex;flex-direction:column;gap:8px}
.da-pager{display:flex;justify-content:center;align-items:center;gap:10px;margin-top:18px}
.da-dep-box{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
        `;
        document.head.appendChild(st);
    }

    function boot() {
        const API = window.DRACO_API;
        if (!API) { setTimeout(boot, 120); return; }
        ensureExtraStyles();

        const { esc, fmtNum, fmtBytes, fetch: apiFetch, toast, openPanel, closePanel, registerAddon } = API;

        // ==================== PLUGINS & MODS DOWNLOADER ====================
        function openDownloader(serverId, type) {
            const root = openPanel(type);
            const isMods = type === 'mods';
            let viewMode = 'browse';
            let source = 'modrinth';
            let page = 1;

            const sources = isMods
                ? [{ id: 'modrinth', label: 'Modrinth' }]
                : [
                    { id: 'modrinth', label: 'Modrinth' },
                    { id: 'hangar',   label: 'Hangar (PaperMC)' },
                    { id: 'spiget',   label: 'Spiget (SpigotMC)' },
                ];

            const loaders = isMods
                ? [['', 'All Loaders'], ['fabric', 'Fabric'], ['forge', 'Forge'], ['neoforge', 'NeoForge'], ['quilt', 'Quilt']]
                : [['', 'All Loaders'], ['paper', 'Paper'], ['purpur', 'Purpur'], ['spigot', 'Spigot'], ['folia', 'Folia'], ['velocity', 'Velocity'], ['bungeecord', 'BungeeCord']];

            root.innerHTML = `
                <div class="da-head">
                    <div>
                        <h2 class="da-h1">${isMods ? 'Mods Downloader' : 'Plugins Downloader'}</h2>
                        <p class="da-sub">1-click install directly into <code>/${type}</code> — zero API keys required.</p>
                    </div>
                    <div class="da-tabs">
                        <button type="button" class="da-tab active" data-vm="browse">Browse</button>
                        <button type="button" class="da-tab" data-vm="installed">Installed /${type}</button>
                        <button type="button" class="da-tab" id="daBackBtn">← Console</button>
                    </div>
                </div>
                <div id="daBrowseBox">
                    ${sources.length > 1 ? `<div class="da-tabs" style="margin-bottom:12px">${sources.map((s, i) => `<button type="button" class="da-tab ${i === 0 ? 'active' : ''}" data-src="${s.id}">${s.label}</button>`).join('')}</div>` : ''}
                    <form class="da-bar" id="daSearchForm">
                        <input type="text" id="daQuery" placeholder="Search ${type}... (leave blank for top downloads)">
                        <select id="daLoader">${loaders.map(l => `<option value="${l[0]}">${l[1]}</option>`).join('')}</select>
                        <input type="text" id="daMcVer" placeholder="MC Version (e.g. 1.21.4)" style="max-width:170px">
                        <select id="daSort" style="max-width:150px">
                            <option value="">Auto Sort</option>
                            <option value="downloads">Most Downloaded</option>
                            <option value="updated">Recently Updated</option>
                            <option value="newest">Newest</option>
                        </select>
                        <button type="submit" class="da-btn">Search</button>
                    </form>
                </div>
                <div id="daContent"><div class="da-empty">Loading ${type}...</div></div>
                <div id="daPager" class="da-pager"></div>
            `;

            document.getElementById('daBackBtn').addEventListener('click', closePanel);

            root.querySelectorAll('[data-vm]').forEach(btn => {
                btn.addEventListener('click', () => {
                    viewMode = btn.dataset.vm;
                    root.querySelectorAll('[data-vm]').forEach(b => b.classList.toggle('active', b === btn));
                    document.getElementById('daBrowseBox').style.display = viewMode === 'browse' ? '' : 'none';
                    document.getElementById('daPager').style.display = viewMode === 'browse' ? 'flex' : 'none';
                    if (viewMode === 'browse') loadBrowse();
                    else loadInstalled();
                });
            });

            root.querySelectorAll('[data-src]').forEach(btn => {
                btn.addEventListener('click', () => {
                    source = btn.dataset.src;
                    page = 1;
                    root.querySelectorAll('[data-src]').forEach(b => b.classList.toggle('active', b === btn));
                    loadBrowse();
                });
            });

            document.getElementById('daSearchForm').addEventListener('submit', e => {
                e.preventDefault();
                page = 1;
                loadBrowse();
            });

            async function loadBrowse() {
                const box = document.getElementById('daContent');
                const pager = document.getElementById('daPager');
                box.innerHTML = `<div class="da-empty">Searching ${esc(source)}...</div>`;
                pager.innerHTML = '';

                const q = document.getElementById('daQuery').value.trim();
                const loader = document.getElementById('daLoader').value;
                const version = document.getElementById('daMcVer').value.trim();
                const sort = document.getElementById('daSort').value;
                const qs = new URLSearchParams({ type, source, q, loader, version, sort, page: String(page) });

                try {
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/addons/search?${qs}`);
                    const items = data.items || [];
                    if (!items.length) {
                        box.innerHTML = '<div class="da-empty">No matching results found. Try clearing filters or changing source.</div>';
                        return;
                    }

                    box.innerHTML = `<div class="da-grid">${items.map((it, i) => `
                        <div class="da-card">
                            <div>
                                <div class="da-card-top">
                                    ${it.icon ? `<img class="da-ico" src="${esc(it.icon)}" alt="" loading="lazy">` : `<div class="da-ico">${esc(it.name.charAt(0).toUpperCase())}</div>`}
                                    <div style="min-width:0">
                                        <h3 class="da-name">${esc(it.name)}</h3>
                                        <div class="da-meta">by ${esc(it.author || source)} • ${fmtNum(it.downloads)} downloads</div>
                                    </div>
                                </div>
                                <p class="da-desc">${esc(it.description)}</p>
                            </div>
                            <div class="da-card-foot">
                                <span class="da-pill">${esc(it.source)}</span>
                                <div style="display:flex;gap:6px">
                                    ${it.url ? `<a class="da-btn da-btn-ghost" href="${esc(it.url)}" target="_blank" rel="noreferrer" style="text-decoration:none;padding:8px 11px">Info</a>` : ''}
                                    <button type="button" class="da-btn da-pick-ver" data-i="${i}">Install</button>
                                </div>
                            </div>
                        </div>
                    `).join('')}</div>`;

                    box.querySelectorAll('.da-pick-ver').forEach(btn => {
                        btn.addEventListener('click', () => openVersionPicker(items[+btn.dataset.i], loader, version));
                    });

                    pager.innerHTML = `
                        <button type="button" class="da-btn da-btn-ghost" id="daPrev" ${page <= 1 ? 'disabled' : ''}>← Previous</button>
                        <span style="font-size:12.5px;color:var(--draco-muted)">Page ${page}</span>
                        <button type="button" class="da-btn da-btn-ghost" id="daNext" ${items.length < 18 ? 'disabled' : ''}>Next →</button>
                    `;
                    document.getElementById('daPrev').addEventListener('click', () => { if (page > 1) { page--; loadBrowse(); } });
                    document.getElementById('daNext').addEventListener('click', () => { page++; loadBrowse(); });
                } catch (err) {
                    box.innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }

            async function openVersionPicker(item, loader, version) {
                const bg = document.createElement('div');
                bg.className = 'da-modal-bg';
                bg.innerHTML = `
                    <div class="da-modal">
                        <div class="da-modal-hd">
                            <strong>Install ${esc(item.name)}</strong>
                            <button type="button" class="da-btn da-btn-ghost" id="daModX">✕</button>
                        </div>
                        <div class="da-modal-bd" id="daVerList"><div class="da-empty">Fetching compatible builds...</div></div>
                    </div>
                `;
                document.body.appendChild(bg);
                const close = () => bg.remove();
                bg.addEventListener('click', e => { if (e.target === bg) close(); });
                bg.querySelector('#daModX').addEventListener('click', close);

                try {
                    const qs = new URLSearchParams({ source: item.source, id: item.id, loader, version });
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/addons/versions?${qs}`);
                    const vers = data.versions || [];
                    const list = bg.querySelector('#daVerList');
                    if (!vers.length) {
                        list.innerHTML = '<div class="da-empty">No matching .jar builds found for those filters. Try clearing MC Version or Loader.</div>';
                        return;
                    }
                    list.innerHTML = vers.map((v, i) => `
                        <div class="da-row">
                            <div style="min-width:0">
                                <div style="font-weight:700;font-size:13px;color:#fff">${esc(v.name)}</div>
                                <div style="font-size:11.5px;color:var(--draco-muted)">${esc(v.filename)}${v.mc ? ' • MC ' + esc(v.mc) : ''}${v.loaders ? ' • ' + esc(v.loaders) : ''}</div>
                            </div>
                            <button type="button" class="da-btn da-dl" data-vi="${i}">Download</button>
                        </div>
                    `).join('');

                    list.querySelectorAll('.da-dl').forEach(btn => {
                        btn.addEventListener('click', async () => {
                            const v = vers[+btn.dataset.vi];
                            btn.disabled = true;
                            btn.textContent = 'Installing...';
                            try {
                                const res = await apiFetch(`/api/client/servers/${serverId}/draco/addons/install`, {
                                    method: 'POST',
                                    body: JSON.stringify({ type, url: v.url, filename: v.filename }),
                                });
                                toast(res.message || 'Installed!');
                                close();
                            } catch (err) {
                                toast(err.message, true);
                                btn.disabled = false;
                                btn.textContent = 'Download';
                            }
                        });
                    });
                } catch (err) {
                    bg.querySelector('#daVerList').innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }

            async function loadInstalled() {
                const box = document.getElementById('daContent');
                box.innerHTML = `<div class="da-empty">Reading /${type} directory...</div>`;
                try {
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/addons/installed?type=${type}`);
                    const files = data.files || [];
                    if (!files.length) {
                        box.innerHTML = `<div class="da-empty">No .jar files installed in /${type} yet.</div>`;
                        return;
                    }
                    box.innerHTML = `<div class="da-list">${files.map(f => `
                        <div class="da-row">
                            <div style="min-width:0">
                                <div style="font-weight:700;font-size:13.5px;color:#fff;word-break:break-all">${esc(f.name)}</div>
                                <div style="font-size:11.5px;color:var(--draco-muted)">${fmtBytes(f.size)}</div>
                            </div>
                            <button type="button" class="da-btn da-btn-danger da-del" data-fn="${esc(f.name)}">Delete</button>
                        </div>
                    `).join('')}</div>`;

                    box.querySelectorAll('.da-del').forEach(btn => {
                        btn.addEventListener('click', async () => {
                            const fn = btn.dataset.fn;
                            if (!confirm(`Delete ${fn} from /${type}?`)) return;
                            btn.disabled = true;
                            btn.textContent = 'Deleting...';
                            try {
                                const res = await apiFetch(`/api/client/servers/${serverId}/draco/addons/installed`, {
                                    method: 'DELETE',
                                    body: JSON.stringify({ type, filename: fn }),
                                });
                                toast(res.message || 'Deleted!');
                                loadInstalled();
                            } catch (err) {
                                toast(err.message, true);
                                btn.disabled = false;
                                btn.textContent = 'Delete';
                            }
                        });
                    });
                } catch (err) {
                    box.innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }

            loadBrowse();
        }

        // ==================== MODPACKS INSTALLER (.mrpack) ====================
        function openModpacks(serverId) {
            const root = openPanel('modpacks');
            let page = 1;

            root.innerHTML = `
                <div class="da-head">
                    <div>
                        <h2 class="da-h1">Modpacks Installer</h2>
                        <p class="da-sub">1-click Modrinth <code>.mrpack</code> installation with automatic server-side mods &amp; config overrides.</p>
                    </div>
                    <button type="button" class="da-tab" id="mpBack">← Console</button>
                </div>
                <form class="da-bar" id="mpForm">
                    <input type="text" id="mpQuery" placeholder="Search Modrinth modpacks... (e.g. Better MC, Cobblemon, Fabulously Optimized)">
                    <select id="mpLoader">
                        <option value="">All Loaders</option>
                        <option value="fabric">Fabric</option>
                        <option value="forge">Forge</option>
                        <option value="neoforge">NeoForge</option>
                        <option value="quilt">Quilt</option>
                    </select>
                    <input type="text" id="mpVer" placeholder="MC Version (e.g. 1.20.1)" style="max-width:170px">
                    <button type="submit" class="da-btn">Search</button>
                </form>
                <div id="mpContent"><div class="da-empty">Loading top Modrinth modpacks...</div></div>
                <div id="mpPager" class="da-pager"></div>
            `;

            document.getElementById('mpBack').addEventListener('click', closePanel);
            document.getElementById('mpForm').addEventListener('submit', e => { e.preventDefault(); page = 1; loadPacks(); });

            async function loadPacks() {
                const box = document.getElementById('mpContent');
                const pager = document.getElementById('mpPager');
                box.innerHTML = '<div class="da-empty">Searching Modrinth modpacks...</div>';
                pager.innerHTML = '';

                const q = document.getElementById('mpQuery').value.trim();
                const loader = document.getElementById('mpLoader').value;
                const version = document.getElementById('mpVer').value.trim();
                const qs = new URLSearchParams({ q, loader, version, page: String(page) });

                try {
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/modpacks/search?${qs}`);
                    const items = data.items || [];
                    if (!items.length) {
                        box.innerHTML = '<div class="da-empty">No modpacks found for that filter.</div>';
                        return;
                    }

                    box.innerHTML = `<div class="da-grid">${items.map((it, i) => `
                        <div class="da-card">
                            <div>
                                <div class="da-card-top">
                                    ${it.icon ? `<img class="da-ico" src="${esc(it.icon)}" alt="" loading="lazy">` : `<div class="da-ico">${esc(it.name.charAt(0).toUpperCase())}</div>`}
                                    <div style="min-width:0">
                                        <h3 class="da-name">${esc(it.name)}</h3>
                                        <div class="da-meta">by ${esc(it.author)} • ${fmtNum(it.downloads)} downloads</div>
                                    </div>
                                </div>
                                <p class="da-desc">${esc(it.description)}</p>
                            </div>
                            <div class="da-card-foot">
                                <span class="da-pill">${esc((it.categories || []).join(' / ') || 'modpack')}</span>
                                <div style="display:flex;gap:6px">
                                    ${it.url ? `<a class="da-btn da-btn-ghost" href="${esc(it.url)}" target="_blank" rel="noreferrer" style="text-decoration:none;padding:8px 11px">Info</a>` : ''}
                                    <button type="button" class="da-btn mp-pick" data-i="${i}">Install</button>
                                </div>
                            </div>
                        </div>
                    `).join('')}</div>`;

                    box.querySelectorAll('.mp-pick').forEach(btn => {
                        btn.addEventListener('click', () => openPackVersions(items[+btn.dataset.i], loader, version));
                    });

                    pager.innerHTML = `
                        <button type="button" class="da-btn da-btn-ghost" id="mpPrev" ${page <= 1 ? 'disabled' : ''}>← Previous</button>
                        <span style="font-size:12.5px;color:var(--draco-muted)">Page ${page}</span>
                        <button type="button" class="da-btn da-btn-ghost" id="mpNext" ${items.length < 18 ? 'disabled' : ''}>Next →</button>
                    `;
                    document.getElementById('mpPrev').addEventListener('click', () => { if (page > 1) { page--; loadPacks(); } });
                    document.getElementById('mpNext').addEventListener('click', () => { page++; loadPacks(); });
                } catch (err) {
                    box.innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }

            async function openPackVersions(pack, loader, version) {
                const bg = document.createElement('div');
                bg.className = 'da-modal-bg';
                bg.innerHTML = `
                    <div class="da-modal">
                        <div class="da-modal-hd">
                            <strong>Install Modpack: ${esc(pack.name)}</strong>
                            <button type="button" class="da-btn da-btn-ghost" id="mpX">✕</button>
                        </div>
                        <div class="da-modal-bd" id="mpVerBody">
                            <label style="display:flex;align-items:center;gap:9px;padding:10px 12px;border-radius:10px;background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.32);font-size:12.5px;cursor:pointer">
                                <input type="checkbox" id="mpWipe" checked style="width:16px;height:16px">
                                <span>Clean existing <code>/mods</code> &amp; <code>/config</code> before installing (recommended)</span>
                            </label>
                            <div id="mpVerList"><div class="da-empty">Loading .mrpack releases...</div></div>
                        </div>
                    </div>
                `;
                document.body.appendChild(bg);
                let busy = false;
                const close = () => { if (!busy) bg.remove(); };
                bg.addEventListener('click', e => { if (e.target === bg) close(); });
                bg.querySelector('#mpX').addEventListener('click', close);

                try {
                    const qs = new URLSearchParams({ id: pack.id, loader, version });
                    const data = await apiFetch(`/api/client/servers/${serverId}/draco/modpacks/versions?${qs}`);
                    const vers = data.versions || [];
                    const list = bg.querySelector('#mpVerList');
                    if (!vers.length) {
                        list.innerHTML = '<div class="da-empty">No .mrpack releases found for those filters.</div>';
                        return;
                    }
                    list.innerHTML = vers.map((v, i) => `
                        <div class="da-row" style="margin-bottom:8px">
                            <div style="min-width:0">
                                <div style="font-weight:700;font-size:13px;color:#fff">${esc(v.name)}</div>
                                <div style="font-size:11.5px;color:var(--draco-muted)">MC ${esc(v.mc || '?')} • ${esc(v.loaders || 'modpack')} • ${fmtBytes(v.size)}</div>
                            </div>
                            <button type="button" class="da-btn mp-go" data-vi="${i}">Install</button>
                        </div>
                    `).join('');

                    list.querySelectorAll('.mp-go').forEach(btn => {
                        btn.addEventListener('click', () => runPackInstall(pack, vers[+btn.dataset.vi], bg, () => { busy = false; }));
                    });
                } catch (err) {
                    bg.querySelector('#mpVerList').innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }

                async function runPackInstall(packItem, ver, modalBg, unlock) {
                    busy = true;
                    const wipe = !!modalBg.querySelector('#mpWipe')?.checked;
                    const body = modalBg.querySelector('#mpVerBody');
                    body.innerHTML = `
                        <div style="font-size:14px;font-weight:700;color:#fff">Installing ${esc(packItem.name)} (${esc(ver.version)})</div>
                        <div id="mpStage" style="font-size:12.5px;color:var(--draco-muted)">Downloading .mrpack manifest and extracting server overrides...</div>
                        <div class="da-prog-track" style="height:8px"><div class="da-prog-fill" id="mpBar" style="width:12%"></div></div>
                        <div id="mpDetail" style="font-size:12px;color:#cbd5e1">Please keep this tab open until installation completes.</div>
                    `;

                    try {
                        const prep = await apiFetch(`/api/client/servers/${serverId}/draco/modpacks/prepare`, {
                            method: 'POST',
                            body: JSON.stringify({ url: ver.url, wipe_mods: wipe }),
                        });

                        const files = prep.files || [];
                        const total = files.length;
                        let done = 0;
                        let installed = 0;
                        let failed = 0;
                        const batchSize = 5;

                        const stageEl = body.querySelector('#mpStage');
                        const barEl   = body.querySelector('#mpBar');
                        const detEl   = body.querySelector('#mpDetail');

                        for (let i = 0; i < total; i += batchSize) {
                            const chunk = files.slice(i, i + batchSize);
                            stageEl.textContent = `Downloading server mods (${Math.min(i + chunk.length, total)} / ${total})...`;
                            const bRes = await apiFetch(`/api/client/servers/${serverId}/draco/modpacks/install-batch`, {
                                method: 'POST',
                                body: JSON.stringify({ files: chunk }),
                            });
                            installed += bRes.installed || 0;
                            failed    += bRes.failed || 0;
                            done      += chunk.length;
                            const pct = total > 0 ? Math.max(15, Math.round((done / total) * 100)) : 100;
                            barEl.style.width = pct + '%';
                            detEl.textContent = `Installed: ${installed} • Overrides applied: ${prep.overrides_applied || 0} • Skipped client-only: ${prep.skipped_client_only || 0}${failed ? ' • Failed: ' + failed : ''}`;
                        }

                        barEl.style.width = '100%';
                        const deps = prep.dependencies || {};
                        const depBadges = Object.keys(deps).map(k => `<span class="da-pill">${esc(k)}: ${esc(deps[k])}</span>`).join('');

                        stageEl.style.color = '#6ee7b7';
                        stageEl.textContent = `Modpack installed successfully! (${installed} mods + ${prep.overrides_applied || 0} override files)`;
                        body.innerHTML += `
                            ${depBadges ? `<div style="margin-top:8px"><div style="font-size:12px;color:var(--draco-muted)">Required Server Version / Loader:</div><div class="da-dep-box">${depBadges}</div></div>` : ''}
                            <div style="font-size:12px;color:var(--draco-muted);margin-top:6px">Make sure your server uses the matching Minecraft loader/version above, then restart your server.</div>
                            <div style="display:flex;justify-content:flex-end;margin-top:10px"><button type="button" class="da-btn" id="mpDoneBtn">Done</button></div>
                        `;
                        unlock();
                        body.querySelector('#mpDoneBtn').addEventListener('click', () => modalBg.remove());
                        toast(`${packItem.name} installed!`);
                    } catch (err) {
                        unlock();
                        body.innerHTML = `
                            <div class="da-empty" style="color:#fca5a5">${esc(err.message)}</div>
                            <div style="display:flex;justify-content:flex-end"><button type="button" class="da-btn da-btn-ghost" id="mpErrClose">Close</button></div>
                        `;
                        body.querySelector('#mpErrClose').addEventListener('click', () => modalBg.remove());
                        toast(err.message, true);
                    }
                }
            }

            loadPacks();
        }

        // Register Phase 4 Addons into Draco Sidebar
        if (CFG.enable_plugins !== 0) {
            registerAddon({ id: 'plugins', label: 'Plugins', icon: 'plugins', open: id => openDownloader(id, 'plugins') });
        }
        if (CFG.enable_mods !== 0) {
            registerAddon({ id: 'mods', label: 'Mods', icon: 'mods', open: id => openDownloader(id, 'mods') });
        }
        if (CFG.enable_modpacks !== 0) {
            registerAddon({ id: 'modpacks', label: 'Modpacks', icon: 'modpacks', open: id => openModpacks(id) });
        }
    }

    boot();
})();
// END draco-addons.js
