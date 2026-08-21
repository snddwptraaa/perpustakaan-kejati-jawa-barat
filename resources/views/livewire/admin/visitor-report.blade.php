<div>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-kejati-gold-dark">Buku tamu</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">Data pengunjung</h1>
            <p class="mt-2 text-sm text-slate-500">Riwayat kunjungan yang tercatat melalui form publik.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <button wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv" class="inline-flex items-center justify-center gap-2 rounded-xl border border-kejati px-4 py-3 text-sm font-bold text-kejati transition hover:bg-green-50 disabled:cursor-wait disabled:opacity-60">
                <span aria-hidden="true">↓</span> Export CSV
            </button>
            <button wire:click="exportXlsx" wire:loading.attr="disabled" wire:target="exportXlsx" class="inline-flex items-center justify-center gap-2 rounded-xl bg-kejati px-4 py-3 text-sm font-bold text-white transition hover:bg-kejati-dark disabled:cursor-wait disabled:opacity-60">
                <span aria-hidden="true">↓</span>
                <span wire:loading.remove wire:target="exportXlsx">Export XLSX</span>
                <span wire:loading wire:target="exportXlsx">Menyiapkan…</span>
            </button>
        </div>
    </div>

    <p class="mt-3 text-xs text-slate-500">Export mengikuti filter pencarian dan tanggal yang sedang aktif.</p>

    @if (session('success'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="mt-8 rounded-2xl border border-amber-200 bg-amber-50 p-4">
            <form wire:submit="save" class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="visitor-nama" class="sr-only">Nama</label>
                    <input wire:model="nama" id="visitor-nama" placeholder="Nama *" class="w-full rounded-xl border-stone-300">
                    <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                </div>
                <div>
                    <label for="visitor-nip" class="sr-only">NIP</label>
                    <input wire:model="nip" id="visitor-nip" placeholder="NIP" class="w-full rounded-xl border-stone-300">
                </div>
                <div>
                    <label for="visitor-instansi" class="sr-only">Instansi atau unit</label>
                    <input wire:model="instansi_unit" id="visitor-instansi" placeholder="Instansi / unit *" class="w-full rounded-xl border-stone-300">
                    <x-input-error :messages="$errors->get('instansi_unit')" class="mt-2" />
                </div>
                <div>
                    <label for="visitor-hp" class="sr-only">Nomor telepon</label>
                    <input wire:model="no_hp" id="visitor-hp" placeholder="No. HP" class="w-full rounded-xl border-stone-300">
                </div>
                <div>
                    <label for="visitor-keperluan" class="sr-only">Keperluan</label>
                    <input wire:model="keperluan" id="visitor-keperluan" placeholder="Keperluan *" class="w-full rounded-xl border-stone-300">
                    <x-input-error :messages="$errors->get('keperluan')" class="mt-2" />
                </div>
                <button class="rounded-xl bg-kejati px-4 py-2 text-sm font-bold text-white">Simpan koreksi</button>
            </form>
        </div>
    @endif

    <div class="mt-8 rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-stone-100 p-4 sm:flex-row">
            <div class="relative max-w-md flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400">⌕</span>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nama atau instansi…" class="w-full rounded-xl border-stone-200 bg-stone-50 py-3 pl-11 text-sm focus:border-kejati focus:ring-kejati">
            </div>
            <input wire:model.live="date" type="date" aria-label="Tanggal" class="rounded-xl border-stone-200 bg-stone-50 py-3 text-sm focus:border-kejati focus:ring-kejati">
            <input wire:model.live="dateFrom" type="date" aria-label="Tanggal mulai" class="rounded-xl border-stone-200 bg-stone-50 py-3 text-sm focus:border-kejati focus:ring-kejati">
            <input wire:model.live="dateTo" type="date" aria-label="Tanggal akhir" class="rounded-xl border-stone-200 bg-stone-50 py-3 text-sm focus:border-kejati focus:ring-kejati">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Pengunjung</th>
                        <th class="px-6 py-4 font-semibold">Instansi / unit</th>
                        <th class="px-6 py-4 font-semibold">Keperluan</th>
                        <th class="px-6 py-4 font-semibold">Waktu kunjungan</th>
                        <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($visitors as $visitor)
                        <tr class="hover:bg-stone-50">
                            <td class="px-6 py-4">
                                <p class="font-semibold">{{ $visitor->nama }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $visitor->nip ? 'NIP: '.$visitor->nip : 'NIP tidak diisi' }}{{ $visitor->no_hp ? ' · '.$visitor->no_hp : '' }}
                                </p>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $visitor->instansi_unit }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $visitor->keperluan }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $visitor->created_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-4 text-right">
                                <button wire:click="edit({{ $visitor->id }})" class="font-semibold text-kejati hover:underline">Koreksi</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-slate-500">Belum ada data kunjungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-stone-100 px-6 py-4">{{ $visitors->links() }}</div>
    </div>
</div>
