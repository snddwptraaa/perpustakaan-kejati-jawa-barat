<?php

namespace Tests\Feature;

use App\Models\Visitor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_timestamps_use_western_indonesian_time(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());

        Carbon::setTestNow(Carbon::create(2026, 8, 20, 9, 0, 0, 'Asia/Jakarta'));

        $visitor = Visitor::create([
            'nama' => 'Pengunjung Uji',
            'instansi_unit' => 'Bagian Hukum',
            'keperluan' => 'Uji waktu',
        ]);

        $this->assertSame('09:00', $visitor->fresh()->created_at->setTimezone('Asia/Jakarta')->format('H:i'));

        Carbon::setTestNow();
    }
}
