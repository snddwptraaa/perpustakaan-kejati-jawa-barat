<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('admin.dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-10">
        <p class="text-xs font-bold uppercase tracking-[0.22em] text-kejati-gold-dark">Akses internal</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-kejati-ink sm:text-4xl">Masuk ke ruang kerja admin</h1>
        <p class="mt-4 max-w-md text-sm leading-6 text-slate-500">Kelola koleksi, kunjungan, dan sirkulasi Perpustakaan Kejaksaan Tinggi Jawa Barat.</p>
    </div>

    <x-auth-session-status class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" :status="session('status')" role="status" aria-live="polite" />

    <form wire:submit="login" class="space-y-6">
        <div>
            <x-input-label for="email" :value="__('Alamat email')" class="mb-2" />
            <x-text-input wire:model="form.email" id="email" class="relative z-10 block w-full rounded-xl border-stone-300 bg-white px-4 py-3.5 text-base text-kejati-ink placeholder:text-slate-400 focus:border-kejati focus:ring-kejati-gold" type="email" name="email" required autofocus autocomplete="username" aria-describedby="email-error" />
            <x-input-error :messages="$errors->get('form.email')" id="email-error" class="mt-2" role="alert" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-4">
                <x-input-label for="password" :value="__('Kata sandi')" />
                @if (Route::has('password.request'))
                    <a class="rounded-md text-xs font-semibold text-kejati underline decoration-kejati-gold underline-offset-4 transition hover:text-kejati-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-kejati-gold focus-visible:ring-offset-2 motion-reduce:transition-none" href="{{ route('password.request') }}" wire:navigate>
                        Lupa kata sandi?
                    </a>
                @endif
            </div>
            <x-text-input wire:model="form.password" id="password" class="relative z-10 mt-2 block w-full rounded-xl border-stone-300 bg-white px-4 py-3.5 text-base text-kejati-ink placeholder:text-slate-400 focus:border-kejati focus:ring-kejati-gold" type="password" name="password" required autocomplete="current-password" aria-describedby="password-error" />
            <x-input-error :messages="$errors->get('form.password')" id="password-error" class="mt-2" role="alert" />
        </div>

        <label for="remember" class="inline-flex cursor-pointer items-center gap-3">
            <input wire:model="form.remember" id="remember" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-kejati shadow-sm focus:ring-2 focus:ring-kejati-gold focus:ring-offset-2" name="remember">
            <span class="text-sm text-slate-600">Ingat perangkat ini</span>
        </label>

        <x-primary-button wire:loading.attr="disabled" wire:target="login" class="w-full justify-center rounded-xl bg-kejati px-5 py-3.5 text-sm font-bold normal-case tracking-normal shadow-lg shadow-kejati/15 transition hover:bg-kejati-dark focus:ring-kejati-gold disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none">
            <span wire:loading.remove wire:target="login">Masuk ke panel admin <span class="ml-1 text-base" aria-hidden="true">→</span></span>
            <span wire:loading wire:target="login" aria-live="polite">Memeriksa akun…</span>
        </x-primary-button>
    </form>

    <div class="mt-8 flex items-start gap-3 rounded-xl border border-stone-200 bg-white/70 px-4 py-3 text-xs leading-5 text-slate-500">
        <span class="mt-0.5 text-kejati" aria-hidden="true">●</span>
        <p>Akses ini khusus petugas yang berwenang. Jika mengalami kendala, hubungi administrator perpustakaan.</p>
    </div>
</div>
