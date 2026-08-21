<?php

namespace App\Livewire\Admin;

use App\Models\Visitor;
use App\Services\AuditLogger;
use App\Services\XlsxReportWriter;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitorReport extends Component
{
    use WithPagination;

    public string $search = '';

    public string $date = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $nama = '';

    public string $nip = '';

    public string $instansi_unit = '';

    public string $no_hp = '';

    public string $keperluan = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDate(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'instansi_unit' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'keperluan' => ['required', 'string', 'max:255'],
        ];
    }

    public function edit(int $id): void
    {
        $visitor = Visitor::findOrFail($id);
        $this->editingId = $id;
        foreach (['nama', 'nip', 'instansi_unit', 'no_hp', 'keperluan'] as $field) {
            $this->{$field} = (string) ($visitor->{$field} ?? '');
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();
        $visitor = Visitor::findOrFail($this->editingId);
        $before = $visitor->toArray();
        $visitor->update($data);
        app(AuditLogger::class)->model('koreksi', $visitor, $before, $visitor->fresh()->toArray());
        $this->reset(['showForm', 'editingId', 'nama', 'nip', 'instansi_unit', 'no_hp', 'keperluan']);
        session()->flash('success', 'Data kunjungan berhasil dikoreksi.');
    }

    public function exportXlsx(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $writer = app(XlsxReportWriter::class);
        $filename = 'laporan-pengunjung-'.now()->format('Y-m-d_H-i-s').'.xlsx';

        return $writer->download($filename, ['Nama', 'NIP', 'Instansi / Unit', 'No. HP', 'Keperluan', 'Waktu Kunjungan'], function (callable $appendRow): void {
            $this->filteredVisitorsQuery()
                ->latest()
                ->chunkById(500, function ($visitors) use ($appendRow): void {
                    foreach ($visitors as $visitor) {
                        $appendRow([
                            $visitor->nama ?? '',
                            $visitor->nip ?? '',
                            $visitor->instansi_unit ?? '',
                            $visitor->no_hp ?? '',
                            $visitor->keperluan ?? '',
                            $visitor->created_at?->format('Y-m-d H:i:s') ?? '',
                        ]);
                    }
                });
        });
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $filename = 'laporan-pengunjung-'.now()->format('Y-m-d_H-i-s').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nama', 'NIP', 'Instansi / Unit', 'No. HP', 'Keperluan', 'Waktu Kunjungan']);

            $this->filteredVisitorsQuery()
                ->latest()
                ->chunkById(500, function ($visitors) use ($handle): void {
                    foreach ($visitors as $visitor) {
                        fputcsv($handle, [
                            $visitor->nama,
                            $visitor->nip ?? '',
                            $visitor->instansi_unit,
                            $visitor->no_hp ?? '',
                            $visitor->keperluan,
                            $visitor->created_at->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredVisitorsQuery()
    {
        return Visitor::query()->filtered($this->search, $this->date)
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->dateTo));
    }

    public function render()
    {
        return view('livewire.admin.visitor-report', [
            'visitors' => $this->filteredVisitorsQuery()->latest()->paginate(15),
        ])->layout('layouts.admin', ['title' => 'Pengunjung']);
    }
}
