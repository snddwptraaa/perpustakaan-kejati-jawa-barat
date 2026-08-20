<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    use HasFactory;

    protected $fillable = ['nama', 'nip', 'instansi_unit', 'no_hp', 'keperluan'];

    public function scopeFiltered(Builder $query, ?string $search = null, ?string $date = null): Builder
    {
        $search = trim((string) $search);
        $date = trim((string) $date);

        return $query
            ->when($search !== '', fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                $query->where('nama', 'like', "%{$search}%")
                    ->orWhere('instansi_unit', 'like', "%{$search}%");
            }))
            ->when(
                preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date) === 1,
                fn (Builder $query): Builder => $query->whereDate('created_at', $date),
            );
    }
}
