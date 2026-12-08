<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id'   => ['required', 'integer', 'exists:categories,id'],
            'subject'       => ['required', 'string', 'max:255'],
            'description'   => ['required', 'string'],
            'priority'      => ['nullable', Rule::enum(TicketPriority::class)],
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
