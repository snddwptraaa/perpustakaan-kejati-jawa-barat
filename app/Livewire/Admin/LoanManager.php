<?php

namespace App\Livewire\Admin;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Services\CirculationService;
use App\Services\XlsxReportWriter;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoanManager extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public string $search = '';

    public string $book_id = '';

    public string $member_id = '';

    public string $nama_peminjam = '';

    public string $nip_peminjam = '';

    public string $instansi_unit = '';

    public string $tanggal_pinjam = '';

    public string $tanggal_jatuh_tempo = '';

    public string $catatan = '';

    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $bookSearch = '';

    public string $memberSearch = '';

    protected function rules(): array
    {
        return [
            'book_id' => ['required', 'exists:books,id'],
            'member_id' => ['nullable', 'exists:members,id'],
            'nama_peminjam' => ['required', 'string', 'max:255'],
            'nip_peminjam' => ['nullable', 'string', 'max:30'],
            'instansi_unit' => ['nullable', 'string', 'max:255'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_jatuh_tempo' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'catatan' => ['nullable', 'string'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->tanggal_pinjam = now()->toDateString();
        $this->tanggal_jatuh_tempo = now()->addDays(7)->toDateString();
        $this->showForm = true;
    }

    public function updatedTanggalPinjam(): void
    {
        if ($this->tanggal_pinjam) {
            $this->tanggal_jatuh_tempo = Carbon::parse($this->tanggal_pinjam)->addDays(7)->toDateString();
        }
    }

    public function save(): void
    {
        $data = $this->validate();

        try {
            app(CirculationService::class)->borrow($data, (int) auth()->id());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        } catch (\RuntimeException $exception) {
            $this->addError('book_id', $exception->getMessage());

            return;
        }

        session()->flash('success', 'Peminjaman berhasil dicatat.');
        $this->resetForm();
    }

    public function returnBook(int $id): void
    {
        try {
            app(CirculationService::class)->return(Loan::findOrFail($id), (int) auth()->id());
        } catch (\RuntimeException $exception) {
            session()->flash('error', $exception->getMessage());

            return;
        }

        session()->flash('success', 'Pengembalian buku berhasil dicatat.');
    }

    public function extendLoan(int $id): void
    {
        try {
            app(CirculationService::class)->extend(Loan::findOrFail($id), (int) auth()->id());
            session()->flash('success', 'Peminjaman berhasil diperpanjang tujuh hari.');
        } catch (\RuntimeException $exception) {
            session()->flash('error', $exception->getMessage());
        }
    }

    public function resetForm(): void
    {
        $this->reset(['showForm', 'book_id', 'member_id', 'nama_peminjam', 'nip_peminjam', 'instansi_unit', 'tanggal_pinjam', 'tanggal_jatuh_tempo', 'catatan']);
        $this->resetValidation();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedBookSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMemberSearch(): void
    {
        $this->resetPage();
    }

    public function exportXlsx(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $writer = app(XlsxReportWriter::class);
        $filename = 'laporan-peminjaman-'.now()->format('Y-m-d_H-i-s').'.xlsx';

        return $writer->download($filename, ['Nama Peminjam', 'NIP', 'Instansi / Unit', 'Judul Buku', 'Tanggal Pinjam', 'Jatuh Tempo', 'Tanggal Kembali', 'Status', 'Petugas', 'Catatan'], function (callable $appendRow): void {
            $this->filteredLoansQuery()
                ->with(['book', 'petugas'])
                ->latest()
                ->chunkById(500, function ($loans) use ($appendRow): void {
                    foreach ($loans as $loan) {
                        $appendRow([
                            $loan->nama_peminjam ?? '',
                            $loan->nip_peminjam ?? '',
                            $loan->instansi_unit ?? '',
                            $loan->book?->judul ?? '',
                            $loan->tanggal_pinjam?->format('Y-m-d') ?? '',
                            $loan->tanggal_jatuh_tempo?->format('Y-m-d') ?? '',
                            $loan->tanggal_kembali?->format('Y-m-d') ?? '',
                            $loan->current_status,
                            $loan->petugas?->name ?? '',
                            $loan->catatan ?? '',
                        ]);
                    }
                });
        });
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $filename = 'laporan-peminjaman-'.now()->format('Y-m-d_H-i-s').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nama Peminjam', 'NIP', 'Instansi / Unit', 'Judul Buku', 'Tanggal Pinjam', 'Jatuh Tempo', 'Tanggal Kembali', 'Status', 'Petugas', 'Catatan']);

            $this->filteredLoansQuery()
                ->with(['book', 'petugas'])
                ->latest()
                ->chunkById(500, function ($loans) use ($handle): void {
                    foreach ($loans as $loan) {
                        fputcsv($handle, [
                            $loan->nama_peminjam,
                            $loan->nip_peminjam ?? '',
                            $loan->instansi_unit ?? '',
                            $loan->book?->judul ?? '',
                            $loan->tanggal_pinjam?->format('Y-m-d') ?? '',
                            $loan->tanggal_jatuh_tempo?->format('Y-m-d') ?? '',
                            $loan->tanggal_kembali?->format('Y-m-d') ?? '',
                            $loan->current_status,
                            $loan->petugas?->name ?? '',
                            $loan->catatan ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredLoansQuery()
    {
        return Loan::query()->filtered($this->search, $this->statusFilter)
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('tanggal_pinjam', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('tanggal_pinjam', '<=', $this->dateTo));
    }

    public function render()
    {
        return view('livewire.admin.loan-manager', [
            'loans' => $this->filteredLoansQuery()
                ->with(['book', 'petugas', 'member'])
                ->latest()
                ->paginate(10),
            'books' => Book::active()
                ->where('stok_tersedia', '>', 0)
                ->when($this->bookSearch !== '', fn ($query) => $query->where(function ($query): void {
                    $query->where('judul', 'like', "%{$this->bookSearch}%")
                        ->orWhere('penulis', 'like', "%{$this->bookSearch}%");
                }))
                ->orderBy('judul')
                ->limit(50)
                ->get(),
            'members' => Member::active()
                ->when($this->memberSearch !== '', fn ($query) => $query->where(function ($query): void {
                    $query->where('nama', 'like', "%{$this->memberSearch}%")
                        ->orWhere('nip', 'like', "%{$this->memberSearch}%");
                }))
                ->orderBy('nama')
                ->limit(50)
                ->get(),
        ])->layout('layouts.admin', ['title' => 'Peminjaman']);
    }
}
