<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('nip', 30)->nullable()->index();
            $table->string('instansi_unit')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();

            $table->index(['nama', 'instansi_unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
