/* File viewer (<x-file-viewer>, Laravel 7 file_preview_modal) + archive detail "Kembali".
   - The file comes as base64 JSON (files.preview_data), never a plain PDF fetch: Internet Download
     Manager grabs PDF responses in Chrome (finding R27). 403/404/413 show the server message.
   - Images: zoom (- / + / mouse wheel), rotate 90° left / right, flip 180° (scans are often upside
     down, Laravel 7 UAT), reset, drag to pan. PDF: pages rendered with pdf.js (prev / next, zoom,
     rotation); a browser without module support falls back to its own PDF viewer in a frame.
   - Full screen with the button or F; "Unduh" is a normal attachment link; no new tab (desktop client).
   - "Kembali" goes back in history when the previous page is ours (catalog filters kept), as in Laravel 7. */
(function () {
    /* Loaded again with a quick-modal fragment (public/js/quick-modal.js): only bind the new viewer. */
    if (window.dmsFileViewer) { window.dmsFileViewer.init(); return; }
    var files = [], blobUrl = null, request = 0, modal = null, pdfjs = null;
    var view = { kind: '', zoom: 1, rot: 0, x: 0, y: 0, pdf: null, page: 1, pages: 1 };
    var index = 0; /* file shown; ◀ ▶ / arrow keys step through the files of ONE row (same `group`; no group = all files) */
    var TOOLS = [['file-prev', '◀ Lampiran', 'Lampiran Sebelumnya (←)'], ['file', '1 / 1', ''], ['file-next', 'Lampiran ▶', 'Lampiran Berikutnya (→)'],
        ['zoom-out', '−', 'Perkecil (-)'], ['zoom', '100%', ''], ['zoom-in', '+', 'Perbesar (+)'],
        ['rot-left', '⟲ 90°', 'Putar 90° Berlawanan Jarum Jam (Kiri)'], ['rot-right', '⟳ 90°', 'Putar 90° Searah Jarum Jam (Kanan)'],
        ['flip', '180°', 'Balik 180° (Putar Balik Terbalik)'], ['reset', 'Reset', 'Reset Tampilan (Fit 1:1, Orientasi 0°)'],
        ['prev', '‹', 'Halaman Sebelumnya'], ['page', '1 / 1', ''], ['next', '›', 'Halaman Berikutnya'], ['full', 'Layar Penuh', 'Layar Penuh (F)']];

    function $(sel) { return modal.querySelector(sel); }
    function stage() { return $('[data-file-stage]'); }

    function toolbar() {
        var bar = $('[data-file-toolbar]');
        if (bar.childElementCount) { return; }
        TOOLS.forEach(function (t) {
            var el = document.createElement(t[2] ? 'button' : 'span');
            if (t[2]) { el.type = 'button'; el.className = 'btn btn--sm'; el.title = t[2]; el.setAttribute('aria-label', t[2]); } else { el.className = 'text-sm mono'; }
            el.setAttribute('data-v', t[0]);
            el.textContent = t[1];
            bar.appendChild(el);
        });
    }

    function clear() {
        request++;
        if (blobUrl) { URL.revokeObjectURL(blobUrl); blobUrl = null; }
        if (view.pdf) { try { view.pdf.destroy(); } catch (e) { /* already gone */ } }
        view = { kind: '', zoom: 1, rot: 0, x: 0, y: 0, pdf: null, page: 1, pages: 1 };
        if (modal) { stage().textContent = ''; }
    }

    function say(text) {
        var p = document.createElement('p');
        p.className = 'text-muted';
        p.textContent = text;
        stage().textContent = '';
        stage().appendChild(p);
    }

    function failure(response) {
        return response.json().catch(function () { return {}; }).then(function (body) {
            throw new Error(body.message || 'Berkas tidak dapat dibuka (HTTP ' + response.status + ').');
        });
    }

    function bytes(base64) {
        var binary = atob(base64), out = new Uint8Array(binary.length);
        for (var i = 0; i < binary.length; i++) { out[i] = binary.charCodeAt(i); }
        return out;
    }

    function loadPdfjs() {
        pdfjs = pdfjs || import(modal.dataset.pdfjs).then(function (lib) {
            lib.GlobalWorkerOptions.workerSrc = modal.dataset.pdfjsWorker;
            return lib;
        }, function (error) { pdfjs = null; throw error; });
        return pdfjs;
    }

    /* Apply zoom / rotation / pan; PDFs re-render the page at the new scale and rotation. */
    function apply() {
        $('[data-v="zoom"]').textContent = Math.round(view.zoom * 100) + '%';
        $('[data-v="page"]').textContent = view.page + ' / ' + view.pages;
        ['prev', 'page', 'next'].forEach(function (k) { $('[data-v="' + k + '"]').hidden = view.kind !== 'pdf'; });
        $('[data-v="prev"]').disabled = view.page <= 1;
        $('[data-v="next"]').disabled = view.page >= view.pages;
        var img = stage().querySelector('img');
        if (img) { img.style.transform = 'translate(' + view.x + 'px,' + view.y + 'px) rotate(' + view.rot + 'deg) scale(' + view.zoom + ')'; }
        if (view.kind === 'pdf' && view.pdf) { renderPage(); }
    }

    function renderPage() {
        var token = request, pdf = view.pdf;
        pdf.getPage(view.page).then(function (page) {
            if (token !== request) { return; }
            var vp = page.getViewport({ scale: 1.25 * view.zoom, rotation: ((page.rotate || 0) + view.rot) % 360 });
            var canvas = document.createElement('canvas');
            canvas.width = vp.width;
            canvas.height = vp.height;
            return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise.then(function () {
                if (token !== request) { return; }
                stage().textContent = '';
                stage().appendChild(canvas);
            });
        }).catch(function () { say('Halaman PDF tidak dapat dirender. Gunakan tombol "Unduh".'); });
    }

    function showPdf(data, name) {
        var token = request;
        return loadPdfjs().then(function (lib) {
            return lib.getDocument({ data: bytes(data) }).promise.then(function (pdf) {
                if (token !== request) { pdf.destroy(); return; }
                view.kind = 'pdf';
                view.pdf = pdf;
                view.pages = pdf.numPages;
                apply();
            });
        }, function () {
            /* No module support: the browser's own PDF viewer in a frame (Laravel 13 before pdf.js). */
            blobUrl = URL.createObjectURL(new Blob([bytes(data)], { type: 'application/pdf' }));
            var frame = document.createElement('iframe');
            frame.title = name;
            frame.src = blobUrl;
            stage().textContent = '';
            stage().appendChild(frame);
        });
    }

    function siblings() {
        var list = [];
        files.forEach(function (f, i) { if (f.group === files[index].group) { list.push(i); } });
        return list;
    }

    function step(by) {
        var list = siblings();
        if (list.length > 1) { show(list[(list.indexOf(index) + by + list.length) % list.length]); }
    }

    function show(i) {
        var file = files[i];
        if (!file || !modal) { return; }
        index = i;
        clear();
        toolbar();
        var token = request;
        document.getElementById('file-viewer-title').textContent = file.name;
        $('[data-file-download]').href = file.download;
        modal.querySelectorAll('[data-file-tabs] [data-file-index]').forEach(function (tab) {
            tab.setAttribute('aria-pressed', String(Number(tab.getAttribute('data-file-index')) === index));
        });
        var list = siblings();
        ['file-prev', 'file', 'file-next'].forEach(function (k) { $('[data-v="' + k + '"]').hidden = list.length < 2; });
        $('[data-v="file"]').textContent = (list.indexOf(index) + 1) + ' / ' + list.length;
        apply();
        stage().textContent = '';
        stage().appendChild(window.dmsSkeleton(8));
        fetch(file.data, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (response) { return response.ok ? response.json().catch(function () { return {}; }) : failure(response); })
            .then(function (body) {
                if (token !== request) { return null; }
                if (!body.data) { throw new Error('Berkas tidak dapat dibuka di pratinjau. Gunakan tombol "Unduh".'); }
                if (file.type === 'pdf') { return showPdf(body.data, file.name); }
                blobUrl = URL.createObjectURL(new Blob([bytes(body.data)], { type: body.mime }));
                var img = document.createElement('img');
                img.alt = file.name;
                img.src = blobUrl;
                img.draggable = false;
                view.kind = 'img';
                stage().textContent = '';
                stage().appendChild(img);
                apply();
                return null;
            })
            .catch(function (error) { if (token === request) { say(error.message); } });
    }

    function act(v) {
        if (v === 'zoom-in') { view.zoom = Math.min(5, +(view.zoom + 0.25).toFixed(2)); }
        if (v === 'zoom-out') { view.zoom = Math.max(0.25, +(view.zoom - 0.25).toFixed(2)); }
        if (v === 'rot-left') { view.rot = (view.rot + 270) % 360; }
        if (v === 'rot-right') { view.rot = (view.rot + 90) % 360; }
        if (v === 'flip') { view.rot = (view.rot + 180) % 360; }
        if (v === 'reset') { view.zoom = 1; view.rot = 0; view.x = 0; view.y = 0; }
        if (v === 'prev' && view.page > 1) { view.page--; }
        if (v === 'next' && view.page < view.pages) { view.page++; }
        if (v === 'file-prev' || v === 'file-next') { step(v === 'file-prev' ? -1 : 1); return; }
        if (v === 'full') { toggleFull(); return; }
        apply();
    }

    function toggleFull() {
        var dialog = $('.modal__dialog');
        if (document.fullscreenElement) { document.exitFullscreen(); } else if (dialog.requestFullscreen) { dialog.requestFullscreen(); }
    }

    document.addEventListener('click', function (e) {
        var tool = modal && e.target.closest('[data-file-toolbar] [data-v]');
        if (tool) { act(tool.getAttribute('data-v')); return; }
        var trigger = e.target.closest('[data-file-index]');
        if (trigger) { show(Number(trigger.getAttribute('data-file-index'))); return; }
        var back = e.target.closest('[data-back]');
        if (back && document.referrer.indexOf(location.origin + '/') === 0 && history.length > 1) {
            e.preventDefault();
            history.back();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (!modal || modal.hidden || /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) { return; }
        if (e.key === 'f' || e.key === 'F') { e.preventDefault(); toggleFull(); }
        if (e.key === '+' || e.key === '=') { act('zoom-in'); }
        if (e.key === '-') { act('zoom-out'); }
        if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { if (!files[index]) { return; } e.preventDefault(); step(e.key === 'ArrowLeft' ? -1 : 1); }
    });

    function init() {
        var data = document.getElementById('file-viewer-files');
        modal = document.getElementById('file-viewer');
        if (!data || !modal) { modal = null; return; }
        files = JSON.parse(data.textContent);
        if (modal.hasAttribute('data-ready')) { return; }
        modal.setAttribute('data-ready', '');
        modal.addEventListener('modal-closed', function () { clear(); if (document.fullscreenElement) { document.exitFullscreen(); } });
        var st = stage(), drag = null;
        st.addEventListener('wheel', function (e) {
            if (view.kind !== 'img') { return; }
            e.preventDefault();
            act(e.deltaY < 0 ? 'zoom-in' : 'zoom-out');
        }, { passive: false });
        st.addEventListener('pointerdown', function (e) {
            if (view.kind !== 'img') { return; }
            drag = { x: e.clientX - view.x, y: e.clientY - view.y };
            st.setPointerCapture(e.pointerId);
        });
        st.addEventListener('pointermove', function (e) {
            if (!drag) { return; }
            view.x = e.clientX - drag.x;
            view.y = e.clientY - drag.y;
            apply();
        });
        st.addEventListener('pointerup', function () { drag = null; });
        if (modal.closest('[data-file-autoshow]')) { show(0); } /* quick-files fragment */
    }

    window.dmsFileViewer = { init: init };
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
