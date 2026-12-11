/* 100-slot grid of one rack (5 LVL, top row 10 + bottom row 10), shared by Layout Gudang 2D
   (warehouse-layout-rack.js) and the check-in picker (checkin-picker.js).
   dmsRackGrid(container, {slot_number: slot}) draws it and returns {empty, filled, expired}. */
(function () {
    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text !== undefined) { n.textContent = text; } return n; }

    function cell(n, s, count) {
        var status = s ? s.status : 'empty', b = el('button', 'wl-cell wl-cell--' + status);
        b.type = 'button';
        b.disabled = !s;
        if (s) { b.setAttribute('data-id', s.id); }
        b.appendChild(el('b', '', '#' + n));
        b.appendChild(el('span', '', s && s.archive ? 'TERISI' : status === 'inactive' ? 'Non-Aktif' : 'Kosong'));
        if (s && s.archive) { b.appendChild(el('span', '', s.archive.retention || s.archive.periode || s.archive.department)); }
        b.title = 'Box #' + n + ': ' + (s && s.archive ? (s.archive.box_number || 'Box') + ' - ' + s.archive.title : 'Slot Kosong');
        var key = { expired: 'expired', filled: 'filled', near_exp: 'filled', empty: 'empty' }[status];
        if (key) { count[key]++; }
        return b;
    }

    window.dmsRackGrid = function (box, slots) {
        var frag = document.createDocumentFragment(), count = { empty: 0, filled: 0, expired: 0 };
        for (var level = 5; level >= 1; level--) {
            var block = el('div', 'wl-level'), first = (level - 1) * 20;
            var head = el('div', 'wl-level__head');
            head.appendChild(el('strong', '', 'LVL ' + level));
            head.appendChild(el('span', '', '20 Box (Nomor ' + (first + 1) + ' — ' + (first + 20) + ')'));
            block.appendChild(head);
            [['Baris Atas (10 Box TB 30g)', first + 11], ['Baris Bawah (10 Box TB 30g)', first + 1]].forEach(function (row) {
                block.appendChild(el('div', 'wl-level__head', row[0] + ' · ' + row[1] + ' — ' + (row[1] + 9)));
                var grid = el('div', 'wl-level__row');
                for (var n = row[1]; n < row[1] + 10; n++) { grid.appendChild(cell(n, slots[n], count)); }
                block.appendChild(grid);
            });
            frag.appendChild(block);
        }
        box.textContent = '';
        box.appendChild(frag);
        return count;
    };
})();
