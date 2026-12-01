<?php

namespace Damoscky\AccountingFinance\Http\Requests\Configuration\Localisation;

use Illuminate\Foundation\Http\FormRequest;



class LocalisationRequest extends FormRequest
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
            'fiscal_year_start' => 'nullable|string',
            'year_denotes' => 'nullable|string',
            'timezone' => 'nullable|string',
            'date_format' => 'nullable|string',
            'date_separator' => 'nullable|string',
            'percent_position' => 'nullable|string',
            'discount_location' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'fiscal_year_start.required' => 'The fiscal year start is required.',
            'year_denotes.required' => 'The year denotes is required.',
            'timezone.required' => 'The timezone is required.',
            'date_format.required' => 'The date_format is required.',
            'date_separator.required' => 'The date separator is required.',
            'percent_position.required' => 'The percent position is required.',
            'discount_location.required' => 'The discount location is required.',
        ];
    }
}
