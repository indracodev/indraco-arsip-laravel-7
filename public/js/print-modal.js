/* Print modal: Laravel 7 window.dmsPrint / print portal for the single-window desktop client (no new tab,
   no page change). Every printable page (Form Pengajuan / Penarikan / Pemusnahan / Perpanjangan, BAP,
   labels, reports) opens in a frame inside a modal on the current page:
   - <a href data-print-modal> opens the link there;
   - <button type="submit" formtarget="dms-print-frame" data-print-modal> posts its form there (unsaved input);
   - window.dmsPrintModal.open(url) from page scripts.
   Ctrl+P or window.dmsPrint() while it is open prints only the paper (the frame); the page's own
   "Kembali" ([data-print-back], public/js/print-frame.js) closes the modal. The modal is built on first
   use, so it costs no DOM elements on pages that never print (budget 1.500). */
(function () {
    var ID = 'print-modal';
    var modal = null;

    function ensure() {
        if (modal) { return modal; }
        modal = document.createElement('div');
        modal.className = 'modal modal--print';
        modal.id = ID;
        modal.hidden = true;
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', ID + '-title');
        modal.innerHTML = '<div class="modal__dialog" tabindex="-1"><div class="modal__header">'
            + '<h2 class="modal__title" id="' + ID + '-title">Pratinjau &amp; Cetak Dokumen</h2>'
            + '<button type="button" class="btn btn--ghost btn--sm btn--icon" data-modal-close aria-label="Tutup" title="Tutup (Esc)">&times;</button>'
            + '</div><div class="modal__body"><iframe class="print-frame" name="dms-print-frame" title="Pratinjau dokumen"></iframe></div></div>';
        /* Unload the paper on close: the next open never flashes the previous document. */
        modal.addEventListener('modal-closed', function () { frame().src = 'about:blank'; });
        document.body.appendChild(modal);
        return modal;
    }

    function frame() { return ensure().querySelector('iframe'); }
    function isOpen() { return !!modal && !modal.hidden; }

    var api = window.dmsPrintModal = {
        open: function (url) {
            ensure();
            if (url) { frame().src = url; }
            window.dmsModal.open(ID);
        },
        close: function () { if (isOpen()) { window.dmsModal.close(ID); } },
        print: function () {
            var w = frame().contentWindow;
            if (w) { w.focus(); w.print(); }
        }
    };
    window.dmsPrint = function () { if (isOpen()) { api.print(); } else { window.print(); } };

    /* Capture: runs before the form submit, so the named frame exists when the form posts into it. */
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-print-modal]');
        if (!el) { return; }
        if (el.tagName === 'A') {
            e.preventDefault();
            api.open(el.href);
            return;
        }
        api.open(null);
    }, true);

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P') && isOpen()) {
            e.preventDefault();
            api.print();
        }
    });
})();
