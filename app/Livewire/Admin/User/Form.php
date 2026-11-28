<?php

namespace App\Livewire\Admin\User;

use App\Livewire\Concerns\ManagesPermissionMatrix;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Form extends Component
{
    use ManagesPermissionMatrix;

    public ?User $user = null;

    public bool $isEdit = false;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public bool $is_super_admin = false;

    /** @var array<int, int|string> */
    public array $selectedRoles = [];

    public string $selectedUserIdToCopyFrom = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($this->user?->id),
            ],
            'password' => $this->isEdit ? 'nullable|min:6' : 'required|min:6',
            'is_super_admin' => 'boolean',
            'selectedRoles' => 'array',
            'selectedRoles.*' => 'integer|exists:roles,id',
            'selectedPermissions' => 'array',
            'selectedPermissions.*' => 'string|exists:permissions,name',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'is_super_admin' => 'مدير النظام',
            'selectedRoles' => 'الأدوار',
            'selectedPermissions' => 'الصلاحيات',
        ];
    }

    public function mount(?User $user = null): void
    {
        if ($user && $user->exists) {
            $this->user = $user;
            $this->isEdit = true;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->is_super_admin = (bool) $user->is_super_admin;
            $this->selectedRoles = $user->roles->pluck('id')->map(fn ($id) => (string) $id)->all();
            $this->selectedPermissions = $user->getDirectPermissions()->pluck('name')->all();
        }
    }

    public function updatedSelectedUserIdToCopyFrom(string $value): void
    {
        if (! $value) {
            return;
        }

        $sourceUser = User::query()->with(['roles', 'permissions'])->find($value);

        if ($sourceUser) {
            if ($sourceUser->is_super_admin) {
                $this->selectedRoles = [];
                $this->selectedPermissions = PermissionCatalog::all();
            } else {
                $this->selectedRoles = $sourceUser->roles->pluck('id')->map(fn ($id) => (string) $id)->all();
                $this->selectedPermissions = $sourceUser->getDirectPermissions()->pluck('name')->all();
            }

            $this->dispatch('toast', ['message' => 'تم نسخ الأدوار والصلاحيات من المستخدم بنجاح.', 'type' => 'success']);
        }

        $this->selectedUserIdToCopyFrom = '';
    }

    public function save(): mixed
    {
        abort_unless(auth()->user()->can($this->isEdit ? 'users.edit' : 'users.create'), 403);

        $this->validate();

        if (! auth()->user()->is_super_admin) {
            $this->is_super_admin = $this->isEdit ? (bool) $this->user->is_super_admin : false;
        }

        if ($this->isEdit && ! $this->is_super_admin && $this->user->is_super_admin) {
            if (User::query()->where('is_super_admin', true)->count() <= 1) {
                $this->addError('is_super_admin', 'يجب أن يبقى مدير نظام (Super Admin) واحد على الأقل.');

                return null;
            }
        }

        $userData = [
            'name' => $this->name,
            'email' => $this->email,
            'is_super_admin' => $this->is_super_admin,
        ];

        if ($this->password) {
            $userData['password'] = Hash::make($this->password);
        }

        if ($this->isEdit) {
            $this->user->update($userData);
            $user = $this->user;
        } else {
            $user = User::create($userData);
        }

        if ($user->is_super_admin) {
            $user->syncRoles([]);
            $user->syncPermissions([]);
        } else {
            $roleIds = array_map('intval', $this->selectedRoles);
            $user->syncRoles(Role::query()->whereIn('id', $roleIds)->get());
            $user->syncPermissions(array_values(array_diff($this->cleanSelectedPermissions(), $this->inheritedPermissions())));
        }

        session()->flash('success', $this->isEdit ? 'تم تحديث بيانات المستخدم بنجاح.' : 'تم إنشاء المستخدم بنجاح.');

        return redirect()->route('users.index');
    }

    /**
     * Permissions the selected roles already grant, so the matrix can show them as locked.
     *
     * @return array<int, string>
     */
    protected function inheritedPermissions(): array
    {
        if (empty($this->selectedRoles)) {
            return [];
        }

        return Role::query()
            ->whereIn('id', array_map('intval', $this->selectedRoles))
            ->with('permissions:id,name')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();
    }

    protected function canEditPermissionMatrix(): bool
    {
        return ! $this->is_super_admin;
    }

    public function render(): View
    {
        abort_unless(auth()->user()->can($this->isEdit ? 'users.edit' : 'users.create'), 403);

        $otherUsers = User::query()
            ->when($this->isEdit, fn ($q) => $q->where('id', '!=', $this->user->id))
            ->get();

        return view('livewire.admin.user.form', [
            'otherUsers' => $otherUsers,
            'roles' => Role::query()->where('guard_name', 'web')->withCount('permissions')->orderBy('name')->get(),
            'menus' => PermissionCatalog::byMenu(),
            'inheritedPermissions' => $this->inheritedPermissions(),
        ])->extends('admin.layouts.app')->section('content');
    }
}
