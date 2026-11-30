/* Loaded by every printable page. Inside the print modal of the app (public/js/print-modal.js) its
   "Kembali" button ([data-print-back]) closes that modal instead of navigating inside the frame, and is
   labelled "Tutup". Opened on its own, the page keeps its normal link. Capture phase: runs before a
   page's own back handler (label-print.js). */
(function () {
    var host = null;
    try { host = window.parent !== window ? window.parent.dmsPrintModal : null; } catch (e) { host = null; }
    if (!host) { return; }
    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-print-back]')) { return; }
        e.preventDefault();
        e.stopPropagation();
        host.close();
    }, true);
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-print-back]').forEach(function (button) { button.textContent = 'Tutup'; });
    });
})();
