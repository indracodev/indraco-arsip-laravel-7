/* Display preferences, applied before first paint (loaded in <head>, not deferred). PER ACCOUNT
   (owner request 2026-11-30): pages after login show only the user's own choices, rendered by
   layouts/app on <html data-user-prefs>, and never read or write the browser's localStorage, so
   one user's font/theme can't change another user's screen on a shared PC:
   - font size: data-user-font-size (users.font_size, 10-26px), else data-font-size (14px);
   - theme: data-user-theme (users.theme) light | dark | system, else light (owner decision).
     One-click toggle: any [data-theme-toggle] button or Alt+T switches light <-> dark and saves
     it to the account at once (POST /profile/display); "dms-theme" keeps the settings modal in sync;
   - the login page uses the theme of the last user on this PC (owner decision 2026-11-30): every
     page after login and every saved theme writes localStorage "dms_login_theme", read ONLY by
     pages without login (first time: light); its own toggle changes that key too. Pages after
     login never read it.
   Keys older versions kept per browser (app_font_size, dms_theme, theme, dms_sound, sound_enabled,
   dms_layout) are removed on the first page after login.
   window.dmsPrefs.setFont(px) / setTheme(choice) / toggleTheme() / saveToAccount(fields) (app.js). */
(function () {
    var root = document.documentElement;
    var system = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    var account = root.hasAttribute('data-user-prefs');
    var stored = account ? { font: root.getAttribute('data-user-font-size'), theme: root.getAttribute('data-user-theme') } : {};
    try {
        if (account) {
            ['app_font_size', 'dms_theme', 'theme', 'dms_sound', 'sound_enabled', 'dms_layout'].forEach(function (key) { localStorage.removeItem(key); });
        } else {
            stored.theme = localStorage.getItem('dms_login_theme');
        }
    } catch (e) { /* storage blocked: keep the defaults */ }

    var prefs = window.dmsPrefs = {
        font: 14,
        theme: 'light',
        setFont: function (size) {
            var px = parseInt(size, 10);
            if (px >= 10 && px <= 26) {
                prefs.font = px;
                root.style.fontSize = px + 'px';
                prefs.fit();
            }
        },
        setTheme: function (choice) {
            prefs.theme = choice === 'light' || choice === 'dark' ? choice : 'system';
            var dark = prefs.theme === 'dark' || (prefs.theme === 'system' && !!system && system.matches);
            root.setAttribute('data-theme', dark ? 'dark' : 'light');
            prefs.label();
            prefs.syncImages();
        },
        /* Top bar / login button / Alt+T: the opposite of what is shown now, stored immediately. */
        toggleTheme: function () {
            var choice = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            prefs.setTheme(choice);
            if (account) {
                prefs.saveToAccount({ theme: choice });
            } else {
                prefs.rememberForLogin(choice);
            }
            window.dispatchEvent(new CustomEvent('dms-theme', { detail: choice }));
        },
        /* POST /profile/display; resolves true when saved. The <html> data-user-* attributes follow,
           so the page keeps showing the saved values. */
        saveToAccount: function (fields) {
            var token = document.querySelector('meta[name="csrf-token"]');
            if (!account || !token || !window.fetch) { return Promise.resolve(false); }
            return fetch('/profile/display', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token.content },
                body: JSON.stringify(fields)
            }).then(function (res) {
                if (!res.ok) { return false; }
                if (fields.theme) { prefs.rememberForLogin(fields.theme); }
                var names = { font_size: 'data-user-font-size', theme: 'data-user-theme', notification_sound: 'data-user-sound' };
                Object.keys(fields).forEach(function (key) {
                    root.setAttribute(names[key], key === 'notification_sound' ? (fields[key] ? '1' : '0') : String(fields[key]));
                });
                return true;
            }).catch(function () { return false; });
        },
        label: function () {
            var text = root.getAttribute('data-theme') === 'dark' ? 'Ganti ke mode terang (Alt+T)' : 'Ganti ke mode gelap (Alt+T)';
            document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
                button.setAttribute('aria-label', text);
                button.setAttribute('title', text);
            });
        },
        /* The login page on this PC shows the last user's theme (pages without login only). */
        rememberForLogin: function (theme) {
            try { localStorage.setItem('dms_login_theme', theme); } catch (e) { /* storage blocked */ }
        },
        /* Swap theme-aware images (<img data-img-src-light="..." data-img-src-dark="...">). */
        syncImages: function () {
            var attr = root.getAttribute('data-theme') === 'dark' ? 'data-img-src-dark' : 'data-img-src-light';
            document.querySelectorAll('img[data-img-src-light][data-img-src-dark]').forEach(function (img) {
                var next = img.getAttribute(attr);
                if (next && img.getAttribute('src') !== next) { img.setAttribute('src', next); }
            });
        },
        /* Breakpoint classes in rem (width x 14 / font size), see public/css/layout.css. */
        fit: function () {
            var width = window.innerWidth * 14 / prefs.font;
            [['sm', 320], ['md', 768], ['lg', 1024]].forEach(function (bp) {
                root.classList.toggle('bp-' + bp[0], width >= bp[1]);
                root.classList.toggle('bp-lt-' + bp[0], width < bp[1]);
            });
        }
    };

    prefs.setFont(root.getAttribute('data-font-size') || '14px');
    prefs.setFont(stored.font);
    prefs.fit();
    prefs.setTheme(stored.theme || 'light'); /* nothing stored = light (owner decision), not the OS theme */
    if (account) { prefs.rememberForLogin(prefs.theme); }
    window.addEventListener('resize', prefs.fit);
    document.addEventListener('DOMContentLoaded', function () {
        prefs.label();
        prefs.syncImages();
    });
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-theme-toggle]')) { prefs.toggleTheme(); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.altKey && !e.ctrlKey && !e.metaKey && (e.key === 't' || e.key === 'T')) {
            e.preventDefault();
            prefs.toggleTheme();
        }
    });
    if (system && system.addEventListener) {
        system.addEventListener('change', function () { prefs.setTheme(prefs.theme); });
    }
})();
