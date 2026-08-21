<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    protected $model = Loan::class;

    public function definition(): array
    {
        $tanggalPinjam = fake()->dateTimeBetween('-14 days', 'today');

        return [
            'book_id' => Book::factory(),
            'petugas_id' => User::factory(),
            'member_id' => null,
            'nama_peminjam' => fake()->name(),
            'nip_peminjam' => fake()->optional()->numerify('##################'),
            'instansi_unit' => fake()->optional()->company(),
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_jatuh_tempo' => (clone $tanggalPinjam)->modify('+7 days'),
            'tanggal_kembali' => null,
            'jumlah_perpanjangan' => 0,
            'tanggal_perpanjangan' => null,
            'status' => 'dipinjam',
            'denda' => 0,
            'denda_dibayar' => 0,
            'denda_dibayar_pada' => null,
            'catatan' => null,
        ];
    }

    public function forMember(?Member $member = null): static
    {
        return $this->state([
            'member_id' => $member?->getKey() ?? Member::factory(),
        ]);
    }

    public function returned(): static
    {
        return $this->state([
            'tanggal_kembali' => today(),
            'status' => 'dikembalikan',
        ]);
    }

    public function overdue(): static
    {
        return $this->state([
            'tanggal_pinjam' => today()->subDays(14),
            'tanggal_jatuh_tempo' => today()->subDays(7),
            'status' => 'terlambat',
            'tanggal_kembali' => null,
        ]);
    }
}
