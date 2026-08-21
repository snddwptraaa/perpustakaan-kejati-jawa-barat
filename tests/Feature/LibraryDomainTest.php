<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use App\Services\CirculationService;
use App\Services\IsbnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LibraryDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_isbn_service_normalizes_and_validates_checksum(): void
    {
        $service = app(IsbnService::class);
        $this->assertSame('9780306406157', $service->normalize('978-0306406157'));
        $this->assertSame('0306406152', $service->normalize('0-306-40615-2'));
        $this->expectException(\InvalidArgumentException::class);
        $service->normalize('9780306406158');
    }

    public function test_borrow_and_return_update_stock_atomically(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['nama_kategori' => 'Hukum', 'slug' => 'hukum']);
        $book = Book::create(['category_id' => $category->id, 'judul' => 'Buku', 'penulis' => 'Penulis', 'stok' => 1, 'stok_tersedia' => 1]);
        $loan = app(CirculationService::class)->borrow([
            'book_id' => $book->id, 'nama_peminjam' => 'Sari', 'nip_peminjam' => null, 'instansi_unit' => 'Unit',
            'tanggal_pinjam' => today()->toDateString(), 'tanggal_jatuh_tempo' => today()->addDays(7)->toDateString(), 'catatan' => null,
        ], $user->id);
        $this->assertSame(0, $book->fresh()->stok_tersedia);
        app(CirculationService::class)->return($loan, $user->id);
        $this->assertSame(1, $book->fresh()->stok_tersedia);
        $this->assertSame('dikembalikan', $loan->fresh()->current_status);
    }

    public function test_overdue_command_reconciles_all_persisted_statuses(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['nama_kategori' => 'Hukum', 'slug' => 'hukum']);
        $book = Book::create(['category_id' => $category->id, 'judul' => 'Buku', 'penulis' => 'Penulis', 'stok' => 3, 'stok_tersedia' => 0]);
        $overdue = Loan::create(['book_id' => $book->id, 'petugas_id' => $user->id, 'nama_peminjam' => 'Sari', 'tanggal_pinjam' => today()->subDays(10), 'tanggal_jatuh_tempo' => today()->subDay(), 'status' => 'dipinjam']);
        $future = Loan::create(['book_id' => $book->id, 'petugas_id' => $user->id, 'nama_peminjam' => 'Budi', 'tanggal_pinjam' => today(), 'tanggal_jatuh_tempo' => today()->addDay(), 'status' => 'terlambat']);
        $returned = Loan::create(['book_id' => $book->id, 'petugas_id' => $user->id, 'nama_peminjam' => 'Cici', 'tanggal_pinjam' => today()->subDays(10), 'tanggal_jatuh_tempo' => today()->subDay(), 'tanggal_kembali' => today(), 'status' => 'terlambat']);

        Artisan::call('loans:mark-overdue');

        $this->assertSame('terlambat', $overdue->fresh()->status);
        $this->assertSame('dipinjam', $future->fresh()->status);
        $this->assertSame('dikembalikan', $returned->fresh()->status);

        Artisan::call('loans:mark-overdue');
        $this->assertSame('terlambat', $overdue->fresh()->status);
        $this->assertSame('dipinjam', $future->fresh()->status);
        $this->assertSame('dikembalikan', $returned->fresh()->status);
    }

    public function test_overdue_command_keeps_due_today_as_active(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $loan = Loan::factory()->create([
            'petugas_id' => $user->id,
            'tanggal_jatuh_tempo' => today(),
            'status' => 'terlambat',
        ]);

        Artisan::call('loans:mark-overdue');

        $this->assertSame('dipinjam', $loan->fresh()->status);
    }
}
