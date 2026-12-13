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
            $this->merge([
                'account_number' => trim($this->account_number),
            ]);
        }
    }

    public function rules(): array
    {
        $routeParam = $this->route('bank')
            ?? $this->route('bank_account')
            ?? $this->route('id');

        $bankId = $routeParam instanceof Bank ? $routeParam->id : $routeParam;

        $uniqueAccount = Rule::unique('bank', 'account_number');

        if ($bankId !== null && $bankId !== '') {
            $uniqueAccount = $uniqueAccount->ignore($bankId, 'id');
        }

        return [
            'name'           => ['sometimes', 'required', 'string', 'max:120'],
            'account_number' => ['sometimes', 'nullable', 'string', 'max:100', $uniqueAccount],
            'branch'         => ['sometimes', 'nullable', 'string', 'max:120'],
            'status'         => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}