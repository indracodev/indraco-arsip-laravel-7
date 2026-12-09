/* Action colours (owner 2026-12-08): every text button / menu item gets a colour from what it does,
   read from its label (also labels Alpine fills in or changes later), else from its icon:
   green = save / edit / approve / add, red = delete / reject, blue = view / print / download / import,
   yellow = renew / reset password / return. Close / cancel / back stay neutral. One map for the app.
   Override on the element: data-tone="success|danger|info|warning|none". Status filter <select>s take
   the colour of the chosen option (<x-select :tones>). Styles: css/components/button.css, select.css. */
(function () {
    var RULES = [
        ['warning', ['simpan kembali', 'reset pass', 'ganti pass', 'perpanjang', 're-upload', 'upload ulang', 'unggah ulang', 'login as', 'reset logo']],
        ['danger', ['hapus', 'tolak', 'penolakan', 'musnah', 'kosongkan', 'nonaktif', 'lepaskan', 'batalkan', 'reset data', 'logout']],
        ['success', ['simpan', 'edit', 'ubah', 'setujui', 'acc ', 'approve', 'verifikasi', 'check-in', 'konfirmasi', 'aktifkan', 'tugaskan', 'ajukan', 'kirim', 'terapkan', 'tambah', 'buat', 'generate', 'sahkan', 'selesai', 'lanjutkan', '+ ']],
        ['info', ['tarik', 'lihat', 'detail', 'rincian', 'cetak', 'print', 'unduh', 'download', 'pratinjau', 'preview', 'denah', 'buka', 'cari', 'filter', 'impor', 'upload', 'unggah', 'validasi', 'label', 'kelola', 'approval', 'form pengajuan', 'form penarikan']]
    ];
    var NEUTRAL = ['batal', 'tutup', 'kembali', 'refresh', 'segarkan', 'mengerti', 'reset'];
    var ICONS = { plus: 'success', pencil: 'success', check: 'success', eye: 'info', printer: 'info', upload: 'info', folder: 'info', key: 'warning' };
    var TONES = ['success', 'danger', 'info', 'warning'];
    var SELECTOR = '.btn, [role="menuitem"]';

    function toneOf(el) {
        var forced = el.getAttribute('data-tone');
        if (forced) { return forced === 'none' ? '' : forced; }
        var text = ' ' + (el.textContent || '').toLowerCase().replace(/\s+/g, ' ').trim() + ' ';
        /* A rule phrase at the very start wins over a neutral first word ("Reset Pass" is not "Reset"). */
        for (var p = 0; p < RULES.length; p++) {
            for (var q = 0; q < RULES[p][1].length; q++) { if (text.indexOf(' ' + RULES[p][1][q]) === 0) { return RULES[p][0]; } }
        }
        for (var n = 0; n < NEUTRAL.length; n++) { if (text.indexOf(' ' + NEUTRAL[n] + ' ') === 0) { return ''; } }
        for (var r = 0; r < RULES.length; r++) {
            for (var w = 0; w < RULES[r][1].length; w++) { if (text.indexOf(RULES[r][1][w]) !== -1) { return RULES[r][0]; } }
        }
        var icon = el.querySelector('[data-icon]');
        return icon ? (ICONS[icon.getAttribute('data-icon')] || '') : '';
    }

    function paint(el) {
        var cls = el.classList;
        /* Icon-only / ghost buttons stay neutral; a server-set tone (no data-tone-auto) or solid danger is kept. */
        if (cls.contains('btn--icon') || cls.contains('btn--ghost') || cls.contains('btn--danger')) { return; }
        if (!el.hasAttribute('data-tone-auto') && TONES.some(function (t) { return cls.contains('tone--' + t); })) { return; }
        var tone = toneOf(el);
        TONES.forEach(function (t) { cls.toggle('tone--' + t, t === tone); });
        el.setAttribute('data-tone-auto', tone);
    }

    function paintSelect(select) {
        var option = select.options[select.selectedIndex];
        var tone = option ? option.getAttribute('data-tone') : '';
        TONES.forEach(function (t) { select.classList.toggle('tone--' + t, t === tone); });
    }

    function scan(root) {
        if (root.nodeType !== 1) { root = root.parentElement; }
        if (!root) { return; }
        var own = root.closest(SELECTOR);
        if (own) { paint(own); }
        Array.prototype.forEach.call(root.querySelectorAll(SELECTOR), paint);
        Array.prototype.forEach.call(root.querySelectorAll('select option[data-tone]'), function (o) { paintSelect(o.parentElement); });
    }

    window.dmsTone = scan;

    document.addEventListener('DOMContentLoaded', function () {
        scan(document.body);
        var queue = [];
        var frame = null;
        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) { queue.push(m.target); });
            if (frame === null) {
                frame = window.requestAnimationFrame(function () {
                    var list = queue.filter(function (node, i) { return queue.indexOf(node) === i; });
                    queue = [];
                    frame = null;
                    list.forEach(scan);
                });
            }
        }).observe(document.body, { childList: true, subtree: true, characterData: true });
        document.addEventListener('change', function (e) {
            if (e.target.tagName === 'SELECT' && e.target.querySelector('option[data-tone]')) { paintSelect(e.target); }
        });
    });
})();
