{{-- Fragment for public/js/quick-modal.js (QuickActionController@borrowing): "Keluarkan Arsip" of the
     Penarikan page, with the request files in their own viewer, opened on the catalog (back() after submit). --}}
<div data-quick-open="borrow-dispatch-{{ $log->id }}">
    @include('borrowings.partials.row-modals', ['log' => $log, 'files' => $files, 'firstFile' => 0])
    @if ($files !== [])
        <x-file-viewer :files="$files" />
        <script src="{{ \App\Support\Asset::url('js/pages/archive-show.js') }}"></script>
    @endif
</div>
