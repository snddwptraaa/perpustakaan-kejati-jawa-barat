<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithPagination;

class UserManager extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'admin';

    public bool $aktif = true;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$this->editingId],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,superadmin'],
            'aktif' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(User $user): void
    {
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role;
        $this->aktif = (bool) ($user->aktif ?? true);
        $this->password = '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();
        if ($this->editingId && $data['password'] === null) {
            unset($data['password']);
        }
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        if ($this->editingId) {
            User::findOrFail($this->editingId)->update($data);
        } else {
            User::create($data);
        }
        session()->flash('success', $this->editingId ? 'Akun berhasil diperbarui.' : 'Akun petugas berhasil ditambahkan.');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        if ($id === auth()->id()) {
            session()->flash('error', 'Akun yang sedang digunakan tidak dapat dihapus.');

            return;
        }
        $user = User::findOrFail($id);
        if ($user->role === 'superadmin' && User::where('role', 'superadmin')->where('aktif', true)->count() <= 1) {
            session()->flash('error', 'Superadmin aktif terakhir tidak dapat dihapus.');

            return;
        }
        $user->update(['aktif' => false]);
        session()->flash('success', 'Akun dinonaktifkan.');
    }

    public function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'email', 'password', 'role']);
        $this->role = 'admin';
        $this->aktif = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.user-manager', ['users' => User::latest()->paginate(10)])->layout('layouts.admin', ['title' => 'Pengguna Admin']);
    }
}
