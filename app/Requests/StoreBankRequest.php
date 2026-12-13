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

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:100', Rule::unique('bank', 'account_number')],
            'branch'         => ['nullable', 'string', 'max:120'],
            'status'         => ['nullable', 'boolean'],
        ];
    }
}