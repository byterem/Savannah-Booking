<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'party_size' => ['required', 'integer', 'min:1', 'max:'.config('restaurant.max_party')],
            'name' => ['required', 'string', 'max:80'],
            // Kenyan mobile: 07xx, 01xx, +2547xx, 2547xx
            'phone' => ['required', 'regex:/^(?:\+?254|0)[17]\d{8}$/'],
            'special_requests' => ['nullable', 'string', 'max:300'],
            'reminder_channel' => ['nullable', 'in:sms,whatsapp,none'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a Kenyan phone number, like 0712 345 678.',
            'party_size.max' => 'For groups bigger than '.config('restaurant.max_party').', please call us.',
            'special_requests.max' => 'Special requests can be up to 300 characters.',
        ];
    }
}
