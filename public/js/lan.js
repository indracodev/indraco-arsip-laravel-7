/* LAN status dot in the top bar: GET /api/health/ping (answered by Caddy, no PHP/DB) every 5 s.
   Polling stops while the tab is hidden (visibilitychange) and resumes with an immediate ping.
   Watchdog (Laravel 7 head_assets, desktop client): after 3 failed pings in a row a full-screen
   "Sambungan Server Terputus" overlay covers the page WITHOUT reloading it, so a half-typed form stays
   as it is; it keeps pinging, "Hubungkan Sekarang" pings at once, and it disappears on the first answer. */
(function () {
    var INTERVAL = 5000;
    var TIMEOUT = 4000;
    var el = null;
    var timer = null;
    var busy = false;
    var failed = 0;
    var overlay = null;

    function showOverlay() {
        if (overlay) { return; }
        overlay = document.createElement('div');
        overlay.className = 'offline';
        overlay.setAttribute('role', 'alertdialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-labelledby', 'offline-title');
        overlay.innerHTML = '<div class="offline__card card stack">'
            + '<h2 class="offline__title" id="offline-title">Sambungan Server Terputus</h2>'
            + '<span class="badge badge--danger">Jalur: Tidak Terhubung</span>'
            + '<p class="text-muted">Layanan arsip tidak merespons (server mati atau kabel jaringan terlepas). Data input formulir Anda tetap aman di halaman ini. Mencoba menghubungkan kembali otomatis setiap 5 detik...</p>'
            + '<button type="button" class="btn btn--primary" data-offline-retry>Hubungkan Sekarang</button></div>';
        overlay.querySelector('[data-offline-retry]').addEventListener('click', function (e) {
            e.currentTarget.textContent = 'Menghubungkan...';
            if (timer) { clearTimeout(timer); timer = null; }
            ping();
        });
        document.body.appendChild(overlay);
        overlay.querySelector('[data-offline-retry]').focus();
    }

    function hideOverlay() {
        if (overlay) { overlay.remove(); overlay = null; }
    }

    function show(state, text) {
        el.className = 'lan lan--' + state;
        el.querySelector('.lan__text').textContent = text;
        el.title = 'Koneksi server: ' + text;
    }

    function ping() {
        timer = null;
        if (document.hidden || busy) { return; }
        busy = true;
        var started = Date.now();
        var controller = window.AbortController ? new AbortController() : null;
        var abort = controller ? setTimeout(function () { controller.abort(); }, TIMEOUT) : null;
        fetch('/api/health/ping?_=' + started, { cache: 'no-store', credentials: 'omit', signal: controller ? controller.signal : undefined })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                var ms = Date.now() - started;
                var threshold = parseInt(el.getAttribute('data-threshold'), 10) || 500;
                show(ms > threshold ? 'slow' : 'ok', 'LAN ' + ms + ' ms');
                failed = 0;
                hideOverlay();
            })
            .catch(function () {
                show('down', 'Terputus');
                failed++;
                if (failed >= 3) { showOverlay(); }
                var retry = overlay && overlay.querySelector('[data-offline-retry]');
                if (retry) { retry.textContent = 'Hubungkan Sekarang'; }
            })
            .then(function () {
                if (abort) { clearTimeout(abort); }
                busy = false;
                schedule();
            });
    }

    function schedule() {
        if (!timer && !document.hidden) { timer = setTimeout(ping, INTERVAL); }
    }

    document.addEventListener('DOMContentLoaded', function () {
        el = document.querySelector('[data-lan]');
        if (!el) { return; }
        ping();
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                if (timer) { clearTimeout(timer); timer = null; }
            } else if (!timer) {
                ping();
            }
        });
    });
})();
