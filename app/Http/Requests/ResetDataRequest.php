<?php

namespace App\Http\Requests;

use App\Actions\System\ResetData;
use App\Services\InputDataReset;
use App\Services\MasterDataReset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "Reset Data" (Pengaturan Sistem, admin route group): what to reset, departments kept, typed RESET. */
class ResetDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'targets' => ['required', 'array', 'min:1'],
            'targets.*' => ['string', Rule::in([...InputDataReset::TARGETS, ...MasterDataReset::TARGETS, ResetData::FILES])],
            'keep_departments' => ['nullable', 'array'],
            'keep_departments.*' => ['integer', 'exists:departments,id'],
            'confirmation_text' => ['required', Rule::in(['RESET'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'targets.required' => 'Pilih minimal satu data yang akan direset.',
            'confirmation_text.*' => 'Reset dibatalkan karena konfirmasi teks tidak sesuai (ketik RESET dengan huruf besar).',
        ];
    }

    /** @return list<string> */
    public function targets(): array
    {
        return array_values(array_unique(array_map('strval', (array) $this->validated('targets'))));
    }

    /** @return list<int> */
    public function keptDepartments(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->validated('keep_departments', []))));
    }
}
