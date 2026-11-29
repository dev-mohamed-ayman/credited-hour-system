<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class StorePushSubscriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth('student')->check();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'url:https', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'in:aesgcm,aes128gcm'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'endpoint.required' => 'بيانات الاشتراك في الإشعارات غير مكتملة.',
            'endpoint.url' => 'رابط الاشتراك في الإشعارات غير صالح.',
            'keys.p256dh.required' => 'مفتاح الاشتراك في الإشعارات مفقود.',
            'keys.auth.required' => 'مفتاح الاشتراك في الإشعارات مفقود.',
        ];
    }
}
