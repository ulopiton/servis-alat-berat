<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('work-orders.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'request_number' => ['prohibited'],
            'mechanic_name' => ['required', 'integer', Rule::exists('mechanics', 'id_mechanic')],
            'started_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['in_progress', 'completed'])],
        ];
    }

    public function messages(): array
    {
        return [
            'mechanic_name.exists' => 'Mekanik yang dipilih tidak ditemukan.',
            'status.in' => 'Status work order tidak valid.',
        ];
    }
}
