/* Top bar search suggestions (Laravel 7 app_desktop_header live search, /api/search-archives): from 2
   characters, 250 ms after typing, a list of boxes (number / title) and, for PIC Gudang / admin, racks of
   the 2D layout. Up / Down move, Enter opens the highlighted one; Enter without a highlight submits the
   form (catalog search, as before); Esc closes. Built with textContent only (no HTML from the server). */
(function () {
    var input, list, items = [], active = -1, timer = null, request = 0;

    function close() { if (list) { list.hidden = true; } active = -1; input.setAttribute('aria-expanded', 'false'); }

    function render(results) {
        if (!list) {
            list = document.createElement('ul');
            list.id = 'topbar-search-list';
            list.className = 'search-suggest';
            list.setAttribute('role', 'listbox');
            input.closest('form').appendChild(list);
            input.setAttribute('aria-controls', list.id);
        }
        list.textContent = '';
        items = results;
        active = -1;
        results.forEach(function (r, i) {
            var li = document.createElement('li'), a = document.createElement('a');
            li.setAttribute('role', 'option');
            li.id = 'topbar-search-opt-' + i;
            a.href = r.url;
            a.className = 'search-suggest__item';
            var head = document.createElement('strong');
            head.textContent = r.label;
            var text = document.createElement('span');
            text.textContent = r.text;
            var meta = document.createElement('span');
            meta.className = 'text-sm text-muted';
            meta.textContent = r.meta;
            a.append(head, text, meta);
            li.appendChild(a);
            list.appendChild(li);
        });
        if (!results.length) {
            var empty = document.createElement('li');
            empty.className = 'text-sm text-muted search-suggest__empty';
            empty.textContent = 'Tidak ada box atau rak yang cocok. Tekan Enter untuk mencari di Katalog.';
            list.appendChild(empty);
        }
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function highlight(index) {
        if (!list || !items.length) { return; }
        active = (index + items.length) % items.length;
        Array.prototype.forEach.call(list.querySelectorAll('[role="option"]'), function (li, i) { li.setAttribute('aria-selected', String(i === active)); });
        input.setAttribute('aria-activedescendant', 'topbar-search-opt-' + active);
    }

    function search() {
        var q = input.value.trim(), token = ++request;
        if (q.length < 2) { close(); return; }
        fetch('/api/search-archives?q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : { results: [] }; })
            .then(function (data) { if (token === request && document.activeElement === input) { render(data.results || []); } })
            .catch(function () { /* offline: the form still submits */ });
    }

    document.addEventListener('DOMContentLoaded', function () {
        input = document.getElementById('topbar-search');
        if (!input) { return; }
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 250); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); highlight(active + 1); } else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(active - 1); } else if (e.key === 'Escape') { close(); } else if (e.key === 'Enter' && active >= 0 && items[active]) {
                e.preventDefault();
                window.location.href = items[active].url;
            }
        });
        input.addEventListener('blur', function () { setTimeout(close, 150); });
    });
})();
