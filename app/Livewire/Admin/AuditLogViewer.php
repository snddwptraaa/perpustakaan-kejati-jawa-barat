<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use Livewire\Component;
use Livewire\WithPagination;

class AuditLogViewer extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.admin.audit-log-viewer', [
            'logs' => AuditLog::with('user')->when($this->search !== '', fn ($query) => $query->where('aksi', 'like', "%{$this->search}%")->orWhere('entitas', 'like', "%{$this->search}%"))->latest()->paginate(20),
        ])->layout('layouts.admin', ['title' => 'Audit Log']);
    }
}
