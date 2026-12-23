<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBankRequest extends FormRequest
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
        return [
            'name'              => ['required', 'string', 'max:120'],
            'account_name'      => ['nullable', 'string', 'max:150'],
            'account_number'    => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('bank', 'account_number')->whereNull('deleted_at'),
            ],
            'currency'          => ['nullable', 'in:USD,KHR,BOTH'],
            'payment_type'      => ['nullable', 'in:khqr,transfer,ewallet,card'],
            'logo'              => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'qr_image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'bakong_id'         => ['nullable', 'string', 'max:120'],
            'branch'            => ['nullable', 'string', 'max:120'],
            'branch_id'         => ['nullable', 'integer', 'exists:stores,id'],
            'status'            => ['nullable', 'boolean'],
            'is_default'        => ['nullable', 'boolean'],
            'show_on_pos'       => ['nullable', 'boolean'],
            'show_on_receipt'   => ['nullable', 'boolean'],
            'require_reference' => ['nullable', 'boolean'],
            'sort_order'        => ['nullable', 'integer', 'min:0'],
        ];
    }
}