<?php

namespace Tests\Feature;

use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\LoanManager;
use App\Livewire\Admin\VisitorReport;
use App\Livewire\Guest\VisitorForm;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use App\Models\Visitor;
use App\Services\CirculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class LibraryRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrowing_unavailable_book_rejects_without_creating_loan(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $book = Book::factory()->unavailable()->create();

        try {
            app(CirculationService::class)->borrow($this->loanData($book), $user->id);
            $this->fail('Expected unavailable-book validation to be thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('book_id', $exception->errors());
        }

        $this->assertDatabaseCount('loans', 0);
        $this->assertSame(0, $book->fresh()->stok_tersedia);
    }

    public function test_returning_a_loan_twice_is_idempotent(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $book = Book::factory()->create(['stok' => 1, 'stok_tersedia' => 1]);
        $loan = app(CirculationService::class)->borrow($this->loanData($book), $user->id);

        app(CirculationService::class)->return($loan, $user->id);
        app(CirculationService::class)->return($loan, $user->id);

        $this->assertSame(1, $book->fresh()->stok_tersedia);
        $this->assertSame('dikembalikan', $loan->fresh()->current_status);
        $this->assertDatabaseCount('loans', 1);
    }

    public function test_return_rejects_already_full_stock_and_rolls_back(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $book = Book::factory()->create(['stok' => 1, 'stok_tersedia' => 1]);
        $loan = Loan::factory()->create([
            'book_id' => $book->id,
            'petugas_id' => $user->id,
            'tanggal_pinjam' => today(),
            'tanggal_jatuh_tempo' => today()->addDays(7),
            'status' => 'dipinjam',
        ]);

        $this->expectException(RuntimeException::class);
        app(CirculationService::class)->return($loan, $user->id);

        $this->assertSame('dipinjam', $loan->fresh()->status);
        $this->assertSame(1, $book->fresh()->stok_tersedia);
    }

    public function test_loan_can_be_extended_once_by_seven_days(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $loan = Loan::factory()->create([
            'petugas_id' => $user->id,
            'tanggal_pinjam' => today(),
            'tanggal_jatuh_tempo' => today()->addDays(7),
            'jumlah_perpanjangan' => 0,
            'status' => 'dipinjam',
        ]);

        $extended = app(CirculationService::class)->extend($loan, $user->id);

        $this->assertSame(1, $extended->jumlah_perpanjangan);
        $this->assertTrue($extended->tanggal_jatuh_tempo->isSameDay(today()->addDays(14)));
        $this->assertSame('dipinjam', $extended->status);

        $this->expectException(RuntimeException::class);
        app(CirculationService::class)->extend($extended, $user->id);
    }

    public function test_overdue_loan_extension_starts_from_today_and_resets_status(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $loan = Loan::factory()->create([
            'petugas_id' => $user->id,
            'tanggal_pinjam' => today()->subDays(20),
            'tanggal_jatuh_tempo' => today()->subDays(3),
            'jumlah_perpanjangan' => 0,
            'status' => 'terlambat',
        ]);

        $extended = app(CirculationService::class)->extend($loan, $user->id);

        $this->assertTrue($extended->tanggal_jatuh_tempo->isSameDay(today()->addDays(7)));
        $this->assertSame('dipinjam', $extended->status);
        $this->assertNull($extended->tanggal_kembali);
    }

    public function test_rendering_overdue_loans_does_not_persist_derived_status(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $loan = Loan::factory()->create([
            'petugas_id' => $user->id,
            'tanggal_pinjam' => today()->subDays(8),
            'tanggal_jatuh_tempo' => today()->subDay(),
            'status' => 'dipinjam',
        ]);

        Livewire::actingAs($user)
            ->test(LoanManager::class)
            ->assertSee('Terlambat');

        $this->assertSame('dipinjam', $loan->fresh()->status);
    }

    public function test_visitor_submission_creates_session_for_catalog_access(): void
    {
        RateLimiter::clear('visitor-submit:127.0.0.1');

        Livewire::test(VisitorForm::class)
            ->set('nama', 'Pengunjung Uji')
            ->set('instansi_unit', 'Bagian Hukum')
            ->set('keperluan', 'Mencari referensi')
            ->call('submit')
            ->assertRedirect(route('katalog', absolute: false));

        $this->assertDatabaseHas('visitors', ['nama' => 'Pengunjung Uji']);
        $this->assertTrue((bool) session('visitor_checked_in'));
        $this->assertSame(now()->toDateString(), session('visitor_checked_in_at'));
    }

    public function test_catalog_requires_a_same_day_visitor_session(): void
    {
        $this->get(route('katalog'))
            ->assertRedirect(route('kunjungan'));
    }

    public function test_visitor_submission_is_rate_limited_before_creation(): void
    {
        $key = 'visitor-submit:127.0.0.1';
        RateLimiter::clear($key);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            RateLimiter::hit($key, 60);
        }

        Livewire::test(VisitorForm::class)
            ->set('nama', 'Pengunjung Terlambat')
            ->set('instansi_unit', 'Bagian Hukum')
            ->set('keperluan', 'Penelitian')
            ->call('submit')
            ->assertHasErrors('nama');

        $this->assertDatabaseMissing('visitors', ['nama' => 'Pengunjung Terlambat']);
        RateLimiter::clear($key);
    }

    public function test_successful_visitor_submissions_consume_rate_limit_slots(): void
    {
        $key = 'visitor-submit:127.0.0.1';
        RateLimiter::clear($key);

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            Livewire::test(VisitorForm::class)
                ->set('nama', "Pengunjung {$attempt}")
                ->set('instansi_unit', 'Bagian Hukum')
                ->set('keperluan', 'Penelitian')
                ->call('submit')
                ->assertRedirect(route('katalog', absolute: false));
        }

        Livewire::test(VisitorForm::class)
            ->set('nama', 'Pengunjung Diblokir')
            ->set('instansi_unit', 'Bagian Hukum')
            ->set('keperluan', 'Penelitian')
            ->call('submit')
            ->assertHasErrors('nama');

        $this->assertDatabaseCount('visitors', 10);
        RateLimiter::clear($key);
    }

    public function test_category_cache_is_invalidated_after_category_mutation(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Category::factory()->create(['nama_kategori' => 'Lama']);
        Cache::put('categories:options', collect(), 600);

        Livewire::actingAs($user)
            ->test(CategoryManager::class)
            ->call('create')
            ->set('nama_kategori', 'Baru')
            ->call('save');

        $this->assertFalse(Cache::has('categories:options'));
    }

    public function test_category_duplicate_is_rejected_by_livewire_validation(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Category::factory()->create(['nama_kategori' => 'Hukum Pidana', 'slug' => 'hukum-pidana']);

        Livewire::actingAs($user)
            ->test(CategoryManager::class)
            ->call('create')
            ->set('nama_kategori', 'Hukum Pidana')
            ->call('save')
            ->assertHasErrors(['nama_kategori' => 'unique']);
    }

    public function test_csv_exports_start_with_utf8_bom(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Visitor::factory()->create();

        $visitorComponent = Livewire::actingAs($user)
            ->test(VisitorReport::class)
            ->call('exportCsv');

        $visitorCsv = base64_decode(data_get($visitorComponent->effects, 'download.content'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $visitorCsv);

        $loanComponent = Livewire::actingAs($user)
            ->test(LoanManager::class)
            ->call('exportCsv');

        $loanCsv = base64_decode(data_get($loanComponent->effects, 'download.content'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $loanCsv);
    }

    public function test_non_superadmin_cannot_access_superadmin_routes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.audit'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertForbidden();
    }

    /** @return array<string, mixed> */
    private function loanData(Book $book): array
    {
        return [
            'book_id' => $book->id,
            'nama_peminjam' => 'Peminjam Uji',
            'nip_peminjam' => null,
            'instansi_unit' => 'Unit Uji',
            'tanggal_pinjam' => today()->toDateString(),
            'tanggal_jatuh_tempo' => today()->addDays(7)->toDateString(),
            'catatan' => null,
        ];
    }
}
