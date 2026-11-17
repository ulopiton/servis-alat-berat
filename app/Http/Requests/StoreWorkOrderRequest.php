<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'request_number' => [
                'required',
                'string',
                'max:20',
                Rule::exists('service_requests', 'request_number')
                    ->where(fn ($query) => $query
                        ->where('servis_request_status', 'diterima')
                        ->where('servis_status', 'proses')),
                Rule::unique('work_orders', 'request_number'),
            ],
            'mechanic_name' => ['required', 'integer', Rule::exists('mechanics', 'id_mechanic')],
            'started_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'request_number.exists' => 'Pilih pengajuan yang sudah disetujui dan masih diproses.',
            'request_number.unique' => 'Pengajuan ini sudah memiliki work order.',
            'mechanic_name.exists' => 'Mekanik yang dipilih tidak ditemukan.',
        ];
    }
}
