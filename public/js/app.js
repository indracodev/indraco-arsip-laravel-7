/* Shell behaviour shared by every page (deferred, before Alpine). */
(function () {
    /* Desktop client (DMS-Indraco-Client.exe, Laravel 7 head_assets): ?dms_client=desktop marks this
       browser for a day, and the current page is remembered so the client reopens it after a reconnect. */
    try {
        if (location.search.indexOf('dms_client=desktop') !== -1) {
            document.cookie = 'dms_client=desktop; path=/; max-age=86400; SameSite=Lax';
        }
        if (!/^\/(login|logout)?$/.test(location.pathname)) {
            localStorage.setItem('indraco_dms_last_active_path', location.pathname + location.search);
        }
        /* A form's browser autosave is removed only after the server saved that form (meta from the redirect). */
        var clear = document.querySelector('meta[name="dms-clear-draft"]');
        if (clear && /^dms_draft_[a-z_]+$/.test(clear.content)) { localStorage.removeItem(clear.content); }
    } catch (e) { /* storage blocked */ }

    /* Anti double-submit: disable the submit buttons and show a spinner on the one used.
       A disabled button is left out of the submitted data, so the clicked button's name=value
       (e.g. submit_action=draft) is copied into a hidden input first. */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var submitter = e.submitter || form.querySelector('[type="submit"]');
        /* A submit into another frame (Form Pengajuan preview modal) leaves this page as it is: nothing to lock. */
        if (e.defaultPrevented || form.hasAttribute('data-no-lock') || (submitter && submitter.hasAttribute('formtarget'))) { return; }
        var copy = form.querySelector('input[data-submitter-copy]');
        if (copy) { copy.remove(); }
        if (submitter && submitter.name) {
            copy = document.createElement('input');
            copy.type = 'hidden';
            copy.name = submitter.name;
            copy.value = submitter.value;
            copy.setAttribute('data-submitter-copy', '');
            form.appendChild(copy);
        }
        form.querySelectorAll('[type="submit"]').forEach(function (button) { button.disabled = true; });
        if (submitter) { submitter.classList.add('is-loading'); }
    });

    /* Loading skeleton (components/skeleton.css): n rows of grey bars, for a modal, a panel or the next page. */
    window.dmsSkeleton = function (rows) {
        var box = document.createElement('div');
        box.className = 'skel';
        box.setAttribute('role', 'status');
        box.setAttribute('aria-label', 'Memuat...');
        for (var i = 0; i < rows; i++) {
            var row = document.createElement('div');
            row.className = 'skel__row';
            for (var j = 0; j < 4; j++) { row.appendChild(document.createElement('i')); }
            box.appendChild(row);
        }
        return box;
    };

    /* Skeleton of the next page over the content area: title, filter card, table. Header and menu stay visible. */
    var skeletonPage = null;
    function showSkeleton() {
        var main = document.querySelector('.main'), bar = document.querySelector('.bp-lg .topnav') || document.querySelector('.topbar');
        if (!main || !bar) { return; }
        if (!skeletonPage) {
            skeletonPage = document.createElement('div');
            skeletonPage.className = 'skel-page';
            var title = window.dmsSkeleton(1), filter = window.dmsSkeleton(1);
            title.firstChild.classList.add('skel__row--title');
            filter.firstChild.classList.add('skel__row--lg');
            [title, filter, window.dmsSkeleton(14)].forEach(function (part) { skeletonPage.appendChild(part); });
            document.body.appendChild(skeletonPage);
        }
        skeletonPage.style.top = Math.max(bar.getBoundingClientRect().bottom, main.getBoundingClientRect().top) + 'px';
    }

    /* Page-load state (html.is-navigating): skeleton + progress cursor + a layer that blocks further clicks
       while the browser waits for the next page (links, GET filters, form posts, reloads all fire beforeunload).
       Downloads keep the page, so they are skipped; anything else unexpected clears itself after 8 s. */
    var navTimer = null, downloading = false;
    var isDownload = function (url) { return /\/download(\?|$)|\/template(\?|$)|\/export-csv\/|\/backup-database(-sql)?(\?|$)/.test(url || ''); };
    document.addEventListener('click', function (e) {
        var link = e.target.closest && e.target.closest('a[href]');
        downloading = !!link && (link.hasAttribute('download') || isDownload(link.href));
    }, true);
    document.addEventListener('submit', function (e) { downloading = isDownload(e.target.action); }, true);
    window.addEventListener('beforeunload', function (e) {
        if (downloading) { downloading = false; return; }
        /* Laravel 7 head_assets: a form with unsent input (window.dmsUnsaved, set by that form) asks before the page
           is left or reloaded; no loading layer then, the user may stay. The typed data is also kept by autosave. */
        if (window.dmsUnsaved && window.dmsUnsaved()) {
            e.preventDefault();
            e.returnValue = 'Data pengajuan formulir belum disimpan ke server. Apakah Anda yakin ingin meninggalkan atau memuat ulang halaman?';
            return;
        }
        showSkeleton();
        document.documentElement.classList.add('is-navigating');
        clearTimeout(navTimer);
        navTimer = setTimeout(function () { document.documentElement.classList.remove('is-navigating'); }, 8000);
    });

    /* Back/forward cache: a page restored from history must not keep locked buttons. */
    window.addEventListener('pageshow', function (e) {
        document.documentElement.classList.remove('is-navigating');
        if (!e.persisted) { return; }
        document.querySelectorAll('form [type="submit"]').forEach(function (button) {
            button.disabled = false;
            button.classList.remove('is-loading');
        });
    });

    /* F1 (Laravel 7 login / desktop shell): the keyboard shortcuts of the application. */
    var HELP = [
        '[F1]  Buka panduan pintasan ini',
        '[F2]  Buat Draft Pengajuan Box baru (Katalog)',
        '[F5]  Muat ulang data halaman',
        '[F9]  Cetak Label sesuai filter (Katalog) / Pengaturan Tampilan (halaman lain)',
        '[Ctrl + K]  Cari cepat box / arsip / rak',
        '[Ctrl + P]  Cetak dokumen yang sedang dipratinjau',
        '[Alt + T]  Ganti tema terang / gelap',
        '[Alt + E] / [Alt + P]  Kolom email / password (halaman login)',
        '[F]  Layar penuh pratinjau berkas',
        '[Enter]  Kirim form',
        '[Esc]  Tutup modal / kembali'
    ].join('\n');

    /* Keyboard shortcuts kept from Laravel 7: an element with data-shortcut="F2" is clicked on F2; Ctrl+K focuses topbar search. */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'F1' && !e.ctrlKey && !e.altKey && window.showAlertModal) {
            e.preventDefault();
            window.showAlertModal(HELP, 'Bantuan & Pintasan Keyboard (F1)', 'info');
            return;
        }
        if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'k') {
            var search = document.getElementById('topbar-search');
            if (search && search.offsetParent !== null) {
                e.preventDefault();
                search.focus();
                search.select();
            }
            return;
        }
        /* Laravel 7: Ctrl+F focuses the page's own filter box (the one whose placeholder promises "(Ctrl+F)"). */
        if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'f') {
            var filter = document.querySelector('main input[placeholder*="(Ctrl+F)"]');
            if (filter && filter.offsetParent !== null) {
                e.preventDefault();
                filter.focus();
                filter.select();
            }
            return;
        }
        if (document.body.classList.contains('modal-open') || e.ctrlKey || e.altKey || e.metaKey) { return; }
        var target = document.querySelector('[data-shortcut="' + e.key + '"]');
        /* Laravel 7: F9 opens the settings where no page action owns it (the catalog's is "Cetak Label"). */
        if (!target && e.key === 'F9' && document.getElementById('settings-modal')) {
            e.preventDefault();
            window.dmsModal.open('settings-modal');
            return;
        }
        if (!target) { return; }
        var typing = /^(INPUT|SELECT|TEXTAREA)$/.test(document.activeElement && document.activeElement.tagName);
        if (e.key === 'Escape' && (typing || document.body.classList.contains('is-drawer-open'))) { return; }
        e.preventDefault();
        target.click();
    });

    /* Caps Lock warning under a password field (Laravel 7 login), the [data-capslock] after its input group. */
    ['keydown', 'keyup'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            var group = e.target.closest && e.target.closest('.input-group');
            var note = group && group.nextElementSibling;
            if (note && note.hasAttribute('data-capslock') && e.getModifierState) { note.hidden = !e.getModifierState('CapsLock'); }
        });
    });

    /* Show / hide a password field (login, change password). */
    document.addEventListener('click', function (e) {
        var toggle = e.target.closest('[data-toggle-password]');
        if (!toggle) { return; }
        var input = document.getElementById(toggle.getAttribute('data-toggle-password'));
        if (!input) { return; }
        var shown = input.type === 'password';
        input.type = shown ? 'text' : 'password';
        toggle.classList.toggle('is-shown', shown);
        toggle.setAttribute('aria-pressed', shown ? 'true' : 'false');
        var label = shown ? 'Sembunyikan password' : 'Lihat password';
        toggle.setAttribute('title', label);
        toggle.setAttribute('aria-label', label);
    });

    document.addEventListener('DOMContentLoaded', function () {
        /* Flash toasts: close button, auto-hide after 6 s. */
        document.querySelectorAll('.toast').forEach(function (toast) {
            var hide = function () {
                toast.classList.add('is-hiding');
                setTimeout(function () { toast.remove(); }, 150);
            };
            var button = toast.querySelector('[data-toast-close]');
            if (button) { button.addEventListener('click', hide); }
            if (toast.hasAttribute('data-autohide')) { setTimeout(hide, 6000); }
        });
    });

    /* PWA: service worker only on secure contexts (https / localhost). */
    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () { /* optional */ });
        });
    }

    document.addEventListener('alpine:init', function () {
        /* Menu drawer below 1024px (rem): focus moves to the first link on open and back to the
           hamburger on Esc / backdrop; tabbing out of the drawer closes it (no focus trap). */
        window.Alpine.data('shell', function () {
            return {
                drawer: false,
                toggleDrawer: function () { if (this.drawer) { this.closeDrawer(); } else { this.openDrawer(); } },
                openDrawer: function () {
                    this.drawer = true;
                    this.$nextTick(function () {
                        var link = document.querySelector('#main-nav .nav__link');
                        if (link) { link.focus(); }
                    });
                },
                closeDrawer: function (keepFocus) {
                    if (!this.drawer) { return; }
                    this.drawer = false;
                    var button = document.querySelector('.topbar__menu');
                    if (!keepFocus && button) { button.focus(); }
                },
                leaveDrawer: function (e) {
                    var to = e.relatedTarget;
                    if (to && !to.closest('#main-nav, .topbar__menu')) { this.closeDrawer(true); }
                }
            };
        });

        /* "Pengaturan Tampilan" (per account): font size (Laravel 7 presets, 10-26px slider),
           theme (Terang / Gelap / Ikuti Sistem; default Terang) and notification sound (public/js/prefs.js,
           sound.js). Font and theme apply live; all are stored on "Simpan", reverted on close. */
        window.Alpine.data('displaySettings', function () {
            var prefs = window.dmsPrefs;
            var saved = { size: prefs.font, theme: prefs.theme, sound: window.dmsSound ? window.dmsSound.enabled() : true };
            return {
                /* Top bar toggle / Alt+T stores the theme at once: keep it (closing must not revert it). */
                init: function () {
                    var self = this;
                    window.addEventListener('dms-theme', function (e) { self.theme = e.detail; self.saved.theme = e.detail; });
                },
                size: saved.size,
                theme: saved.theme,
                sound: saved.sound,
                saved: saved,
                presets: [[10, 'Mini'], [14, 'Kecil'], [19, 'Standar'], [21, 'Besar'], [23, 'X-Large']],
                themes: [['light', 'Terang'], ['dark', 'Gelap'], ['system', 'Ikuti Sistem']],
                apply: function (px) {
                    this.size = Math.min(26, Math.max(10, parseInt(px, 10) || 14));
                    prefs.setFont(this.size);
                },
                setTheme: function (choice) {
                    this.theme = choice;
                    prefs.setTheme(choice);
                },
                testSound: function () {
                    if (window.dmsSound) { window.dmsSound.play(true); }
                },
                /* Saved on the account only (users.font_size, theme, notification_sound): nothing is
                   kept in this browser, so another user on this PC keeps their own display. */
                save: function () {
                    var self = this;
                    var fields = { font_size: this.size, theme: this.theme, notification_sound: this.sound };
                    prefs.saveToAccount(fields).then(function (ok) {
                        if (!ok) {
                            window.showAlertModal('Pengaturan tampilan gagal disimpan ke akun Anda. Periksa koneksi lalu coba simpan lagi.', 'Pengaturan Tampilan');
                            return;
                        }
                        self.saved = { size: self.size, theme: self.theme, sound: self.sound };
                        window.dmsModal.close('settings-modal');
                    });
                },
                revert: function () {
                    this.apply(this.saved.size);
                    this.setTheme(this.saved.theme);
                    this.sound = this.saved.sound;
                }
            };
        });
    });
})();
