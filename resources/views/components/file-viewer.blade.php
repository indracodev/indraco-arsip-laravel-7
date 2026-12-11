{{--
    One file viewer per page (Laravel 7 layouts/partials/file_preview_modal): <x-file-viewer :files="$files" />,
    buttons elsewhere open it with data-modal-open="file-viewer" data-file-index="N" (public/js/pages/archive-show.js).
    Zoom, rotate 90° / 180°, reset, drag to pan, mouse-wheel zoom, PDF pages (pdf.js), full screen (F) and
    download; no new tab (single-window desktop client). The toolbar is built by the script when the viewer
    opens, so it costs no DOM elements on the page.
--}}
@props(['files', 'tabs' => false])
<x-modal id="file-viewer" title="Pratinjau Berkas" class="modal--viewer"
    data-pdfjs="{{ \App\Support\Asset::url('js/vendor/pdfjs/pdf.min.mjs') }}"
    data-pdfjs-worker="{{ \App\Support\Asset::url('js/vendor/pdfjs/pdf.worker.min.mjs') }}">
    <script type="application/json" id="file-viewer-files">@json($files)</script>
    <div class="stack">
        @if ($tabs)
            <div class="cluster" data-file-tabs>
                @foreach ($files as $file)
                    <x-button size="sm" data-file-index="{{ $loop->index }}">{{ $file['name'] }}</x-button>
                @endforeach
            </div>
        @endif
        <div class="viewer__toolbar cluster" data-file-toolbar></div>
        <div class="file-viewer" data-file-stage aria-live="polite"></div>
        <p class="text-sm text-muted">Scroll mouse untuk zoom, seret untuk menggeser. <kbd>←</kbd> <kbd>→</kbd> pindah lampiran. Tekan <kbd>F</kbd> untuk Layar Penuh, <kbd>Esc</kbd> untuk menutup.</p>
    </div>
    <x-slot:footer>
        <a class="btn btn--primary" data-file-download download title="Unduh Berkas Dokumen">Unduh</a>
        <x-button data-modal-close title="Tutup (Esc)">Tutup</x-button>
    </x-slot:footer>
</x-modal>
