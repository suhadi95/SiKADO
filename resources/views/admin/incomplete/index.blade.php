@extends('layouts.app')

@section('title', 'Pantauan')
@section('heading', 'Kegiatan Belum Lengkap')

@section('content')
    <section class="mb-3 grid grid-cols-4 gap-1.5">
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70">
            <p class="text-[10px] font-semibold leading-tight text-slate-500">Total</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-slate-900">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70">
            <p class="text-[10px] font-semibold leading-tight text-slate-500">Bukti</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-amber-600">{{ $summary['needs_evidence'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70">
            <p class="text-[10px] font-semibold leading-tight text-slate-500">Dasar</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-orange-600">{{ $summary['missing_basic'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70">
            <p class="text-[10px] font-semibold leading-tight text-slate-500">Drive</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-rose-600">{{ $summary['drive_issue'] }}</p>
        </div>
    </section>

    <form method="GET" action="{{ route('admin.incomplete.index') }}" class="mb-3 space-y-2 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70">
        <div class="grid grid-cols-2 gap-2">
            <input
                type="text"
                name="name"
                value="{{ $filters['name'] }}"
                placeholder="Cari kegiatan..."
                class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
            <select name="user_id" class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua dosen</option>
                @foreach ($dosenList as $dosen)
                    <option value="{{ $dosen->id }}" @selected((string) $filters['user_id'] === (string) $dosen->id)>
                        {{ $dosen->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-3 gap-2">
            <select name="status" class="rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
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
        <button type="submit" class="w-full rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white">
            Terapkan Filter
        </button>
    </form>

    <section class="space-y-2">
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
