<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div>
    <div class="mb-10">
        <p class="text-xs font-bold uppercase tracking-[0.22em] text-kejati-gold-dark">Pemulihan akses</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-kejati-ink sm:text-4xl">Atur ulang kata sandi</h1>
        <p class="mt-4 max-w-md text-sm leading-6 text-slate-500">Masukkan alamat email akun petugas. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>
    </div>

    <x-auth-session-status class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" :status="session('status')" role="status" aria-live="polite" />

    <form wire:submit="sendPasswordResetLink" class="space-y-6">
        <div>
            <x-input-label for="email" :value="__('Alamat email')" class="mb-2" />
            <x-text-input wire:model="email" id="email" class="relative z-10 block w-full rounded-xl border-stone-300 bg-white px-4 py-3.5 text-base text-kejati-ink placeholder:text-slate-400 focus:border-kejati focus:ring-kejati-gold" type="email" name="email" required autofocus autocomplete="username" aria-describedby="email-error" />
            <x-input-error :messages="$errors->get('email')" id="email-error" class="mt-2" role="alert" />
        </div>

        <x-primary-button wire:loading.attr="disabled" wire:target="sendPasswordResetLink" class="w-full justify-center rounded-xl bg-kejati px-5 py-3.5 text-sm font-bold normal-case tracking-normal shadow-lg shadow-kejati/15 transition hover:bg-kejati-dark focus:ring-kejati-gold disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none">
            <span wire:loading.remove wire:target="sendPasswordResetLink">Kirim tautan reset <span class="ml-1 text-base" aria-hidden="true">→</span></span>
            <span wire:loading wire:target="sendPasswordResetLink" aria-live="polite">Mengirim tautan…</span>
        </x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="mt-8 inline-flex items-center gap-2 rounded-md text-sm font-semibold text-kejati underline decoration-kejati-gold underline-offset-4 transition hover:text-kejati-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-kejati-gold focus-visible:ring-offset-2 motion-reduce:transition-none" wire:navigate>
        <span aria-hidden="true">←</span> Kembali ke halaman masuk
    </a>
</div>
