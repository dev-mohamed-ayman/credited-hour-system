<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'department_ids' => 'nullable|array',
            'department_ids.*' => 'exists:departments,id',
            'students_can_change_photo' => ['boolean'],
            'military_required_for_males' => [
                'nullable',
                'boolean',
                function ($attribute, $value, $fail) {
                    if ($value && \App\Models\Level::where('military_required_for_males', true)->where('id', '!=', $this->route('level')->id)->exists()) {
                        $fail('التربية العسكرية للذكور محددة بالفعل لفرقة أخرى');
                    }
                },
            ],
            'military_required_for_females' => [
                'nullable',
                'boolean',
                function ($attribute, $value, $fail) {
                    if ($value && \App\Models\Level::where('military_required_for_females', true)->where('id', '!=', $this->route('level')->id)->exists()) {
                        $fail('التربية العسكرية للإناث محددة بالفعل لفرقة أخرى');
                    }
                },
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'military_required_for_males' => $this->boolean('military_required_for_males'),
            'military_required_for_females' => $this->boolean('military_required_for_females'),
            'students_can_change_photo' => $this->boolean('students_can_change_photo'),
        ]);
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم الفرقة الدراسية مطلوب',
            'department_ids.array' => 'يجب أن تكون الشعب مصفوفة',
            'department_ids.*.exists' => 'إحدى الشعب المختارة غير موجودة',
        ];
    }
}
