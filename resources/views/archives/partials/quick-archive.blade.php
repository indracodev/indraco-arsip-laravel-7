{{-- Fragment for public/js/quick-modal.js (QuickActionController@archive): the warehouse panel of the detail
     page in a modal on the catalog / warehouse layout; its forms come back to that page (redirect_to=back). --}}
@php($showFiles = $archive->status === 'pending_verification' || ($files !== [] && $archive->status !== 'approved_booked'))
<div data-quick-open="quick-archive">
    <x-modal id="quick-archive" :title="'AKSI GUDANG: '.($archive->box_number ?: $archive->title)" class="modal--wide">
        <div @class(['stack', 'modal-cols' => $archive->status !== 'approved_booked'])>
            @if ($archive->status === 'pending_verification')
                {{-- Laravel 7 verify_modal: who / what / attachments first, then approve or reject. --}}
                <dl class="meta-grid">
                    <div><dt>Departemen</dt><dd>{{ $archive->department->code ?? '-' }} - {{ $archive->department->name ?? '-' }}</dd></div>
                    <div><dt>Pengaju</dt><dd>{{ $archive->creator->name ?? 'User' }}</dd></div>
                    <div><dt>Periode Arsip</dt><dd>{{ $archive->effectivePeriode() }}</dd></div>
                    <div class="is-wide"><dt>Judul Berkas</dt><dd>{{ $archive->title }}</dd></div>
                </dl>
            @endif
            @if ($showFiles)
                @include('archives.partials.show-files', ['quick' => true])
            @endif
            @include('archives.partials.show-side-gudang', ['quick' => true])
        </div>
    </x-modal>
    @if ($showFiles && $files !== [])
        <x-file-viewer :files="$files" tabs />
        <script src="{{ \App\Support\Asset::url('js/pages/archive-show.js') }}"></script>
    @endif
</div>
