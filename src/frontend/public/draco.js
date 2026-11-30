(function () {
    const CFG  = window.DRACO_CONFIG || {};
    const USER = window.DRACO_USER || {};
    let scheduled = false;
    let lastSig = '';
    let mobileOpen = false;
    let cachedServers = null;
    let overviewTimer = null;

    const ICONS = {
        menu: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
        account: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        overview: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
        console: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 17 10 11 4 5"/><line x1="12" y1="19" x2="20" y2="19"/></svg>',
        files: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>',
        mods: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>',
        modpacks: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
        properties: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>',
        plugins: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6m0 8v6M4.93 4.93l4.24 4.24m5.66 5.66l4.24 4.24M2 12h6m8 0h6"/></svg>',
        versions: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/></svg>',
        eggs: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2C8 2 5 8 5 13a7 7 0 0 0 14 0c0-5-3-11-7-11z"/></svg>',
        databases: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>',
        schedules: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        users: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>',
        backups: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>',
        network: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
        statistics: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
        startup: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>',
        settings: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        activity: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
        admin: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
        logout: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        burger: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
        collapse: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>',
        search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
        discord: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        billing: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
        docs: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
        status: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
        globe: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/></svg>',
        server: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/></svg>',
    };

    // Exact sidebar order matching reference layout (Subdomain excluded)
    const SERVER_ORDER = {
        overview: 1, console: 2, files: 3, mods: 4, modpacks: 5, properties: 6,
        plugins: 7, versions: 8, eggs: 9, databases: 10, schedules: 11,
        users: 12, backups: 13, network: 14, statistics: 15, startup: 16,
        settings: 17, activity: 18,
    };

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }
    function fmtNum(n) {
        if (n >= 1e6) return (n / 1e6).toFixed(1) + 'M';
        if (n >= 1e3) return (n / 1e3).toFixed(1) + 'K';
        return String(n || 0);
    }
    function fmtBytes(b) {
        b = Number(b) || 0;
        if (b >= 1073741824) return (b / 1073741824).toFixed(2) + ' GiB';
        if (b >= 1048576) return (b / 1048576).toFixed(1) + ' MiB';
        if (b >= 1024) return (b / 1024).toFixed(1) + ' KiB';
        return b + ' B';
    }
    function getXsrf() {
        const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
        return m ? decodeURIComponent(m[1]) : '';
    }
    async function apiFetch(url, opts) {
        const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': getXsrf() };
        if (opts && opts.body) headers['Content-Type'] = 'application/json';
        const res = await fetch(url, Object.assign({ credentials: 'same-origin', headers }, opts || {}));
        if (res.status === 204) return {};
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.error || data.errors?.[0]?.detail || ('HTTP ' + res.status));
        return data;
    }
    function toast(msg, isErr) {
        const old = document.querySelector('.da-toast');
        if (old) old.remove();
        const t = document.createElement('div');
        t.className = 'da-toast';
        t.style.borderLeft = '4px solid ' + (isErr ? '#ef4444' : 'var(--draco-accent, #10b981)');
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => { if (t.parentNode) t.remove(); }, 4200);
    }

    // Shared Addon Registry & Panel Host (used by Overview + Phases 4, 5, 6)
    const REGISTERED_ADDONS = [];
    function ensureAddonRoot() {
        let root = document.getElementById('draco-addon-root');
        if (!root) {
            root = document.createElement('section');
            root.id = 'draco-addon-root';
            const app = document.getElementById('app');
            if (app && app.parentNode) app.parentNode.insertBefore(root, app.nextSibling);
            else document.body.appendChild(root);
        }
        return root;
    }
    function closeAddon() {
        if (overviewTimer) { clearInterval(overviewTimer); overviewTimer = null; }
        if (typeof window.DRACO_ON_PANEL_CLOSE === 'function') {
            try { window.DRACO_ON_PANEL_CLOSE(); } catch (e) {}
            window.DRACO_ON_PANEL_CLOSE = null;
        }
        window.DRACO_ACTIVE_ADDON = '';
        document.documentElement.classList.remove('draco-addon-open');
        const root = document.getElementById('draco-addon-root');
        if (root) root.innerHTML = '';
        refreshShell();
    }
    function openAddon(id) {
        if (overviewTimer) { clearInterval(overviewTimer); overviewTimer = null; }
        if (typeof window.DRACO_ON_PANEL_CLOSE === 'function') {
            try { window.DRACO_ON_PANEL_CLOSE(); } catch (e) {}
            window.DRACO_ON_PANEL_CLOSE = null;
        }
        window.DRACO_ACTIVE_ADDON = id;
        document.documentElement.classList.add('draco-addon-open');
        refreshShell();
        return ensureAddonRoot();
    }
    function registerAddon(addon) {
        if (!addon || !addon.id || REGISTERED_ADDONS.some(a => a.id === addon.id)) return;
        REGISTERED_ADDONS.push(addon);
        refreshShell();
    }
    function refreshShell() { lastSig = ''; schedule(); }

    window.DRACO_API = {
        esc, fmtNum, fmtBytes, fetch: apiFetch, toast,
        openPanel: openAddon, closePanel: closeAddon,
        registerAddon, refreshShell, ICONS,
    };

    // Apply feature flags onto <html>
    document.documentElement.classList.toggle('draco-hover-glow', CFG.hover_glow !== 0);
    document.documentElement.classList.toggle('draco-anim-on', CFG.animations_enabled !== 0);
    try {
        if (localStorage.getItem('draco_sb_collapsed') === '1') {
            document.documentElement.classList.add('draco-sb-collapsed');
        }
    } catch (e) {}

    function getDashView() {
        try { return localStorage.getItem('draco_dash_view') || CFG.dashboard_view || 'grid'; }
        catch (e) { return CFG.dashboard_view || 'grid'; }
    }
    function setDashView(v) {
        try { localStorage.setItem('draco_dash_view', v); } catch (e) {}
        document.querySelectorAll('[data-draco="server-grid"]').forEach(el => el.setAttribute('data-draco-view', v));
        document.querySelectorAll('.draco-vbtn').forEach(b => b.classList.toggle('active', b.dataset.view === v));
    }

    function detectNavKey(href, label) {
        const s = (href + ' ' + label).toLowerCase();
        if (s.includes('/files')) return 'files';
        if (s.includes('/databases')) return 'databases';
        if (s.includes('/schedules')) return 'schedules';
        if (s.includes('/users')) return 'users';
        if (s.includes('/backups')) return 'backups';
        if (s.includes('/network')) return 'network';
        if (s.includes('/startup')) return 'startup';
        if (s.includes('/settings')) return 'settings';
        if (s.includes('/activity')) return 'activity';
        if (s.includes('console') || /^\/server\/[^/]+\/?$/.test(href)) return 'console';
        return 'console';
    }

    function setMobileMenu(open) {
        mobileOpen = open;
        document.documentElement.classList.toggle('draco-mobile-open', open);
    }

    function ensureShellContainers() {
        if (!document.getElementById('draco-backdrop')) {
            const bd = document.createElement('div');
            bd.id = 'draco-backdrop';
            bd.addEventListener('click', () => setMobileMenu(false));
            document.body.appendChild(bd);
        }
        if (!document.getElementById('draco-sidebar')) {
            const sb = document.createElement('aside');
            sb.id = 'draco-sidebar';
            document.body.appendChild(sb);
        }
        if (!document.getElementById('draco-topbar')) {
            const tb = document.createElement('header');
            tb.id = 'draco-topbar';
            document.body.appendChild(tb);
        }
        if (!document.getElementById('draco-top-stack')) {
            const stack = document.createElement('div');
            stack.id = 'draco-top-stack';
            const app = document.getElementById('app');
            if (app && app.parentNode) app.parentNode.insertBefore(stack, app);
            else document.body.appendChild(stack);
        }
        if (!document.getElementById('draco-footer') && (CFG.footer_text || CFG.footer_about || CFG.footer_privacy || CFG.footer_terms)) {
            const ft = document.createElement('footer');
            ft.id = 'draco-footer';
            const links = [];
            if (CFG.footer_about) links.push(`<a href="${esc(CFG.footer_about)}" target="_blank" rel="noreferrer">About</a>`);
            if (CFG.footer_privacy) links.push(`<a href="${esc(CFG.footer_privacy)}" target="_blank" rel="noreferrer">Privacy</a>`);
            if (CFG.footer_terms) links.push(`<a href="${esc(CFG.footer_terms)}" target="_blank" rel="noreferrer">Terms</a>`);
            ft.innerHTML = `<span>${esc(CFG.footer_text || '')}</span><div class="draco-footer-links">${links.join('')}</div>`;
            document.body.appendChild(ft);
        }
    }

    function renderTopStack(path) {
        const stack = document.getElementById('draco-top-stack');
        if (!stack) return;

        let html = '';

        // 1. 4-Style Global Announcement Banner
        if (CFG.announcement_enabled && CFG.announcement_text) {
            const dismissKey = 'draco_ann_dismiss_' + btoa(unescape(encodeURIComponent(CFG.announcement_text))).slice(0, 20);
            let dismissed = false;
            try { dismissed = localStorage.getItem(dismissKey) === '1'; } catch (e) {}
            if (!dismissed) {
                const st = ['info', 'maintenance', 'warning', 'promo'].includes(CFG.announcement_style) ? CFG.announcement_style : 'info';
                html += `
                    <div class="draco-ann style-${st}" id="dracoAnnBox">
                        <div class="draco-ann-left"><span>${esc(CFG.announcement_text)}</span></div>
                        <div class="draco-ann-acts">
                            ${CFG.announcement_link_url ? `<a class="draco-ann-cta" href="${esc(CFG.announcement_link_url)}" target="_blank" rel="noreferrer">${esc(CFG.announcement_link_text || 'Learn More')}</a>` : ''}
                            <button type="button" class="draco-ann-close" id="dracoAnnClose" title="Dismiss">✕</button>
                        </div>
                    </div>
                `;
            }
        }

        // 2. Dashboard Welcome Banner + Quick Shortcut Cards + Grid/List Toggle (only on /)
        if (path === '/' && !window.DRACO_ACTIVE_ADDON) {
            const curView = getDashView();
            if (CFG.welcome_banner !== 0) {
                const uname = USER.username || 'Player';
                html += `
                    <div class="draco-hero">
                        <div>
                            <h2>Welcome back, ${esc(uname)}</h2>
                            <p>Monitor status, manage files, and launch tools across your servers.</p>
                        </div>
                        <div class="draco-view-sw">
                            <button type="button" class="draco-vbtn ${curView === 'grid' ? 'active' : ''}" data-view="grid">Grid</button>
                            <button type="button" class="draco-vbtn ${curView === 'list' ? 'active' : ''}" data-view="list">List</button>
                        </div>
                    </div>
                `;
            }

            const shortcuts = Array.isArray(CFG.shortcuts) ? CFG.shortcuts.filter(s => s && s.enabled && s.title) : [];
            if (shortcuts.length) {
                html += `<div class="draco-sc-grid">${shortcuts.map(sc => {
                    const ico = ICONS[sc.icon] || ICONS.globe;
                    const tag = sc.url ? `a href="${esc(sc.url)}" target="_blank" rel="noreferrer"` : 'div';
                    const closeTag = sc.url ? 'a' : 'div';
                    return `<${tag} class="draco-sc-card"><div class="draco-sc-ico">${ico}</div><div><div class="draco-sc-title">${esc(sc.title)}</div><div class="draco-sc-sub">${esc(sc.subtitle || '')}</div></div></${closeTag}>`;
                }).join('')}</div>`;
            }
        }

        stack.innerHTML = html;

        const closeBtn = document.getElementById('dracoAnnClose');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                const key = 'draco_ann_dismiss_' + btoa(unescape(encodeURIComponent(CFG.announcement_text || ''))).slice(0, 20);
                try { localStorage.setItem(key, '1'); } catch (e) {}
                const box = document.getElementById('dracoAnnBox');
                if (box) box.remove();
            });
        }
        stack.querySelectorAll('.draco-vbtn').forEach(btn => {
            btn.addEventListener('click', () => setDashView(btn.dataset.view));
        });
    }

    function findRealPowerButtons(app) {
        const res = { start: null, restart: null, stop: null };
        const btns = app.querySelectorAll('button');
        for (let i = 0; i < btns.length; i++) {
            const t = (btns[i].textContent || '').trim().toLowerCase();
            if (t === 'start') res.start = btns[i];
            else if (t === 'restart') res.restart = btns[i];
            else if (t === 'stop' || t === 'kill') res.stop = btns[i];
        }
        return res;
    }

    function detectServerMeta(app, serverId) {
        const key = 'draco_srv_' + serverId;
        let cached = {};
        try { cached = JSON.parse(sessionStorage.getItem(key) || '{}'); } catch (e) {}
        const h1 = app.querySelector('h1');
        if (h1 && h1.textContent.trim().length > 1) cached.name = h1.textContent.trim();
        const nodes = app.querySelectorAll('p, span, code');
        for (let i = 0; i < nodes.length; i++) {
            const txt = (nodes[i].textContent || '').trim();
            if (/^([a-zA-Z0-9.-]+|\d{1,3}(?:\.\d{1,3}){3}):\d{2,5}$/.test(txt)) {
                cached.ip = txt; break;
            }
        }
        try { sessionStorage.setItem(key, JSON.stringify(cached)); } catch (e) {}
        return { name: cached.name || ('Server ' + serverId), ip: cached.ip || '' };
    }

    // ================= INBUILT OVERVIEW TAB =================
    async function openOverview(serverId) {
        const root = openAddon('overview');
        root.innerHTML = `<div class="da-head"><div><h2 class="da-h1">Server Overview</h2><p class="da-sub">Live summary, power controls, and resource allocation.</p></div><button type="button" class="da-tab" id="ovBack">← Open Console</button></div><div id="ovBody"><div class="da-empty">Loading server telemetry...</div></div>`;
        document.getElementById('ovBack').addEventListener('click', closeAddon);

        async function loadOverview(silent) {
            try {
                const [infoRes, resRes] = await Promise.all([
                    apiFetch(`/api/client/servers/${serverId}`),
                    apiFetch(`/api/client/servers/${serverId}/resources`),
                ]);
                const srv = infoRes.attributes || {};
                const res = resRes.attributes || {};
                const lim = srv.limits || {};
                const cur = res.resources || {};
                const state = (res.current_state || 'offline').toLowerCase();

                const allocs = srv.relationships?.allocations?.data || [];
                const defAlloc = allocs.find(a => a.attributes?.is_default)?.attributes || allocs[0]?.attributes || {};
                const ipStr = defAlloc.ip ? `${defAlloc.ip_alias || defAlloc.ip}:${defAlloc.port}` : 'N/A';

                const memUsed = cur.memory_bytes || 0;
                const memMax  = (lim.memory || 0) * 1048576;
                const memPct  = memMax > 0 ? Math.min(100, Math.round((memUsed / memMax) * 100)) : 0;

                const diskUsed = cur.disk_bytes || 0;
                const diskMax  = (lim.disk || 0) * 1048576;
                const diskPct  = diskMax > 0 ? Math.min(100, Math.round((diskUsed / diskMax) * 100)) : 0;

                const cpuUsed = Number(cur.cpu_absolute || 0);
                const cpuMax  = Number(lim.cpu || 100);
                const cpuPct  = cpuMax > 0 ? Math.min(100, Math.round((cpuUsed / cpuMax) * 100)) : Math.min(100, Math.round(cpuUsed));

                const pillCls = state === 'running' ? 'da-pill-online' : (state === 'starting' ? 'da-pill-starting' : 'da-pill-offline');
                const pillTxt = state === 'running' ? 'Online' : (state === 'starting' ? 'Starting' : 'Offline');

                const body = document.getElementById('ovBody');
                if (!body) return;
                body.innerHTML = `
                    <div class="da-card" style="margin-bottom:14px">
                        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px">
                            <div>
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                                    <h3 style="margin:0;font-size:18px;font-weight:800;color:#fff">${esc(srv.name || 'Server')}</h3>
                                    <span class="da-pill ${pillCls}"><span class="da-dot-live"></span>${pillTxt}</span>
                                </div>
                                <div style="margin-top:6px;font-size:12.5px;color:var(--draco-muted)">
                                    Node: <strong style="color:#fff">${esc(srv.node || 'Default')}</strong> • Address:
                                    <button type="button" id="ovCopyIp" style="background:rgba(255,255,255,.08);border:none;color:#fff;padding:2px 8px;border-radius:6px;font-family:'JetBrains Mono',monospace;font-size:12px;cursor:pointer">${esc(ipStr)}</button>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                <button type="button" class="da-btn da-btn-pill" style="background:#16a34a" data-ov-pwr="start" ${state === 'running' ? 'disabled' : ''}>Start</button>
                                <button type="button" class="da-btn da-btn-pill" style="background:#475569" data-ov-pwr="restart">Restart</button>
                                <button type="button" class="da-btn da-btn-pill da-btn-danger" data-ov-pwr="stop" ${state === 'offline' ? 'disabled' : ''}>Stop</button>
                            </div>
                        </div>
                    </div>

                    <div class="da-grid" style="margin-bottom:14px">
                        <div class="da-card">
                            <div style="display:flex;justify-content:space-between"><span style="font-size:12px;color:var(--draco-muted)">CPU Usage</span><strong style="font-size:13px">${cpuUsed.toFixed(1)}% / ${lim.cpu || '∞'}%</strong></div>
                            <div class="da-prog-track"><div class="da-prog-fill" style="width:${cpuPct}%"></div></div>
                        </div>
                        <div class="da-card">
                            <div style="display:flex;justify-content:space-between"><span style="font-size:12px;color:var(--draco-muted)">Memory (RAM)</span><strong style="font-size:13px">${fmtBytes(memUsed)} / ${lim.memory ? fmtBytes(memMax) : '∞'}</strong></div>
                            <div class="da-prog-track"><div class="da-prog-fill" style="width:${memPct}%"></div></div>
                        </div>
                        <div class="da-card">
                            <div style="display:flex;justify-content:space-between"><span style="font-size:12px;color:var(--draco-muted)">Disk Storage</span><strong style="font-size:13px">${fmtBytes(diskUsed)} / ${lim.disk ? fmtBytes(diskMax) : '∞'}</strong></div>
                            <div class="da-prog-track"><div class="da-prog-fill" style="width:${diskPct}%"></div></div>
                        </div>
                        <div class="da-card">
                            <div style="display:flex;justify-content:space-between"><span style="font-size:12px;color:var(--draco-muted)">Network Traffic</span><strong style="font-size:13px">↓ ${fmtBytes(cur.network_rx_bytes)} • ↑ ${fmtBytes(cur.network_tx_bytes)}</strong></div>
                            <div class="da-prog-track"><div class="da-prog-fill" style="width:100%;opacity:.45"></div></div>
                        </div>
                    </div>

                    <div class="da-card">
                        <div style="font-size:13px;font-weight:700;color:#fff;margin-bottom:4px">Quick Tools</div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px" id="ovQuick"></div>
                    </div>
                `;

                const cp = document.getElementById('ovCopyIp');
                if (cp) cp.addEventListener('click', () => {
                    if (navigator.clipboard) navigator.clipboard.writeText(ipStr);
                    toast('Copied ' + ipStr);
                });

                body.querySelectorAll('[data-ov-pwr]').forEach(btn => {
                    btn.addEventListener('click', async () => {
                        const sig = btn.dataset.ovPwr;
                        btn.disabled = true;
                        try {
                            await apiFetch(`/api/client/servers/${serverId}/power`, { method: 'POST', body: JSON.stringify({ signal: sig }) });
                            toast(`Sent "${sig}" signal to server.`);
                            setTimeout(() => loadOverview(true), 1200);
                        } catch (e) { toast(e.message, true); btn.disabled = false; }
                    });
                });

                const quick = document.getElementById('ovQuick');
                const actions = [
                    { label: 'Console', fn: () => closeAddon() },
                    ...REGISTERED_ADDONS.filter(a => a.id !== 'overview').map(a => ({ label: a.label, fn: () => a.open(serverId) })),
                ];
                quick.innerHTML = actions.map((a, i) => `<button type="button" class="da-tab" data-qi="${i}">${esc(a.label)}</button>`).join('');
                quick.querySelectorAll('[data-qi]').forEach(b => b.addEventListener('click', () => actions[+b.dataset.qi].fn()));
            } catch (err) {
                if (!silent) {
                    const body = document.getElementById('ovBody');
                    if (body) body.innerHTML = `<div class="da-empty">${esc(err.message)}</div>`;
                }
            }
        }

        await loadOverview(false);
        overviewTimer = setInterval(() => {
            if (window.DRACO_ACTIVE_ADDON === 'overview') loadOverview(true);
        }, 5000);
    }

    if (CFG.enable_overview !== 0) {
        registerAddon({ id: 'overview', label: 'Overview', icon: 'overview', open: openOverview });
    }

    // ================= QUICK SEARCH =================
    async function bindQuickSearch(serverItems) {
        const input = document.getElementById('dracoSearchInput');
        const drop  = document.getElementById('dracoSearchDrop');
        if (!input || !drop) return;

        async function loadServersOnce() {
            if (cachedServers !== null) return cachedServers;
            try {
                const res = await apiFetch('/api/client?page=1');
                cachedServers = (res.data || []).map(x => ({
                    id: x.attributes.identifier,
                    name: x.attributes.name,
                }));
            } catch (e) { cachedServers = []; }
            return cachedServers;
        }

        input.addEventListener('focus', async () => {
            await loadServersOnce();
            renderSearch();
        });
        input.addEventListener('input', renderSearch);
        document.addEventListener('click', e => {
            if (!e.target.closest('.draco-search-wrap')) drop.classList.remove('open');
        });

        function renderSearch() {
            const q = input.value.trim().toLowerCase();
            if (!q) { drop.classList.remove('open'); return; }
            const results = [];
            (serverItems || []).forEach(it => {
                if (it.label.toLowerCase().includes(q)) results.push({ label: it.label, tag: 'Tab', act: it.trigger });
            });
            (cachedServers || []).forEach(s => {
                if (s.name.toLowerCase().includes(q) || s.id.toLowerCase().includes(q)) {
                    results.push({ label: s.name, tag: 'Server', href: '/server/' + s.id });
                }
            });
            if (!results.length) {
                drop.innerHTML = `<div class="draco-search-item" style="opacity:.6">No matches for "${esc(q)}"</div>`;
            } else {
                drop.innerHTML = results.slice(0, 8).map((r, i) => `
                    <a class="draco-search-item" data-si="${i}" ${r.href ? `href="${esc(r.href)}"` : 'href="#"'}>
                        <span>${esc(r.label)}</span><span class="draco-search-tag">${esc(r.tag)}</span>
                    </a>
                `).join('');
                drop.querySelectorAll('[data-si]').forEach(el => {
                    const r = results[+el.dataset.si];
                    el.addEventListener('click', e => {
                        drop.classList.remove('open');
                        input.value = '';
                        if (r.act) { e.preventDefault(); r.act(); }
                    });
                });
            }
            drop.classList.add('open');
        }
    }

    // ================= SURFACE CLASSIFIER & SHELL BUILDER =================
    function classifySurface(bg) {
        if (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') return null;
        const m = bg.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?/);
        if (!m) return null;
        const r = +m[1], g = +m[2], b = +m[3], a = m[4] === undefined ? 1 : +m[4];
        if (a < 0.7) return null;
        if (window.location.pathname.startsWith('/auth') && r > 235 && g > 235 && b > 235) return 'login-card';
        const isNeutralDark = r >= 14 && r <= 88 && g >= 20 && g <= 98 && b >= 26 && b <= 118 && (b - r) >= -2 && (b - r) <= 40 && Math.abs(g - r) <= 24;
        if (!isNeutralDark) return null;
        return (r + g + b) < 115 ? 'panel-deep' : 'panel-card';
    }

    function buildShell(app) {
        const path = window.location.pathname;
        const isAuth = path.startsWith('/auth');
        const layoutNum = String(CFG.login_layout || 2);

        document.documentElement.classList.toggle('draco-auth-page', isAuth);
        document.documentElement.setAttribute('data-draco-login-layout', layoutNum);

        if (isAuth) {
            document.documentElement.classList.remove('draco-shell-active', 'draco-addon-open');
            ['draco-sidebar', 'draco-topbar', 'draco-top-stack', 'draco-footer', 'draco-backdrop', 'draco-addon-root'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.display = 'none';
            });
            if (layoutNum === '2' && !document.getElementById('draco-login-split')) {
                const sp = document.createElement('div');
                sp.id = 'draco-login-split';
                sp.innerHTML = `<h1 class="draco-split-title">${esc(CFG.login_welcome_title || 'Welcome Back')}</h1><p class="draco-split-text">${esc(CFG.login_welcome_text || '')}</p>`;
                document.body.appendChild(sp);
            } else if (layoutNum !== '2') {
                const old = document.getElementById('draco-login-split');
                if (old) old.remove();
            }
            return;
        }

        const oldSplit = document.getElementById('draco-login-split');
        if (oldSplit) oldSplit.remove();

        ensureShellContainers();
        document.documentElement.classList.add('draco-shell-active');
        ['draco-sidebar', 'draco-topbar', 'draco-top-stack', 'draco-footer'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.display = '';
        });

        const logo = document.getElementById('logo');
        let realTopbar = null;
        if (logo && logo.parentElement && logo.parentElement.parentElement) {
            realTopbar = logo.parentElement.parentElement;
            realTopbar.setAttribute('data-draco-native', 'topbar');
        }

        const subAnchor = app.querySelector('a[href$="/files"], a[href$="/startup"], a[href$="/settings"], a[href$="/databases"], a[href="/account/api"], a[href="/account/ssh"]');
        let realLinks = [];
        if (subAnchor && subAnchor.parentElement && subAnchor.parentElement.parentElement) {
            subAnchor.parentElement.parentElement.setAttribute('data-draco-native', 'subnav');
            realLinks = Array.from(subAnchor.parentElement.querySelectorAll(':scope > a'));
        }

        const adminAnchor = realTopbar ? realTopbar.querySelector('a[href="/admin"]') : null;
        const accountAnchor = realTopbar ? realTopbar.querySelector('a[href="/account"]') : null;
        const logoutBtn = realTopbar ? Array.from(realTopbar.querySelectorAll('button')).pop() : null;

        const serverMatch = path.match(/^\/server\/([^/]+)/);
        const serverId = serverMatch ? serverMatch[1] : null;
        const serverMeta = serverId ? detectServerMeta(app, serverId) : null;
        const powerBtns = serverId ? findRealPowerButtons(app) : { start: null, restart: null, stop: null };
        const activeAddon = window.DRACO_ACTIVE_ADDON || '';

        const sig = JSON.stringify({
            path, serverMeta, hasAdmin: !!adminAnchor, activeAddon,
            addonIds: REGISTERED_ADDONS.map(a => a.id),
            p: [powerBtns.start ? !powerBtns.start.disabled : -1, powerBtns.restart ? !powerBtns.restart.disabled : -1, powerBtns.stop ? !powerBtns.stop.disabled : -1],
            links: realLinks.map(a => (a.getAttribute('href') || '') + '|' + a.textContent.trim() + '|' + a.classList.contains('active')),
        });
        if (sig === lastSig) return;
        lastSig = sig;

        renderTopStack(path);

        // Topbar
        const tb = document.getElementById('draco-topbar');
        tb.innerHTML = `
            <div class="draco-tb-left">
                <button type="button" class="draco-tb-burger" id="dracoBurger" aria-label="Menu">${ICONS.burger}</button>
                <div class="draco-search-wrap">
                    <span class="draco-search-ico">${ICONS.search}</span>
                    <input type="text" class="draco-search-in" id="dracoSearchInput" placeholder="Search servers & tools..." autocomplete="off">
                    <div class="draco-search-drop" id="dracoSearchDrop"></div>
                </div>
            </div>
            <div class="draco-tb-right">
                ${CFG.nav_discord ? `<a class="draco-tb-link" href="${esc(CFG.nav_discord)}" target="_blank" rel="noreferrer">Discord</a>` : ''}
                ${CFG.nav_store ? `<a class="draco-tb-link" href="${esc(CFG.nav_store)}" target="_blank" rel="noreferrer">Store</a>` : ''}
                ${CFG.nav_status ? `<a class="draco-tb-link" href="${esc(CFG.nav_status)}" target="_blank" rel="noreferrer">Status</a>` : ''}
                ${CFG.nav_support ? `<a class="draco-tb-link" href="${esc(CFG.nav_support)}" target="_blank" rel="noreferrer">Support</a>` : ''}
                ${adminAnchor ? `<a class="draco-tb-pill" href="/admin">${ICONS.admin}<span>Admin</span></a>` : ''}
            </div>
        `;
        document.getElementById('dracoBurger').addEventListener('click', () => setMobileMenu(!mobileOpen));

        // Sidebar Items (Home + Server in exact target order, Subdomain excluded)
        const homeItems = [
            { key: 'menu', label: 'Menu', href: '/', icon: ICONS.menu, active: path === '/' && !activeAddon, trigger: () => { closeAddon(); if (logo && logo.querySelector('a')) logo.querySelector('a').click(); else window.location.href = '/'; } },
            { key: 'account', label: 'Account', href: '/account', icon: ICONS.account, active: path.startsWith('/account') && !activeAddon, trigger: () => { closeAddon(); if (accountAnchor) accountAnchor.click(); else window.location.href = '/account'; } },
        ];

        let serverItems = [];
        if (serverId) {
            realLinks.forEach(a => {
                const href = a.getAttribute('href') || '';
                const label = a.textContent.trim();
                if (label.toLowerCase().includes('subdomain')) return; // Explicitly exclude Subdomain
                const key = detectNavKey(href, label);
                const isAct = !activeAddon && (a.classList.contains('active') || a.getAttribute('aria-current') === 'page' || path === href);
                serverItems.push({
                    order: SERVER_ORDER[key] || 50,
                    label, href, icon: ICONS[key] || ICONS.console, active: isAct,
                    trigger: () => { closeAddon(); a.click(); },
                });
            });
            REGISTERED_ADDONS.forEach(ad => {
                serverItems.push({
                    order: SERVER_ORDER[ad.id] || 40,
                    label: ad.label, href: '#draco-' + ad.id, icon: ICONS[ad.icon] || ICONS.plugins,
                    active: activeAddon === ad.id,
                    trigger: () => ad.open(serverId),
                });
            });
            serverItems.sort((a, b) => a.order - b.order);
        } else if (adminAnchor) {
            serverItems.push({ label: 'Admin Panel', href: '/admin', icon: ICONS.admin, active: false, external: true });
            serverItems.push({ label: 'Edit Theme', href: '/admin/draco', icon: ICONS.properties, active: false, external: true });
        }

        const pName = CFG.panel_name || 'Draco Panel';
        const brandInner = CFG.logo_url
            ? `<img src="${esc(CFG.logo_url)}" class="draco-sb-logo-img" alt=""><span class="draco-sb-brand-text">${esc(pName)}</span>`
            : `<span class="draco-sb-badge">${esc(pName.charAt(0).toUpperCase())}</span><span class="draco-sb-brand-text">${esc(pName)}</span>`;

        const srvHeader = serverMeta ? `
            <div class="draco-srv-card">
                <div class="draco-srv-name" title="${esc(serverMeta.name)}">${esc(serverMeta.name)}</div>
                ${serverMeta.ip ? `<button type="button" class="draco-srv-ip" id="dracoCopyIp">${esc(serverMeta.ip)}</button>` : ''}
                <div class="draco-power-row">
                    <button type="button" class="draco-pwr start" data-pwr="start" ${!powerBtns.start || powerBtns.start.disabled ? 'disabled' : ''}>Start</button>
                    <button type="button" class="draco-pwr restart" data-pwr="restart" ${!powerBtns.restart || powerBtns.restart.disabled ? 'disabled' : ''}>↻</button>
                    <button type="button" class="draco-pwr stop" data-pwr="stop" ${!powerBtns.stop || powerBtns.stop.disabled ? 'disabled' : ''}>Stop</button>
                </div>
            </div>
        ` : '';

        const renderList = (arr, grp) => arr.map((it, idx) => `
            <a href="${esc(it.href)}" class="draco-sb-link ${it.active ? 'active' : ''}" data-grp="${grp}" data-idx="${idx}" title="${esc(it.label)}">
                ${it.icon}<span>${esc(it.label)}</span>
            </a>
        `).join('');

        const sb = document.getElementById('draco-sidebar');
        sb.innerHTML = `
            <div class="draco-sb-brand-row">
                <a href="/" class="draco-sb-brand" id="dracoBrand">${brandInner}</a>
                <button type="button" class="draco-sb-collapse" id="dracoCollapseBtn" title="Toggle Sidebar">${ICONS.collapse}</button>
            </div>
            ${srvHeader}
            <nav class="draco-sb-nav">
                <div class="draco-sb-cat">Home</div>
                ${renderList(homeItems, 'home')}
                ${serverItems.length ? `<div class="draco-sb-cat">${serverId ? 'Server' : 'Administration'}</div>${renderList(serverItems, 'srv')}` : ''}
            </nav>
            <div class="draco-sb-footer">
                <a href="/account" class="draco-sb-account" id="dracoFootAcc">${ICONS.account}<span>${esc(USER.username || 'Account')}</span></a>
                <button type="button" class="draco-sb-logout" id="dracoFootOut" title="Sign Out">${ICONS.logout}</button>
            </div>
        `;

        document.getElementById('dracoCollapseBtn').addEventListener('click', () => {
            const c = document.documentElement.classList.toggle('draco-sb-collapsed');
            try { localStorage.setItem('draco_sb_collapsed', c ? '1' : '0'); } catch (e) {}
        });
        document.getElementById('dracoBrand').addEventListener('click', e => {
            e.preventDefault(); homeItems[0].trigger(); setMobileMenu(false);
        });
        document.getElementById('dracoFootAcc').addEventListener('click', e => {
            e.preventDefault(); homeItems[1].trigger(); setMobileMenu(false);
        });
        document.getElementById('dracoFootOut').addEventListener('click', () => { if (logoutBtn) logoutBtn.click(); });

        sb.querySelectorAll('.draco-sb-link').forEach(el => {
            const arr = el.dataset.grp === 'home' ? homeItems : serverItems;
            const item = arr[+el.dataset.idx];
            el.addEventListener('click', e => {
                if (!item.external && item.trigger) {
                    e.preventDefault();
                    item.trigger();
                }
                setMobileMenu(false);
            });
        });

        const cp = document.getElementById('dracoCopyIp');
        if (cp && serverMeta && serverMeta.ip) {
            cp.addEventListener('click', () => {
                if (navigator.clipboard) navigator.clipboard.writeText(serverMeta.ip);
                toast('Copied ' + serverMeta.ip);
            });
        }
        sb.querySelectorAll('.draco-pwr').forEach(btn => {
            btn.addEventListener('click', () => {
                const target = findRealPowerButtons(app)[btn.dataset.pwr];
                if (target && !target.disabled) target.click();
            });
        });

        bindQuickSearch(serverItems);
    }

    function applyDOM() {
        scheduled = false;
        const app = document.getElementById('app');
        if (!app) return;

        buildShell(app);

        if (window.location.pathname === '/') {
            const cards = app.querySelectorAll('a[href^="/server/"]');
            if (cards.length > 0) {
                const parent = cards[0].parentElement;
                if (parent) {
                    parent.setAttribute('data-draco', 'server-grid');
                    parent.setAttribute('data-draco-view', getDashView());
                }
                cards.forEach(c => c.setAttribute('data-draco', 'server-card'));
            }
        }

        const vw = window.innerWidth, vh = window.innerHeight;
        const nodes = app.querySelectorAll('div, section, form, article');
        for (let i = 0; i < nodes.length; i++) {
            const el = nodes[i];
            if (el.hasAttribute('data-draco') || el.hasAttribute('data-draco-native')) continue;
            if (el.closest('.xterm') || el.closest('.CodeMirror') || el.closest('.ace_editor')) continue;
            const rect = el.getBoundingClientRect();
            if (rect.width < 80 || rect.height < 30) continue;
            if (rect.width >= vw - 4 && rect.height >= vh - 4) {
                el.setAttribute('data-draco', 'root-wrap');
                continue;
            }
            const kind = classifySurface(getComputedStyle(el).backgroundColor);
            if (kind) el.setAttribute('data-draco', kind);
        }
    }

    function schedule() {
        if (!scheduled) { scheduled = true; requestAnimationFrame(applyDOM); }
    }

    // Hook SPA history transitions so URL switches immediately update shell & close addons
    const origPush = history.pushState;
    history.pushState = function () {
        const ret = origPush.apply(this, arguments);
        if (window.DRACO_ACTIVE_ADDON) closeAddon();
        else refreshShell();
        return ret;
    };
    window.addEventListener('popstate', () => {
        if (window.DRACO_ACTIVE_ADDON) closeAddon();
        else refreshShell();
    });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', schedule);
    else schedule();

    new MutationObserver(mutations => {
        for (let i = 0; i < mutations.length; i++) {
            const t = mutations[i].target;
            if (t && t.nodeType === 1 && t.closest('#draco-sidebar, #draco-topbar, #draco-top-stack, #draco-footer, #draco-addon-root')) continue;
            schedule();
            break;
        }
    }).observe(document.documentElement, { childList: true, subtree: true });

    window.addEventListener('resize', schedule);
})();
// END draco.js
