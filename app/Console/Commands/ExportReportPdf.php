<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Models\Visitor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\View;
use RuntimeException;

class ExportReportPdf extends Command
{
    protected $signature = 'reports:pdf {type : visitors atau loans} {--from=} {--to=} {--path=}';

    protected $description = 'Membuat HTML laporan siap cetak sebagai PDF.';

    public function handle(): int
    {
        $type = $this->argument('type');
        if (! in_array($type, ['visitors', 'loans'], true)) {
            $this->error('Jenis laporan harus visitors atau loans.');

            return self::INVALID;
        }

        $from = $this->option('from');
        $to = $this->option('to');
        $query = $type === 'visitors' ? Visitor::query() : Loan::with('book');
        if ($from) {
            $query->whereDate($type === 'visitors' ? 'created_at' : 'tanggal_pinjam', '>=', $from);
        }
        if ($to) {
            $query->whereDate($type === 'visitors' ? 'created_at' : 'tanggal_pinjam', '<=', $to);
        }
        $rows = $query->latest()->get();
        $html = View::make('reports.library', compact('type', 'from', 'to', 'rows'))->render();
        $path = $this->option('path') ?: storage_path('app/reports/'.$type.'-'.now()->format('Y-m-d_H-i-s').'.html');
        if (! is_dir(dirname($path)) && ! mkdir(dirname($path), 0750, true) && ! is_dir(dirname($path))) {
            throw new RuntimeException('Direktori laporan tidak dapat dibuat.');
        }
        file_put_contents($path, $html);
        $this->info("Laporan HTML siap dicetak menjadi PDF: {$path}");

        return self::SUCCESS;
    }
}
