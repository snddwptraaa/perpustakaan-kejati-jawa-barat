<?php

namespace App\Livewire\Admin;

use App\Models\Book;
use App\Models\Category;
use App\Services\IsbnService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BookManager extends Component
{
    use WithFileUploads, WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $search = '';

    public string $category_id = '';

    public string $judul = '';

    public string $penulis = '';

    public string $penerbit = '';

    public string $tahun_terbit = '';

    public string $isbn = '';

    public string $no_klasifikasi = '';

    public string $lokasi_rak = '';

    public int $stok = 0;

    public int $stok_tersedia = 0;

    public string $deskripsi = '';

    public $cover_image;

    public bool $showArchived = false;

    protected function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'judul' => ['required', 'string', 'max:255'],
            'penulis' => ['required', 'string', 'max:255'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'tahun_terbit' => ['nullable', 'integer', 'between:1000,2100'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'cover_image' => ['nullable', 'image', 'max:2048'],
            'no_klasifikasi' => ['nullable', 'string', 'max:50'],
            'lokasi_rak' => ['nullable', 'string', 'max:50'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_tersedia' => ['required', 'integer', 'min:0', 'lte:stok'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(Book $book): void
    {
        $this->editingId = $book->id;
        foreach (['category_id', 'judul', 'penulis', 'penerbit', 'tahun_terbit', 'isbn', 'no_klasifikasi', 'lokasi_rak', 'stok', 'stok_tersedia', 'deskripsi'] as $field) {
            $this->{$field} = (string) ($book->{$field} ?? '');
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId) {
            $book = Book::findOrFail($this->editingId);
            $activeLoansCount = $book->loans()->whereNull('tanggal_kembali')->count();

            if ((int) $data['stok'] < $activeLoansCount) {
                $this->addError('stok', "Total stok minimal {$activeLoansCount} karena masih ada peminjaman aktif.");

                return;
            }

            if ((int) $data['stok_tersedia'] > ((int) $data['stok'] - $activeLoansCount)) {
                $this->addError('stok_tersedia', 'Stok tersedia harus menyisakan buku yang sedang dipinjam.');

                return;
            }
        }

        try {
            $data['isbn'] = app(IsbnService::class)->normalize($data['isbn'] ?? null);
        } catch (\InvalidArgumentException $exception) {
            $this->addError('isbn', $exception->getMessage());

            return;
        }

        if ($this->cover_image) {
            $oldCover = $this->editingId ? Book::findOrFail($this->editingId)->cover_image : null;
            $data['cover_image'] = $this->cover_image->store('covers', 'public');
            if ($oldCover) {
                Storage::disk('public')->delete($oldCover);
            }
        }

        if ($this->editingId) {
            Book::findOrFail($this->editingId)->update($data);
            Cache::forget('books:options');
            session()->flash('success', 'Data buku berhasil diperbarui.');
        } else {
            Book::create($data);
            Cache::forget('books:options');
            session()->flash('success', 'Buku baru berhasil ditambahkan.');
        }
        $this->resetForm();
    }

    public function archive(int $id): void
    {
        $book = Book::findOrFail($id);
        $book->update(['archived_at' => now()]);
        Cache::forget('books:options');
        session()->flash('success', 'Buku berhasil diarsipkan.');
    }

    public function restoreBook(int $id): void
    {
        Book::findOrFail($id)->update(['archived_at' => null]);
        Cache::forget('books:options');
        session()->flash('success', 'Buku berhasil dipulihkan.');
    }

    public function delete(int $id): void
    {
        $book = Book::withCount(['loans as active_loans_count' => fn ($query) => $query->whereNull('tanggal_kembali')])->findOrFail($id);
        if ($book->active_loans_count > 0 || $book->loans()->exists()) {
            session()->flash('error', 'Buku tidak dapat dihapus karena memiliki histori peminjaman. Arsipkan buku jika tidak lagi digunakan.');

            return;
        }
        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }
        $book->delete();
        Cache::forget('books:options');
        session()->flash('success', 'Buku berhasil dihapus.');
    }

    public function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'category_id', 'judul', 'penulis', 'penerbit', 'tahun_terbit', 'isbn', 'no_klasifikasi', 'lokasi_rak', 'deskripsi', 'cover_image']);
        $this->stok = 0;
        $this->stok_tersedia = 0;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.book-manager', [
            'books' => Book::with('category')->when(! $this->showArchived, fn ($query) => $query->active())->when($this->showArchived, fn ($query) => $query->archived())->when($this->search, fn ($query) => $query->where(fn ($query) => $query->where('judul', 'like', "%{$this->search}%")->orWhere('penulis', 'like', "%{$this->search}%")))->latest()->paginate(10),
            'categories' => Cache::remember('categories:options', now()->addMinutes(10), fn () => Category::orderBy('nama_kategori')->limit(200)->get()),
        ])->layout('layouts.admin', ['title' => 'Koleksi Buku']);
    }
}
