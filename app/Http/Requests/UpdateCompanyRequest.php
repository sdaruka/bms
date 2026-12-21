<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20'],
            'website' => ['nullable', 'url', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'attendance_check_in' => ['nullable', 'date_format:H:i'],
            'attendance_check_out' => ['nullable', 'date_format:H:i'],
            'weekends' => ['nullable', 'array'],
            'weekends.*' => [Rule::in([
                'Monday', 'Tuesday', 'Wednesday', 'Thursday',
                'Friday', 'Saturday', 'Sunday',
            ])],
            'overtime_multiplier' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'company_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'company_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'company_location_radius' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'map_provider' => ['nullable', Rule::in(['openstreetmap', 'google'])],
            'google_maps_api_key' => ['nullable', 'string', 'max:2048'],
            'holiday_date' => ['nullable', 'date'],
            'holiday_name' => ['nullable', 'string', 'max:255'],
            'delete_holiday' => ['nullable', 'integer'],
            'active_tab' => ['nullable', Rule::in(['general', 'attendance', 'holidays'])],
            'staff' => ['nullable', 'array'],
            'staff.*' => ['array'],
            'staff.*.check_in' => ['nullable', 'date_format:H:i'],
            'staff.*.check_out' => ['nullable', 'date_format:H:i'],
            'staff.*.weekends' => ['nullable', 'array'],
            'staff.*.weekends.*' => [Rule::in([
                'Monday', 'Tuesday', 'Wednesday', 'Thursday',
                'Friday', 'Saturday', 'Sunday',
            ])],
        ];
    }
}
