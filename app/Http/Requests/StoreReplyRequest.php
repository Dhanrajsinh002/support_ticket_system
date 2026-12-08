<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body'          => ['required', 'string'],
            'is_internal'   => ['nullable', 'boolean'],
            'attachments'   => ['nullable', 'array', 'max:2'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.max'        => 'You may not upload more than 2 attachments.',
            'attachments.*.mimes'    => 'Attachments must be a PDF, JPG, JPEG, or PNG file.',
            'attachments.*.max'      => 'Each attachment must not exceed 2MB.',
        ];
    }
}
