(() => {
    'use strict';
    const root = document.querySelector('#wd-measure');
    if (!root || !window.HTMLDialogElement) return;
    const cfg = JSON.parse(root.dataset.config);
    const dialog = root.querySelector('dialog');
    const status = root.querySelector('[role=status]');
    const key = 'wd_stats_v1=';
    function read() {
        try {
            const item = document.cookie.split('; ').find(x => x.startsWith(key));
            const state = JSON.parse(decodeURIComponent(item.slice(key.length)));
            if (state.exp === cfg.expiry && state.exp * 1000 > Date.now()) return state;
        } catch { /* Missing or disabled storage. */ }
        return null;
    }
    function write(state) {
        try {
            document.cookie = key + encodeURIComponent(JSON.stringify(state)) +
                '; Path=/; SameSite=Lax; Expires=' + new Date(cfg.expiry * 1000).toUTCString() +
                (location.protocol === 'https:' ? '; Secure' : '');
            return read()?.yes === state.yes;
        } catch { return false; }
    }
    const sent = new Set();
    function send(metric, extra = {}) {
        if (sent.has(metric) || !read()?.yes) return;
        sent.add(metric);
        const body = new URLSearchParams({action:'wd_stats', article:cfg.id, token:cfg.token, metric, ...extra});
        fetch(cfg.url, {method:'POST', credentials:'same-origin', keepalive:true, body}).catch(() => {});
    }
    let elapsed = 0, depth = 0, previous = performance.now(), stopped = false;
    const article = document.querySelector('.wp-block-post-content,.entry-content,article,main');
    function resetClock() { previous = performance.now(); }
    document.addEventListener('visibilitychange', resetClock);
    function tick() {
        const now = performance.now();
        const delta = Math.min(now - previous, 1250);
        previous = now;
        if (stopped || document.hidden) return;
        if (!read()?.yes) { clearInterval(timer); return; }
        elapsed += delta;
        if (elapsed < 3000) return;
        if (!sent.has('views')) {
            const state = read();
            if (!state?.yes) return;
            const minute = Math.floor(Date.now() / 60000);
            if (state.minute !== minute) { state.minute = minute; state.rate = 0; }
            if (state.rate >= 12) {
                stopped = true;
                send('excess');
                return;
            }
            state.rate++;
            const fresh = !state.pages.includes(cfg.id);
            if (fresh) state.pages = [...state.pages.slice(-99), cfg.id];
            state.n++;
            if (!write(state)) return;
            send('views', {n:state.n, newpage:fresh ? 1 : 0});
        }
        if (!article || !cfg.id) return;
        const rect = article.getBoundingClientRect();
        if (rect.height > 0 && rect.top < innerHeight && rect.bottom > 0)
            depth = Math.max(depth, (innerHeight - rect.top) / rect.height);
        if (elapsed >= 15000) send('interested');
        if (elapsed >= 30000 && depth >= 0.5) send('engaged');
        if (elapsed >= 60000 && depth >= 0.99) send('endread');
    }
    document.addEventListener('click', e => {
        if (!e.isTrusted || !sent.has('views') || !article?.contains(e.target)) return;
        const a = e.target.closest('a[href]');
        if (!a) return;
        if (/maps\.app\.goo\.gl|google\.[a-z.]+\/maps|maps\.google\.|openstreetmap\.org|(?:karte|map)[^/]*\.(jpg|webp|png)/i.test(a.href)) send('maps');
        if (/topo/i.test(a.href + ' ' + a.textContent)) send('topos');
    });
    let timer;
    function start() {
        clearInterval(timer);
        resetClock();
        timer = setInterval(tick, 500);
    }
    root.querySelector('#wd-settings').onclick = () => {
        root.querySelector('#wd-no').textContent = read()?.yes ? 'Widerrufen' : 'Ablehnen';
        dialog.showModal();
    };
    function choose(yes) {
        clearInterval(timer);
        const state = yes && read()?.yes ? read() : {exp:cfg.expiry, yes, pages:[], rate:0, n:0};
        const saved = write(state);
        if (!yes) { elapsed = depth = 0; stopped = false; }
        if (saved && yes) start();
        status.textContent = !saved ? ' Auswahl konnte nicht gespeichert werden.' :
            yes ? ' Lesestatistik aktiv.' : ' Lesestatistik aus.';
        dialog.close();
    }
    root.querySelector('#wd-no').onclick = () => choose(false);
    root.querySelector('#wd-yes').onclick = () => choose(true);
    const state = read();
    if (state?.yes) start();
    else if (!state && !cfg.privacy && !document.hidden) dialog.showModal();
})();
