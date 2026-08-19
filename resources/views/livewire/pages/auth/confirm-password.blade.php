<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('admin.dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-10">
        <p class="text-xs font-bold uppercase tracking-[0.22em] text-kejati-gold-dark">Verifikasi keamanan</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-kejati-ink sm:text-4xl">Konfirmasi kata sandi</h1>
        <p class="mt-4 max-w-md text-sm leading-6 text-slate-500">Ini adalah area yang dilindungi. Konfirmasikan kata sandi Anda sebelum melanjutkan.</p>
    </div>

    <form wire:submit="confirmPassword" class="space-y-6">
        <div>
            <x-input-label for="password" :value="__('Kata sandi')" class="mb-2" />
            <x-text-input wire:model="password" id="password" class="relative z-10 block w-full rounded-xl border-stone-300 bg-white px-4 py-3.5 text-base text-kejati-ink placeholder:text-slate-400 focus:border-kejati focus:ring-kejati-gold" type="password" name="password" required autofocus autocomplete="current-password" aria-describedby="password-error" />
            <x-input-error :messages="$errors->get('password')" id="password-error" class="mt-2" role="alert" />
        </div>

        <x-primary-button wire:loading.attr="disabled" wire:target="confirmPassword" class="w-full justify-center rounded-xl bg-kejati px-5 py-3.5 text-sm font-bold normal-case tracking-normal shadow-lg shadow-kejati/15 transition hover:bg-kejati-dark focus:ring-kejati-gold disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none">
            <span wire:loading.remove wire:target="confirmPassword">Konfirmasi akses <span class="ml-1 text-base" aria-hidden="true">→</span></span>
            <span wire:loading wire:target="confirmPassword" aria-live="polite">Memverifikasi…</span>
        </x-primary-button>
    </form>
</div>
