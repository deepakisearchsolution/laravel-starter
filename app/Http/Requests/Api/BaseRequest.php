<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class BaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Common validation messages across all API FormRequests.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => __('messages.validation.required'),
            'string' => __('messages.validation.string'),
            'email' => __('messages.validation.email'),
            'unique' => __('messages.validation.unique'),
            'confirmed' => __('messages.validation.confirmed'),
            'min.string' => __('messages.validation.min_string'),
            'max.string' => __('messages.validation.max_string'),
            'image' => __('messages.validation.image'),
            'mimes' => __('messages.validation.mimes'),
            'in' => __('messages.validation.in'),
            'exists' => __('messages.validation.exists'),
            'integer' => __('messages.validation.integer'),
            'array' => __('messages.validation.array'),
            'date' => __('messages.validation.date'),
            'after_or_equal' => __('messages.validation.after_or_equal'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('messages.common.validation_failed'),
            'errors' => $validator->errors(),
        ], 422));
    }
}
