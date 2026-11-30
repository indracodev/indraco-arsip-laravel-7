{{-- Fragment for public/js/quick-modal.js (QuickActionController@archive): the warehouse panel of the detail
     page in a modal on the catalog / warehouse layout; its forms come back to that page (redirect_to=back). --}}
<div data-quick-open="quick-archive">
    <x-modal id="quick-archive" :title="'AKSI GUDANG: '.($archive->box_number ?: $archive->title)" class="modal--wide">
        @include('archives.partials.show-side-gudang', ['quick' => true])
    </x-modal>
</div>
