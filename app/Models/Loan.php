<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id', 'petugas_id', 'member_id', 'nama_peminjam', 'nip_peminjam', 'instansi_unit',
        'tanggal_pinjam', 'tanggal_jatuh_tempo', 'tanggal_kembali', 'jumlah_perpanjangan', 'tanggal_perpanjangan',
        'status', 'denda', 'denda_dibayar', 'denda_dibayar_pada', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_kembali' => 'date',
            'tanggal_perpanjangan' => 'date',
            'denda_dibayar_pada' => 'date',
            'jumlah_perpanjangan' => 'integer',
            'denda' => 'decimal:2',
            'denda_dibayar' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Loan $loan): void {
            if ($loan->tanggal_jatuh_tempo?->lt($loan->tanggal_pinjam)) {
                throw new \InvalidArgumentException('Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.');
            }
        });
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('tanggal_kembali');
    }

    public function scopeFiltered(Builder $query, ?string $search = null, ?string $status = null): Builder
    {
        $search = trim((string) $search);
        $status = trim((string) $status);

        return $query
            ->when($search !== '', fn (Builder $query): Builder => $query->where('nama_peminjam', 'like', "%{$search}%"))
            ->when($status !== '', function (Builder $query) use ($status): void {
                if ($status === 'terlambat') {
                    $query->whereNull('tanggal_kembali')
                        ->whereDate('tanggal_jatuh_tempo', '<', today());

                    return;
                }

                $query->where('status', $status);
            });
    }

    public function getCurrentStatusAttribute(): string
    {
        if ($this->tanggal_kembali) {
            return 'dikembalikan';
        }

        if ($this->tanggal_jatuh_tempo?->isBefore(Carbon::today())) {
            return 'terlambat';
        }

        return 'dipinjam';
    }
}
