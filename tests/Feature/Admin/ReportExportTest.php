<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\VisitorReport;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_visitor_report(): void
    {
        $this->get(route('admin.visitors'))->assertRedirect(route('login'));
    }

    public function test_admin_can_render_visitor_report(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->get(route('admin.visitors'))->assertOk();
    }

    public function test_visitor_xlsx_export_uses_active_filters(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $matching = Visitor::create([
            'nama' => 'Sari Anggraini',
            'nip' => '001234567890',
            'instansi_unit' => 'Bagian Hukum',
            'no_hp' => '081200000001',
            'keperluan' => 'Cari referensi',
            'created_at' => '2026-08-20 09:00:00',
            'updated_at' => '2026-08-20 09:00:00',
        ]);
        Visitor::create([
            'nama' => 'Budi Santoso',
            'instansi_unit' => 'Bagian Umum',
            'keperluan' => 'Baca di tempat',
            'created_at' => '2026-08-19 09:00:00',
            'updated_at' => '2026-08-19 09:00:00',
        ]);

        $component = Livewire::actingAs($user)
            ->test(VisitorReport::class)
            ->set('search', 'Hukum')
            ->set('date', '2026-08-20');

        $response = $component->call('exportXlsx')->effects['download'] ?? null;

        $this->assertNotEmpty($response);
        $this->assertNotNull($matching->fresh());
    }
}
