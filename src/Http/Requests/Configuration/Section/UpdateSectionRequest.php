<?php

namespace Damoscky\AccountingFinance\Http\Requests\Configuration\Section;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionRequest extends FormRequest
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
            'company_id' => 'required|exists:fin_companies,id',
            'description' => 'nullable',
            'sectionID' => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The company name is required.',
            'company_id.required' => 'The company ID is required.',
            'company_id.exists' => 'The selected company ID does not exist.',
            'description.required' => 'The description is required.',
            'sectionID.required' => 'The section id is required.',
        ];
    }
}
