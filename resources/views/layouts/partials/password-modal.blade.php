{{-- Ganti Password as a modal from the top bar key icon (Laravel 7 change_password_modal, same fields,
     labels and messages). ChangePasswordController redirects back: with an error the modal opens
     again (data-modal-autoopen, public/js/modal.js); success shows the global toast. The form sits in a
     <template data-modal-lazy> until the first open (it is on every page; DOM budget). --}}
@php($passwordErrors = $errors->changePassword->any())
<x-modal id="password-modal" title="Ganti Password" :data-modal-autoopen="$passwordErrors ? 'data-modal-autoopen' : null">
    @unless ($passwordErrors)<template data-modal-lazy>@endunless
    <form method="POST" action="{{ route('profile.change_password') }}" class="stack" id="password-form">
        @csrf
        <x-field label="PASSWORD SAAT INI" for="current_password" class="is-wide" required error="current_password" bag="changePassword">
            <x-password-input name="current_password" required autofocus autocomplete="current-password" placeholder="Masukkan password Anda saat ini" />
        </x-field>
        <x-field label="PASSWORD BARU (Min. 6 Karakter)" for="password" required error="password" bag="changePassword">
            <x-password-input name="password" required minlength="6" autocomplete="new-password" placeholder="Ketik password baru minimal 6 karakter" />
        </x-field>
        <x-field label="ULANGI PASSWORD BARU" for="password_confirmation" required>
            <x-password-input name="password_confirmation" required minlength="6" autocomplete="new-password" placeholder="Ketik ulang password baru" />
        </x-field>
    </form>
    @unless ($passwordErrors)</template>@endunless
    <x-slot:footer>
        <x-button data-modal-close>Batal</x-button>
        <x-button type="submit" variant="primary" form="password-form">Simpan Password</x-button>
    </x-slot:footer>
</x-modal>
