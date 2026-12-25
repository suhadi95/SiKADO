@extends('layouts.app')

@section('title', 'Pantauan')
@section('heading', 'Kegiatan Belum Lengkap')

@section('content')
    <section class="mb-3 grid grid-cols-4 gap-1.5 lg:mb-5 lg:gap-4">
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Total</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-slate-900 lg:mt-1.5 lg:text-2xl">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Butuh Bukti</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-amber-600 lg:mt-1.5 lg:text-2xl">{{ $summary['needs_evidence'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Tanpa Dasar</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-orange-600 lg:mt-1.5 lg:text-2xl">{{ $summary['missing_basic'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Masalah Drive</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-rose-600 lg:mt-1.5 lg:text-2xl">{{ $summary['drive_issue'] }}</p>
        </div>
    </section>

    <form method="GET" action="{{ route('admin.incomplete.index') }}" class="mb-3 space-y-2 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70 lg:mb-5 lg:p-4">
        <div class="grid grid-cols-2 gap-2 lg:grid-cols-6 lg:gap-3">
            <input
                type="text"
                name="name"
                value="{{ $filters['name'] }}"
                placeholder="Cari kegiatan..."
                class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500 lg:col-span-2"
            >
            <select name="user_id" class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua dosen</option>
                @foreach ($dosenList as $dosen)
                    <option value="{{ $dosen->id }}" @selected((string) $filters['user_id'] === (string) $dosen->id)>
                        {{ $dosen->name }}
                    </option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
            <select name="quarter" class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Triwulan</option>
                @for ($q = 1; $q <= 4; $q++)
                    <option value="{{ $q }}" @selected((string) ($filters['quarter'] ?? '') === (string) $q)>TW {{ $q }}</option>
                @endfor
            </select>
            <div class="grid grid-cols-2 gap-2">
                <select name="month" class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Bulan</option>
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected((string) $filters['month'] === (string) $m)>{{ $m }}</option>
                    @endfor
                </select>
                <select name="year" class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Tahun</option>
                    @for ($y = now()->year; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" @selected((string) $filters['year'] === (string) $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.incomplete.index') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Reset
            </a>
            <button type="submit" class="flex-1 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 lg:flex-none">
                Terapkan Filter
            </button>
        </div>
    </form>

    <section class="space-y-2 lg:grid lg:grid-cols-2 lg:gap-3 lg:space-y-0">
        @forelse ($activities as $activity)
            <article class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-medium text-slate-500">
                            {{ $activity->activity_date->translatedFormat('d M Y') }}
                            · {{ $activity->user?->name ?? '—' }}
                        </p>
                        <h3 class="mt-0.5 truncate text-sm font-bold text-slate-900">{{ $activity->name }}</h3>
                        @if ($activity->category)
                            <x-category-badge :category="$activity->category" />
                        @endif
                    </div>
                    <span class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $activity->status->colorClasses() }}">
                        {{ $activity->status_label }}
                    </span>
                </div>
            </article>
        @empty
            <x-empty-state title="Tidak ada kegiatan belum lengkap" message="Semua kegiatan dosen sudah lengkap." />
        @endforelse
    </section>

    <div class="mt-3">
        {{ $activities->links() }}
    </div>
@endsection
