<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->foreignId('member_id')->nullable()->after('petugas_id')->constrained('members')->nullOnDelete();
            $table->unsignedTinyInteger('jumlah_perpanjangan')->default(0)->after('tanggal_jatuh_tempo');
            $table->date('tanggal_perpanjangan')->nullable()->after('jumlah_perpanjangan');
            $table->decimal('denda', 12, 2)->unsigned()->default(0)->after('status');
            $table->decimal('denda_dibayar', 12, 2)->unsigned()->default(0)->after('denda');
            $table->date('denda_dibayar_pada')->nullable()->after('denda_dibayar');
            $table->index(['member_id', 'tanggal_pinjam']);
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
            $table->dropIndex(['member_id', 'tanggal_pinjam']);
            $table->dropColumn(['member_id', 'jumlah_perpanjangan', 'tanggal_perpanjangan', 'denda', 'denda_dibayar', 'denda_dibayar_pada']);
        });
    }
};
