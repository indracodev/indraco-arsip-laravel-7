/* Rack check-in picker (Laravel 7 quick slot modal): 1. gudang -> 2. rak -> 3. slot grid, in the
   [data-checkin] form of archives/partials/show-side-gudang (detail page and quick modal, where this
   file runs again on every open). Click a slot = pick, double click or the button = confirm + submit. */
(function () {
    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text !== undefined) { n.textContent = text; } return n; }

    function init(form) {
        var racks = JSON.parse(form.querySelector('script[type="application/json"]').textContent);
        var room = null, rack = null, slot = null, confirmed = false, rooms = {};
        var body = form.querySelector('[data-ck="body"]'), steps = form.querySelector('[data-ck="steps"]');
        var save = form.querySelector('[data-ck="save"]'), label = form.querySelector('[data-ck="picked"]');
        racks.forEach(function (r) { (rooms[r.room] = rooms[r.room] || []).push(r); });

        function button(text, disabled, current, go) {
            var b = el('button', 'btn btn--sm' + (current ? ' btn--primary' : ''), text);
            b.type = 'button';
            b.disabled = disabled;
            b.setAttribute('data-tone', 'none');
            if (current) { b.setAttribute('aria-current', 'step'); }
            b.addEventListener('click', go);
            steps.appendChild(b);
        }

        function card(title, sub, used, capacity, note, disabled, go) {
            var b = el('button', 'ck-card'), meter = el('span', 'meter'), bar = el('span', 'meter__bar');
            b.type = 'button';
            b.disabled = disabled;
            b.appendChild(el('strong', '', title));
            if (sub) { b.appendChild(el('span', 'text-sm', sub)); }
            b.appendChild(el('span', 'text-sm', 'Terisi ' + used + ' / ' + capacity + ' Box · ' + Math.max(0, capacity - used) + ' kosong'));
            bar.style.width = (capacity ? Math.min(100, Math.round(used / capacity * 100)) : 0) + '%';
            meter.appendChild(bar);
            b.appendChild(meter);
            b.appendChild(el('span', 'badge badge--' + (disabled ? 'danger' : 'success'), note));
            b.addEventListener('click', go);
            return b;
        }

        function note(r) { return r.full ? 'PENUH' : r.only ? (r.disabled ? 'Khusus ' : 'Diizinkan: ') + r.only : 'Umum'; }

        function sum(list, key) { return list.reduce(function (n, r) { return n + r[key]; }, 0); }

        function pick(s) {
            slot = s;
            form.elements.warehouse_location_id.value = s ? rack.id : '';
            form.elements.slot_id.value = s ? s.id : '';
            save.disabled = !s;
            label.textContent = s ? 'Slot dipilih: ' + rack.room + ' · Rak ' + rack.rack + ' · Box #' + s.slot_number + ' (' + s.slot_code + ')' : 'Belum ada slot dipilih';
            Array.prototype.forEach.call(body.querySelectorAll('.wl-cell[data-id]'), function (b) { b.setAttribute('aria-pressed', String(!!s && Number(b.getAttribute('data-id')) === s.id)); });
        }

        function show(newRoom, newRack) {
            room = newRoom;
            rack = newRack;
            pick(null);
            steps.textContent = '';
            button('1. ' + (room || 'Pilih Gudang'), false, !room, function () { show(null, null); });
            button('2. ' + (rack ? 'Rak ' + rack.rack : 'Pilih Rak'), !room, !!room && !rack, function () { show(room, null); });
            button('3. Pilih Slot', !rack, !!rack, function () {});
            body.textContent = '';
            if (form.getBoundingClientRect().top < 0) { form.scrollIntoView(); }
            if (rack) { loadSlots(); return; }
            var grid = el('div', 'ck-grid');
            if (room) {
                rooms[room].forEach(function (r) { grid.appendChild(card('Rak ' + r.rack, '', r.count, r.capacity, note(r), r.disabled, function () { show(room, r); })); });
            } else {
                Object.keys(rooms).sort().forEach(function (name) {
                    var list = rooms[name], usable = list.filter(function (r) { return !r.disabled; });
                    var first = usable[0] || list.filter(function (r) { return !r.full; })[0] || list[0];
                    grid.appendChild(card(name, list.length + ' Rak', sum(list, 'count'), sum(list, 'capacity'), note(first), !usable.length, function () { show(name, null); }));
                });
            }
            body.appendChild(racks.length ? grid : el('p', 'text-muted', 'Belum ada rak gudang yang aktif.'));
        }

        function loadSlots() {
            var wanted = rack;
            body.appendChild(el('p', 'text-muted', 'Memuat slot rak...'));
            fetch(form.getAttribute('data-slots-url').replace('/0/', '/' + rack.id + '/'), { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { if (!res.ok) { throw new Error('HTTP ' + res.status); } return res.json(); })
                .then(function (data) {
                    if (rack !== wanted) { return; }
                    var slots = {}, byId = {}, levels = el('div', 'wl-levels');
                    data.slots.forEach(function (s) { slots[s.slot_number] = s; byId[s.id] = s; });
                    window.dmsRackGrid(levels, slots);
                    Array.prototype.forEach.call(levels.querySelectorAll('.wl-cell[data-id]'), function (b) {
                        var s = byId[b.getAttribute('data-id')];
                        b.disabled = s.status !== 'empty';
                        b.addEventListener('click', function () { pick(s); });
                        b.addEventListener('dblclick', function () { form.requestSubmit(); });
                    });
                    body.textContent = '';
                    body.appendChild(levels);
                })
                .catch(function () {
                    if (rack !== wanted) { return; }
                    body.textContent = '';
                    body.appendChild(el('p', 'notice notice--danger', 'Gagal memuat slot rak. Klik "2. Rak" lalu pilih ulang.'));
                });
        }

        form.addEventListener('submit', function (e) {
            if (confirmed) { return; }
            e.preventDefault();
            e.stopPropagation();
            if (!slot) { return; }
            window.showConfirmModal({ title: 'Konfirmasi Penempatan Slot', type: 'success', confirmText: 'Ya, Simpan di Slot Ini',
                message: 'Simpan box ' + form.getAttribute('data-box') + ' ke ' + rack.room + ', Rak ' + rack.rack + ', Box #' + slot.slot_number + ' (' + slot.slot_code + ')?' })
                .then(function (ok) { if (ok) { confirmed = true; form.requestSubmit(); } });
        });
        show(null, null);
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-checkin]:not([data-ready])'), function (form) {
        form.setAttribute('data-ready', '');
        init(form);
    });
})();
