/* In-place modals of the catalog and the warehouse layout (Laravel 7 catalog verify / superadmin status /
   quick slot / dispatch modals), so the desktop client never leaves the page. [data-quick="URL"] loads that
   fragment (QuickActionController: the same forms as the detail / Penarikan pages) into a host at the end
   of <body>, runs its scripts and opens the modal named by [data-quick-open]. The forms post as usual and
   come back to this page. Nothing is added to the page until used (DOM budget 1.500). */
(function () {
    var host = null;

    /* innerHTML does not run <script>: replace each executable one by a fresh copy (JSON data stays as is). */
    function runScripts(root) {
        root.querySelectorAll('script').forEach(function (old) {
            if (old.type && old.type !== 'text/javascript') { return; }
            var script = document.createElement('script');
            Array.prototype.forEach.call(old.attributes, function (a) { script.setAttribute(a.name, a.value); });
            script.async = false; /* keep the order of the fragment's scripts */
            script.textContent = old.textContent;
            old.replaceWith(script);
        });
    }

    /* Modal-shaped skeleton until the fragment is there. */
    function skeleton() {
        var wait = document.createElement('div'), dialog = document.createElement('div');
        wait.className = 'modal modal--wide';
        dialog.className = 'modal__dialog';
        dialog.appendChild(window.dmsSkeleton(6));
        wait.appendChild(dialog);
        document.body.appendChild(wait);
        return wait;
    }

    function open(url) {
        var wait = skeleton();
        var done = function () { wait.remove(); };
        var loaded = load(url);
        loaded.then(done, done);
        return loaded;
    }

    function load(url) {
        return fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.text();
            })
            .then(function (html) {
                if (!host) {
                    host = document.createElement('div');
                    host.setAttribute('data-quick-host', '');
                    document.body.appendChild(host);
                }
                host.querySelectorAll('.modal:not([hidden])').forEach(function (modal) { window.dmsModal.close(modal.id); });
                host.innerHTML = html;
                runScripts(host);
                var target = host.querySelector('[data-quick-open]');
                if (target) { window.dmsModal.open(target.getAttribute('data-quick-open')); }
            });
    }

    window.dmsQuick = { open: open };

    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-quick]');
        if (!el) { return; }
        e.preventDefault();
        el.setAttribute('aria-busy', 'true');
        open(el.getAttribute('data-quick'))
            .catch(function () { window.showAlertModal('Aksi tidak dapat dibuka. Muat ulang halaman lalu coba lagi.', 'Aksi Cepat'); })
            .then(function () { el.removeAttribute('aria-busy'); });
    });
})();
