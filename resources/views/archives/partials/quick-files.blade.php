{{-- Fragment for public/js/quick-modal.js (QuickActionController@files): the file viewer alone, first file shown at once. --}}
<div data-quick-open="file-viewer" data-file-autoshow>
    <x-file-viewer :files="$files" tabs />
    <script src="{{ \App\Support\Asset::url('js/pages/archive-show.js') }}"></script>
</div>
