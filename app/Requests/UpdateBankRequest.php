<?php

namespace App\Requests;

use App\Models\Bank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('account_number') && is_string($this->account_number)) {
            $trimmed = trim($this->account_number);
            $this->merge([
                'account_number' => $trimmed === '' ? null : $trimmed,
            ]);
        }

        if ($this->has('branch_id') && $this->branch_id === '') {
            $this->merge(['branch_id' => null]);
        }
    }

    public function rules(): array
    {
        $routeParam = $this->route('bank')
            ?? $this->route('bank_account')
            ?? $this->route('id');

        $bankId = $routeParam instanceof Bank ? $routeParam->id : $routeParam;

        $uniqueAccount = Rule::unique('bank', 'account_number')->whereNull('deleted_at');

        if ($bankId !== null && $bankId !== '') {
            $uniqueAccount = $uniqueAccount->ignore($bankId, 'id');
        }

        return [
            'name'              => ['sometimes', 'required', 'string', 'max:120'],
            'account_name'      => ['sometimes', 'nullable', 'string', 'max:150'],
            'account_number'    => ['sometimes', 'nullable', 'string', 'max:100', $uniqueAccount],
            'currency'          => ['sometimes', 'nullable', 'in:USD,KHR,BOTH'],
            'payment_type'      => ['sometimes', 'nullable', 'in:khqr,transfer,ewallet,card'],
            'logo'              => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'qr_image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'bakong_id'         => ['sometimes', 'nullable', 'string', 'max:120'],
            'branch'            => ['sometimes', 'nullable', 'string', 'max:120'],
            'branch_id'         => ['sometimes', 'nullable', 'integer', 'exists:stores,id'],
            'status'            => ['sometimes', 'nullable', 'boolean'],
            'is_default'        => ['sometimes', 'nullable', 'boolean'],
            'show_on_pos'       => ['sometimes', 'nullable', 'boolean'],
            'show_on_receipt'   => ['sometimes', 'nullable', 'boolean'],
            'require_reference' => ['sometimes', 'nullable', 'boolean'],
            'sort_order'        => ['sometimes', 'nullable', 'integer', 'min:0'],
            'remove_logo'       => ['nullable', 'boolean'],
            'remove_qr_image'   => ['nullable', 'boolean'],
        ];
    }
}