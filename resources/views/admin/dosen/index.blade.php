@extends('layouts.app')

@section('title', 'Dosen')
@section('heading', 'Kelola Dosen')

@section('content')
    <div class="mb-3 flex items-center gap-2 lg:mb-5 lg:justify-between">
        <form method="GET" action="{{ route('admin.dosen.index') }}" class="flex flex-1 gap-2 lg:max-w-md">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama atau email..."
                class="w-full rounded-lg border-slate-200 bg-white px-2.5 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
            >
            <button type="submit" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200/70">
                Cari
            </button>
        </form>
        <a
            href="{{ route('admin.dosen.create') }}"
            class="hidden shrink-0 items-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 lg:inline-flex"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Dosen
        </a>
    </div>

    <div class="space-y-2 md:grid md:grid-cols-2 md:gap-3 md:space-y-0 xl:grid-cols-3">
        @forelse ($dosen as $item)
            <article class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="truncate text-sm font-bold text-slate-900">{{ $item->name }}</h3>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $item->email }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $item->activities_count }} kegiatan</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        @if ($item->is_admin)
                            <span class="rounded-md bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700">
                                Admin
                            </span>
                        @endif
                        <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <a
                        href="{{ route('admin.dosen.edit', $item) }}"
                        class="rounded-md bg-amber-50 px-2.5 py-1.5 text-[11px] font-semibold text-amber-700"
                    >
                        Edit
                    </a>
                    <form method="POST" action="{{ route('admin.dosen.toggle', $item) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-md bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700">
                            {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                    <form
                        id="delete-dosen-{{ $item->id }}"
                        method="POST"
                        action="{{ route('admin.dosen.destroy', $item) }}"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="button"
                            class="rounded-md bg-rose-50 px-2.5 py-1.5 text-[11px] font-semibold text-rose-700"
                            @click="$dispatch('confirm-delete', {
                                title: 'Hapus Dosen',
                                message: 'Hapus akun {{ $item->name }} beserta data kegiatannya?',
                                formId: 'delete-dosen-{{ $item->id }}'
                            })"
                        >
                            Hapus
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <x-empty-state title="Belum ada dosen" message="Tambahkan akun dosen untuk mulai menggunakan SiKADO." />
        @endforelse
    </div>

    <div class="mt-3">
        {{ $dosen->links() }}
    </div>
@endsection

@section('fab')
    <a
        href="{{ route('admin.dosen.create') }}"
        class="fab fixed bottom-20 right-[max(0.75rem,calc((100vw-48rem)/2+0.75rem))] z-20 flex h-12 w-12 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg lg:hidden"
        aria-label="Tambah dosen"
    >
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
    </a>
@endsection
