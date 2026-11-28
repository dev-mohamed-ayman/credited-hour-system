<?php

namespace App\Livewire\Admin\Role;

use App\Livewire\Concerns\ManagesPermissionMatrix;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Form extends Component
{
    use ManagesPermissionMatrix;

    public ?Role $role = null;

    public bool $isEdit = false;

    public string $name = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->role?->id),
            ],
            'selectedPermissions' => 'array',
            'selectedPermissions.*' => 'string|exists:permissions,name',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'اسم الدور مطلوب.',
            'name.unique' => 'يوجد دور بنفس الاسم بالفعل.',
            'name.max' => 'اسم الدور طويل جداً.',
        ];
    }

    public function mount(?Role $role = null): void
    {
        if ($role && $role->exists) {
            $this->role = $role;
            $this->isEdit = true;
            $this->name = $role->name;
            $this->selectedPermissions = $role->permissions->pluck('name')->all();
        }
    }

    public function save(): mixed
    {
        abort_unless(auth()->user()->can($this->isEdit ? 'roles.edit' : 'roles.create'), 403);

        $this->validate();

        $role = $this->isEdit
            ? tap($this->role)->update(['name' => $this->name])
            : Role::create(['name' => $this->name, 'guard_name' => 'web']);

        $role->syncPermissions($this->cleanSelectedPermissions());

        session()->flash('success', $this->isEdit ? 'تم تحديث الدور بنجاح.' : 'تم إنشاء الدور بنجاح.');

        return redirect()->route('roles.index');
    }

    public function render(): View
    {
        abort_unless(auth()->user()->can($this->isEdit ? 'roles.edit' : 'roles.create'), 403);

        return view('livewire.admin.role.form', [
            'menus' => PermissionCatalog::byMenu(),
        ])->extends('admin.layouts.app')->section('content');
    }
}
