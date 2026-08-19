<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = request()->string('email');
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($status != Password::PASSWORD_RESET) {
            $this->addError('email', __($status));

            return;
        }

        Session::flash('status', __($status));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div>
    <div class="mb-10">
        <p class="text-xs font-bold uppercase tracking-[0.22em] text-kejati-gold-dark">Pemulihan akses</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-kejati-ink sm:text-4xl">Buat kata sandi baru</h1>
        <p class="mt-4 max-w-md text-sm leading-6 text-slate-500">Gunakan kata sandi baru yang kuat untuk mengamankan akses ke panel petugas.</p>
    </div>

    <form wire:submit="resetPassword" class="space-y-6">
        <div>
            <x-input-label for="email" :value="__('Alamat email')" class="mb-2" />
            <x-text-input wire:model="email" id="email" class="relative z-10 block w-full rounded-xl border-stone-300 bg-white px-4 py-3.5 text-base text-kejati-ink placeholder:text-slate-400 focus:border-kejati focus:ring-kejati-gold" type="email" name="email" required autofocus autocomplete="username" aria-describedby="email-error" />
            <x-input-error :messages="$errors->get('email')" id="email-error" class="mt-2" role="alert" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Kata sandi baru')" class="mb-2" />
            <x-text-input wire:model="password" id="password" class="relative z-10 block w-full rounded-xl border-stone-300 bg-white px-4 py-3.5 text-base text-kejati-ink placeholder:text-slate-400 focus:border-kejati focus:ring-kejati-gold" type="password" name="password" required autocomplete="new-password" aria-describedby="password-error" />
            <x-input-error :messages="$errors->get('password')" id="password-error" class="mt-2" role="alert" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Konfirmasi kata sandi')" class="mb-2" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="relative z-10 block w-full rounded-xl border-stone-300 bg-white px-4 py-3.5 text-base text-kejati-ink placeholder:text-slate-400 focus:border-kejati focus:ring-kejati-gold" type="password" name="password_confirmation" required autocomplete="new-password" aria-describedby="password-confirmation-error" />
            <x-input-error :messages="$errors->get('password_confirmation')" id="password-confirmation-error" class="mt-2" role="alert" />
        </div>

        <x-primary-button wire:loading.attr="disabled" wire:target="resetPassword" class="w-full justify-center rounded-xl bg-kejati px-5 py-3.5 text-sm font-bold normal-case tracking-normal shadow-lg shadow-kejati/15 transition hover:bg-kejati-dark focus:ring-kejati-gold disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none">
            <span wire:loading.remove wire:target="resetPassword">Simpan kata sandi <span class="ml-1 text-base" aria-hidden="true">→</span></span>
            <span wire:loading wire:target="resetPassword" aria-live="polite">Menyimpan…</span>
        </x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="mt-8 inline-flex items-center gap-2 rounded-md text-sm font-semibold text-kejati underline decoration-kejati-gold underline-offset-4 transition hover:text-kejati-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-kejati-gold focus-visible:ring-offset-2 motion-reduce:transition-none" wire:navigate>
        <span aria-hidden="true">←</span> Kembali ke halaman masuk
    </a>
</div>
