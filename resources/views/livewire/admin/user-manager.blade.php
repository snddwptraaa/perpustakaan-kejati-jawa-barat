<div>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-kejati-gold-dark">Akses sistem</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">Pengguna admin</h1>
            <p class="mt-2 text-sm text-slate-500">Kelola akun petugas yang dapat mengakses panel.</p>
        </div>
        <button wire:click="create" class="inline-flex items-center justify-center gap-2 rounded-xl bg-kejati px-4 py-3 text-sm font-bold text-white hover:bg-kejati-dark">
            <span class="text-lg">+</span> Tambah pengguna
        </button>
    </div>

    @if (session('success'))
        <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($showForm)
        <div class="mt-8 max-w-xl rounded-2xl border border-kejati-gold/50 bg-amber-50 p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">{{ $editingId ? 'Edit pengguna' : 'Tambah pengguna' }}</h2>
                <button wire:click="resetForm" class="text-sm text-slate-500 hover:underline">Batal</button>
            </div>

            <form wire:submit="save" class="mt-5 space-y-4">
                <div>
                    <label for="user-name" class="mb-2 block text-sm font-semibold">Nama</label>
                    <input wire:model="name" id="user-name" type="text" class="w-full rounded-xl border-stone-300 focus:border-kejati focus:ring-kejati">
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <label for="user-email" class="mb-2 block text-sm font-semibold">Email</label>
                    <input wire:model="email" id="user-email" type="email" class="w-full rounded-xl border-stone-300 focus:border-kejati focus:ring-kejati">
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <label for="user-password" class="mb-2 block text-sm font-semibold">Kata sandi</label>
                    <input wire:model="password" id="user-password" type="password" class="w-full rounded-xl border-stone-300 focus:border-kejati focus:ring-kejati">
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div>
                    <label for="user-role" class="mb-2 block text-sm font-semibold">Peran</label>
                    <select wire:model="role" id="user-role" class="w-full rounded-xl border-stone-300 focus:border-kejati focus:ring-kejati">
                        <option value="admin">Admin / Petugas</option>
                        <option value="superadmin">Superadmin</option>
                    </select>
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input wire:model="aktif" type="checkbox" class="rounded border-stone-300 text-kejati">
                    Akun aktif
                </label>

                <button class="rounded-xl bg-kejati px-5 py-3 text-sm font-bold text-white hover:bg-kejati-dark">Simpan pengguna</button>
            </form>
        </div>
    @endif

    <div class="mt-8 rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Pengguna</th>
                        <th class="px-6 py-4 font-semibold">Peran</th>
                        <th class="px-6 py-4 font-semibold">Bergabung</th>
                        <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($users as $user)
                        <tr class="hover:bg-stone-50">
                            <td class="px-6 py-4">
                                <p class="font-semibold">{{ $user->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-yellow-900">{{ ucfirst($user->role) }}</span>
                            </td>
                            <td class="px-6 py-4 text-slate-500">{{ $user->created_at->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                @if ($user->id !== auth()->id())
                                    <button wire:click="edit({{ $user->id }})" class="mr-3 font-semibold text-kejati hover:underline">Edit</button>
                                    <button wire:click="delete({{ $user->id }})" wire:confirm="Nonaktifkan akun ini?" class="font-semibold text-red-600 hover:underline">Nonaktifkan</button>
                                @else
                                    <span class="text-xs text-slate-400">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center text-slate-500">Belum ada pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-stone-100 px-6 py-4">{{ $users->links() }}</div>
    </div>
</div>
