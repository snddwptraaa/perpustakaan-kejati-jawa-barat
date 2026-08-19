<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('admin.dashboard', absolute: false), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    <div class="mb-10">
        <p class="text-xs font-bold uppercase tracking-[0.22em] text-kejati-gold-dark">Satu langkah lagi</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-kejati-ink sm:text-4xl">Verifikasi alamat email</h1>
        <p class="mt-4 max-w-md text-sm leading-6 text-slate-500">Periksa kotak masuk email Anda dan klik tautan verifikasi sebelum menggunakan panel petugas.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-800" role="status" aria-live="polite">
            Tautan verifikasi baru sudah dikirim ke alamat email Anda.
        </div>
    @endif

    <div class="rounded-xl border border-stone-200 bg-white/70 px-4 py-4 text-sm leading-6 text-slate-600">
        Belum menerima email? Kirim ulang tautan verifikasi, lalu periksa folder spam jika diperlukan.
    </div>

    <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-primary-button wire:click="sendVerification" wire:loading.attr="disabled" wire:target="sendVerification" class="justify-center rounded-xl bg-kejati px-5 py-3 text-sm font-bold normal-case tracking-normal shadow-lg shadow-kejati/15 transition hover:bg-kejati-dark focus:ring-kejati-gold disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none">
            <span wire:loading.remove wire:target="sendVerification">Kirim ulang tautan</span>
            <span wire:loading wire:target="sendVerification" aria-live="polite">Mengirim…</span>
        </x-primary-button>

        <button wire:click="logout" wire:loading.attr="disabled" wire:target="logout" type="button" class="rounded-md text-sm font-semibold text-slate-500 underline decoration-stone-300 underline-offset-4 transition hover:text-kejati focus:outline-none focus-visible:ring-2 focus-visible:ring-kejati-gold focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none">
            Keluar
        </button>
    </div>
</div>
