@auth
    @php
        $user = auth()->user();
        $isDualRole = $user->isDosen() && $user->isAdmin();
    @endphp

    <aside class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-40 lg:flex lg:w-64 lg:flex-col lg:border-r lg:border-slate-200/80 lg:bg-white/95 lg:backdrop-blur">
        {{-- Brand --}}
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-sm font-bold text-white shadow-sm shadow-brand-600/25">
                S
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold tracking-tight text-slate-900">SiKADO</p>
                <p class="truncate text-[11px] font-medium text-slate-500">Pelaporan BKD &amp; E-Kin</p>
            </div>
        </div>

        {{-- Primary CTA for Dosen --}}
        @if ($user->isDosen())
            <div class="px-4 pt-4">
                <a
                    href="{{ route('activities.create') }}"
                    class="tap flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-600/25 hover:bg-brand-700"
                >
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                    </svg>
                    Tambah Kegiatan
                </a>
            </div>
        @endif

        {{-- Navigation --}}
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @if ($user->isDosen())
                <div>
                    @if ($isDualRole)
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Menu Dosen</p>
                    @endif
                    <div class="space-y-1">
                        <a
                            href="{{ route('dashboard') }}"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-8 9 8M5 10v10h14V10" />
                            </svg>
                            Dashboard
                        </a>
                        <a
                            href="{{ route('history') }}"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('history') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Riwayat
                        </a>
                        <a
                            href="{{ route('settings.index') }}"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('settings.*') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                            Pengaturan
                        </a>
                    </div>
                </div>
            @endif

            @if ($user->isAdmin())
                <div>
                    @if ($isDualRole)
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Menu Admin</p>
                    @endif
                    <div class="space-y-1">
                        <a
                            href="{{ route('admin.incomplete.index') }}"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('admin.incomplete.*') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            Pantauan Kegiatan
                        </a>
                        <a
                            href="{{ route('admin.dosen.index') }}"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('admin.dosen.*') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Kelola Dosen
                        </a>
                        <a
                            href="{{ route('admin.settings.index') }}"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('admin.settings.*') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317a1.724 1.724 0 013.35 0l.286.956a1.724 1.724 0 001.58 1.158l1.01-.05a1.724 1.724 0 011.68 2.163l-.38.94a1.724 1.724 0 00.63 1.9l.79.64a1.724 1.724 0 01-.63 3.02l-.95.3a1.724 1.724 0 00-1.158 1.58l.05 1.01a1.724 1.724 0 01-2.163 1.68l-.94-.38a1.724 1.724 0 00-1.9.63l-.64.79a1.724 1.724 0 01-3.02-.63l-.3-.95a1.724 1.724 0 00-1.58-1.158l-1.01.05a1.724 1.724 0 01-1.68-2.163l.38-.94a1.724 1.724 0 00-.63-1.9l-.79-.64a1.724 1.724 0 01.63-3.02l.95-.3a1.724 1.724 0 001.158-1.58l-.05-1.01a1.724 1.724 0 012.163-1.68l.94.38c.63.25 1.34.1 1.9-.38l.64-.79z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Pengaturan API
                        </a>
                    </div>
                </div>
            @endif
        </nav>

        {{-- User Footer --}}
        <div class="border-t border-slate-100 p-3">
            <div class="mb-2 rounded-xl bg-slate-50 px-3 py-2">
                <p class="truncate text-xs font-bold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-[11px] text-slate-500">{{ $user->email }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>
@endauth
