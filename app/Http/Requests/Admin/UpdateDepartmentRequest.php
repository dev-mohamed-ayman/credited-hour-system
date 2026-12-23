<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'specialization_id' => 'required|exists:specializations,id',
            'name' => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'specialization_id.required' => 'يجب اختيار التخصص',
            'specialization_id.exists' => 'التخصص المختار غير موجود',
            'name.required' => 'اسم الشعبة مطلوب',
        ];
    }
}
