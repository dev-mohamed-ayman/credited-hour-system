<?php

namespace App\Livewire\Admin\Role;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Index extends Component
{
    #[Url(except: '')]
    public string $search = '';

    public function delete(int $roleId): void
    {
        abort_unless(auth()->user()->can('roles.delete'), 403);

        $role = Role::query()->withCount('users')->find($roleId);

        if (! $role) {
            return;
        }

        if ($role->users_count > 0) {
            $this->dispatch('toast', ['message' => "لا يمكن حذف الدور لأنه مخصص لعدد {$role->users_count} مستخدم. أزل الدور منهم أولاً.", 'type' => 'error']);

            return;
        }

        $role->delete();

        $this->dispatch('toast', ['message' => 'تم حذف الدور بنجاح.', 'type' => 'success']);
    }

    public function render(): View
    {
        abort_unless(auth()->user()->can('roles.view'), 403);

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->when($this->search, fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get();

        return view('livewire.admin.role.index', [
            'roles' => $roles,
        ])->extends('admin.layouts.app')->section('content');
    }
}
