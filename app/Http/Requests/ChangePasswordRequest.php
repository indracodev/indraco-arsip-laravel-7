<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Self-service password change (Laravel 7 UserController@changePassword).
 * The current-password check happens in the controller to keep the Laravel 7 message.
 * Own error bag: the top bar modal (layouts/partials/password-modal) reopens only for its own errors,
 * never for a "password" error of another form (Kelola User).
 */
class ChangePasswordRequest extends FormRequest
{
    /** @var string */
    protected $errorBag = 'changePassword';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];
    }
}
