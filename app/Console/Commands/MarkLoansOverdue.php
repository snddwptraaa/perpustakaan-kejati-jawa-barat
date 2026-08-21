<?php

namespace App\Console\Commands;

use App\Models\Loan;
use Illuminate\Console\Command;

class MarkLoansOverdue extends Command
{
    protected $signature = 'loans:mark-overdue';

    protected $description = 'Menandai peminjaman yang melewati jatuh tempo.';

    public function handle(): int
    {
        $today = today()->toDateString();
        $returned = Loan::query()
            ->whereNotNull('tanggal_kembali')
            ->where('status', '!=', 'dikembalikan')
            ->update(['status' => 'dikembalikan']);

        $overdue = Loan::query()
            ->whereNull('tanggal_kembali')
            ->whereDate('tanggal_jatuh_tempo', '<', $today)
            ->where('status', '!=', 'terlambat')
            ->update(['status' => 'terlambat']);

        $active = Loan::query()
            ->whereNull('tanggal_kembali')
            ->whereDate('tanggal_jatuh_tempo', '>=', $today)
            ->where('status', '!=', 'dipinjam')
            ->update(['status' => 'dipinjam']);

        $this->info("{$overdue} peminjaman ditandai terlambat.");
        $this->info("{$active} peminjaman aktif disinkronkan sebagai dipinjam.");
        $this->info("{$returned} peminjaman dikembalikan disinkronkan.");

        return self::SUCCESS;
    }
}
