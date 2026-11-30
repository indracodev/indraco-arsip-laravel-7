{{-- "Reset Data" (App\Actions\System\ResetData): tick what to reset, tick departments to keep untouched.
     Ticking "Katalog & Pengajuan Box" covers the history options below it (they are disabled then). --}}
@php
    $inputOptions = [
        'borrowings' => ['Riwayat Penarikan', 'Hapus riwayat pengajuan penarikan. Box tetap; box yang sudah dikeluarkan tetap berstatus dikeluarkan.'],
        'extensions' => ['Riwayat Perpanjangan', 'Hapus riwayat perpanjangan. Box yang sedang menunggu perpanjangan kembali ke "Di Gudang".'],
        'destructions' => ['Riwayat Pemusnahan & BAP', 'Hapus riwayat usulan pemusnahan & BAP. Box yang sedang menunggu pemusnahan kembali ke "Di Gudang"; box yang sudah dimusnahkan tetap.'],
    ];
    $masterOptions = [
        'doc_types' => ['Jenis Berkas (Master Berkas Arsip)', 'Daftar nama dokumen per departemen/sub departemen.'],
        'sub_departments' => ['Sub Departemen', 'Dilewati bila masih dipakai arsip atau jenis berkas.'],
        'departments' => ['Departemen', 'Ikut menghapus sub departemen & jenis berkasnya. Dilewati bila masih punya arsip atau akun.'],
        'users' => ['Akun Pengguna (PIC)', 'Akun admin dan akun Anda tidak pernah dihapus. Dilewati bila masih tercatat di arsip/riwayat.'],
        'warehouse' => ['Layout Gudang', 'Gudang, lokasi rak, dan slot rak. Dilewati seluruhnya bila masih ada box di gudang atau log gudang.'],
        'numbering' => ['Nomor Box mulai dari 0001', 'Penghitung nomor box direset; nomor yang masih dipakai box otomatis dilewati.'],
    ];
@endphp
<div class="maint">
    <div>
        <strong>Reset Data Terpilih</strong>
        <p class="text-sm text-muted">Pilih data yang direset dan departemen yang dikecualikan (datanya tidak disentuh sama sekali). Data yang masih dipakai tidak dihapus, hanya dilewati. Backup otomatis dibuat lebih dulu; file upload yatim dipindah ke folder backup, tidak dihapus.</p>
    </div>
</div>
<form method="POST" action="{{ route('master.settings.reset_data') }}" class="stack" x-data="{ archives: {{ in_array('archives', (array) old('targets', []), true) ? 'true' : 'false' }} }">
    @csrf
    <fieldset class="stack">
        <legend><strong>Kecualikan departemen</strong> <span class="text-sm text-muted">(data input & master departemen ini tetap utuh)</span></legend>
        <div class="reset-grid">
            @foreach ($departments as $department)
                <x-checkbox name="keep_departments[]" :value="$department->id" :checked="in_array($department->id, array_map('intval', (array) old('keep_departments', [])), true)" :label="$department->code.' - '.$department->name" />
            @endforeach
        </div>
    </fieldset>
    <fieldset class="stack">
        <legend><strong>Data input departemen</strong></legend>
        <div>
            <x-checkbox name="targets[]" value="archives" x-model="archives" :checked="in_array('archives', (array) old('targets', []), true)" label="Katalog & Pengajuan Box" />
            <p class="text-sm text-muted">Semua box & butir dokumen beserta riwayat penarikan, perpanjangan, pemusnahan, dan log gudangnya. Slot rak menjadi kosong.</p>
        </div>
        @foreach ($inputOptions as $value => [$label, $hint])
            <div>
                <x-checkbox name="targets[]" :value="$value" ::disabled="archives" :checked="in_array($value, (array) old('targets', []), true)" :label="$label" />
                <p class="text-sm text-muted">{{ $hint }}</p>
            </div>
        @endforeach
        <div>
            <x-checkbox name="targets[]" value="logs" :checked="in_array('logs', (array) old('targets', []), true)" label="Log Aktivitas & Log Gudang" />
            <p class="text-sm text-muted">Log aktivitas departemen terpilih (dan log tanpa departemen) serta log masuk gudang.</p>
        </div>
    </fieldset>
    <fieldset class="stack">
        <legend><strong>Data master</strong></legend>
        @foreach ($masterOptions as $value => [$label, $hint])
            <div>
                <x-checkbox name="targets[]" :value="$value" :checked="in_array($value, (array) old('targets', []), true)" :label="$label" />
                <p class="text-sm text-muted">{{ $hint }}</p>
            </div>
        @endforeach
    </fieldset>
    <fieldset class="stack">
        <legend><strong>Lainnya</strong></legend>
        <div>
            <x-checkbox name="targets[]" value="{{ \App\Actions\System\ResetData::FILES }}" :checked="in_array(\App\Actions\System\ResetData::FILES, (array) old('targets', []), true)" label="Rapikan file upload yatim" />
            <p class="text-sm text-muted">File scan/lampiran yang tidak dirujuk data mana pun dipindah ke folder backup (bisa dikembalikan).</p>
        </div>
    </fieldset>
    <x-field label="Ketik RESET (huruf besar) untuk mengonfirmasi" for="reset_confirmation_text" error="confirmation_text">
        <x-input id="reset_confirmation_text" name="confirmation_text" autocomplete="off" required pattern="RESET" />
    </x-field>
    @error('targets')<p class="field__error">{{ $message }}</p>@enderror
    <div>
        <x-button type="submit" variant="danger" data-confirm="PERINGATAN: Data yang dicentang akan DIHAPUS PERMANEN dari database (backup otomatis dibuat lebih dulu). Lanjutkan?" data-confirm-title="Reset Data Terpilih" data-confirm-btn="Ya, Reset Data">Reset Data Terpilih</x-button>
    </div>
</form>
