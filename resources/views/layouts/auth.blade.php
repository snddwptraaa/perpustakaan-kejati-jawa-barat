<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? 'Masuk — Panel Admin | Perpustakaan Kejati Jawa Barat' }}</title>
        <meta name="description" content="Panel login petugas Perpustakaan Kejaksaan Tinggi Jawa Barat.">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-full bg-kejati-canvas font-sans text-kejati-ink antialiased">
        <main class="relative z-0 min-h-screen lg:grid lg:grid-cols-[minmax(22rem,0.9fr)_minmax(32rem,1.1fr)]">
            <section class="relative hidden overflow-hidden bg-kejati-dark text-white lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16" aria-label="Identitas perpustakaan">
                <div class="relative">
                    <a href="{{ route('home') }}" class="group inline-flex items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-kejati-gold focus-visible:ring-offset-2 focus-visible:ring-offset-kejati-dark" wire:navigate>
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl border border-kejati-gold/40 bg-white/10 text-kejati-gold transition group-hover:bg-white/15 motion-reduce:transition-none" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20M8 7h8M8 10h8"/></svg>
                        </span>
                        <span class="text-left">
                            <span class="block text-[10px] font-bold uppercase tracking-[0.24em] text-kejati-gold">Kejaksaan Tinggi</span>
                            <span class="mt-1 block font-semibold tracking-tight">Perpustakaan Jawa Barat</span>
                        </span>
                    </a>

                    <div class="mt-24 max-w-md xl:mt-32">
                        <p class="text-xs font-bold uppercase tracking-[0.25em] text-kejati-gold">Ruang kerja petugas</p>
                        <h1 class="mt-5 font-display text-5xl leading-[1.05] tracking-tight xl:text-6xl">Koleksi yang tertib, layanan yang berarti.</h1>
                        <p class="mt-7 max-w-sm text-sm leading-7 text-white/65">Kelola koleksi, kunjungan, dan sirkulasi buku dalam satu ruang kerja yang terjaga.</p>
                    </div>
                </div>

                <div class="relative mt-12 max-w-sm rounded-2xl border border-kejati-gold/30 bg-white/[0.06] p-4 shadow-2xl shadow-black/20">
                    <div class="rounded-xl border border-white/10 bg-kejati-dark/70 p-5">
                        <div class="flex items-center justify-between border-b border-kejati-gold/30 pb-4">
                            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-kejati-gold">Catatan koleksi</span>
                            <span class="text-xs text-white/35">JABAR / 01</span>
                        </div>
                        <div class="space-y-3 pt-5 text-xs text-white/55">
                            <div class="flex items-center justify-between"><span>Koleksi terdata</span><span class="h-px w-20 bg-white/15"></span></div>
                            <div class="flex items-center justify-between"><span>Layanan tercatat</span><span class="h-px w-20 bg-white/15"></span></div>
                            <div class="flex items-center justify-between"><span>Akses petugas</span><span class="text-kejati-gold">● aktif</span></div>
                        </div>
                    </div>
                </div>

                <p class="relative mt-10 text-xs text-white/40">© {{ now()->year }} Perpustakaan Kejaksaan Tinggi Jawa Barat</p>
            </section>

            <section class="relative z-[100] isolate flex min-h-screen flex-col bg-kejati-canvas px-5 py-6 sm:px-8 lg:px-12 lg:py-10 xl:px-20 pointer-events-auto" aria-label="Form masuk petugas">
                <div class="flex items-center justify-between lg:justify-end">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-kejati transition hover:text-kejati-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-kejati-gold focus-visible:ring-offset-2 motion-reduce:transition-none lg:hidden" wire:navigate>
                        <span aria-hidden="true">←</span> Situs publik
                    </a>
                    <a href="{{ route('home') }}" class="hidden items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-500 transition hover:bg-white hover:text-kejati focus:outline-none focus-visible:ring-2 focus-visible:ring-kejati-gold focus-visible:ring-offset-2 motion-reduce:transition-none lg:inline-flex" wire:navigate>
                        <span aria-hidden="true">←</span> Kembali ke situs publik
                    </a>
                </div>

                <div class="relative z-10 mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-12 pointer-events-auto lg:max-w-lg lg:py-16">
                    <div class="mb-8 lg:hidden">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-3" wire:navigate>
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-kejati text-kejati-gold" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20M8 7h8M8 10h8"/></svg>
                            </span>
                            <span class="text-left"><span class="block text-[9px] font-bold uppercase tracking-[0.18em] text-kejati-gold-dark">Kejaksaan Tinggi</span><span class="block text-sm font-bold text-kejati">Perpustakaan Jabar</span></span>
                        </a>
                    </div>
                    <div class="relative z-20 rounded-3xl border border-stone-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>

                <p class="text-center text-xs text-slate-400 lg:text-right">Akses ini khusus petugas yang berwenang.</p>
            </section>
        </main>
        @livewireScripts
    </body>
</html>
