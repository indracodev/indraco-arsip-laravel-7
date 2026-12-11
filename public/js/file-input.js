/* <x-file-input> live preview (Laravel 7 x-file-uploader): once a file is chosen the picker box hides and a
   card shows a thumbnail (image) or PDF badge, name and size, with "Pratinjau" (the file in the preview
   modal of the page, no new tab: public/js/print-modal.js) and "Hapus" (empty the input, pick again).
   Listens after upload-compress.js, so a compressed file shows its new size. Built with textContent only. */
(function () {
    var urls = new WeakMap();

    function size(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(2) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function card(input) {
        var box = input.closest('.file-input'), next = box && box.nextElementSibling;
        return next && next.classList.contains('file-preview') ? next : null;
    }

    function render(input) {
        var box = input.closest('.file-input');
        if (!box) { return; }
        var old = card(input), file = input.files && input.files[0];
        if (urls.has(input)) { URL.revokeObjectURL(urls.get(input)); urls.delete(input); }
        if (old) { old.remove(); }
        box.hidden = !!file;
        if (!file) { return; }

        var url = URL.createObjectURL(file), isImage = /^image\//.test(file.type);
        urls.set(input, url);
        var preview = document.createElement('div');
        preview.className = 'file-preview';
        var thumb = document.createElement(isImage ? 'img' : 'span');
        thumb.className = 'file-preview__thumb';
        if (isImage) { thumb.src = url; thumb.alt = file.name; } else { thumb.textContent = /pdf$/i.test(file.type || file.name) ? 'PDF' : 'FILE'; }
        var meta = document.createElement('div');
        meta.className = 'file-preview__meta';
        var name = document.createElement('strong');
        name.textContent = file.name;
        var info = document.createElement('span');
        info.className = 'text-sm text-muted';
        info.textContent = size(file.size) + ' · siap diunggah';
        meta.append(name, info);
        var show = document.createElement('button');
        show.type = 'button';
        show.className = 'btn btn--sm';
        show.textContent = 'Pratinjau';
        show.title = 'Buka pratinjau berkas yang dipilih';
        show.addEventListener('click', function () { window.dmsPrintModal.open(url); });
        var clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'btn btn--sm tone--danger';
        clear.textContent = 'Hapus';
        clear.title = 'Hapus berkas ini dan pilih file lain';
        clear.addEventListener('click', function () {
            window.showConfirmModal({ title: 'Hapus Berkas', message: 'Apakah Anda yakin ingin menghapus berkas "' + file.name + '" dari pilihan?', type: 'danger', confirmText: 'Ya, Hapus' }).then(function (ok) {
                if (!ok) { return; }
                input.value = '';
                input.dispatchEvent(new Event('change', { bubbles: true }));
                input.focus();
            });
        });
        preview.append(thumb, meta, show, clear);
        box.after(preview);
    }

    document.addEventListener('change', function (e) {
        if (e.target.matches && e.target.matches('.file-input input[type="file"]')) { render(e.target); }
    });
    /* Back/forward cache or a failed submit keeps a chosen file: show its card again. */
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.file-input input[type="file"]').forEach(function (input) { if (input.files && input.files.length) { render(input); } });
    });
})();
