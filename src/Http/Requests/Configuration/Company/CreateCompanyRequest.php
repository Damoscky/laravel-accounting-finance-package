<?php

namespace Damoscky\AccountingFinance\Http\Requests\Configuration\Company;

use Illuminate\Foundation\Http\FormRequest;

class CreateCompanyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required',
            'email' => 'required|email',
            'tax_number' => 'nullable',
            'phone_number' => 'nullable',
            'tag_line' => 'nullable',
            'rc_number' => 'nullable',
            'address' => 'nullable',
            'logo' => 'nullable',
            'currency' => 'required',
            'symbol' => 'required',
            'commpanyID' => 'nullable'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The company name is required.',
            'email.required' => 'The email address is required.',
            'email.email' => 'Please enter a valid email address.',

            'tax_number.required' => 'The tax number is required.',
            'phone_number.required' => 'The phone number is required.',
            'tag_line.required' => 'The tagline is required.',
            'rc_number.required' => 'The rc number is required.',
            'address.required' => 'The address is required.',
            'logo.required' => 'The logo is required.',
            'currency.required' => 'The currency is required.',
            'symbol.required' => 'The symbol is required.',

            'companyID.required' => 'The Company ID is required.',
        ];
    }
}
