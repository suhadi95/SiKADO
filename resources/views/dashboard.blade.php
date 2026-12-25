@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <section class="mb-3 grid grid-cols-4 gap-1.5 lg:mb-5 lg:gap-4">
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Total Kegiatan</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-slate-900 lg:mt-1.5 lg:text-2xl">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Butuh Bukti</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-amber-600 lg:mt-1.5 lg:text-2xl">{{ $summary['needs_evidence'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Lengkap</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-emerald-600 lg:mt-1.5 lg:text-2xl">{{ $summary['complete'] }}</p>
        </div>
        <div class="rounded-xl bg-white px-2 py-2 text-center shadow-sm ring-1 ring-slate-200/70 lg:rounded-2xl lg:px-5 lg:py-4 lg:text-left">
            <p class="text-[10px] font-semibold leading-tight text-slate-500 lg:text-xs">Kategori Aktif</p>
            <p class="mt-0.5 text-lg font-bold leading-none text-brand-700 lg:mt-1.5 lg:text-2xl">{{ $summary['by_category']->where('is_active', true)->count() }}</p>
        </div>
    </section>

    <div class="lg:grid lg:grid-cols-12 lg:items-start lg:gap-6">
        <div class="lg:order-2 lg:col-span-4 lg:space-y-4">
            <x-filter-bar
                :action="route('dashboard')"
                :categories="$categories"
                :statuses="$statuses"
                :filters="$filters"
                :compact="true"
            />

            @if ($summary['by_category']->isNotEmpty())
                <section class="mb-3 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70 lg:mb-0 lg:p-4">
                    <h2 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500 lg:mb-3">Per kategori</h2>
                    <div class="space-y-1.5 lg:space-y-2.5">
                        @foreach ($summary['by_category'] as $category)
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-1.5 lg:gap-2">
                                    <span class="h-2 w-2 shrink-0 rounded-full lg:h-2.5 lg:w-2.5" style="background-color: {{ $category->color }}"></span>
                                    <span class="truncate text-sm text-slate-700">{{ $category->name }}</span>
                                </div>
                                <span class="text-sm font-semibold tabular-nums text-slate-900">{{ $category->activities_count }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <div class="lg:order-1 lg:col-span-8">
            <section class="space-y-2 lg:space-y-3">
                <div class="flex items-center justify-between gap-2 px-0.5">
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-slate-900 lg:text-base">Butuh Bukti</h2>
                        <p class="text-[11px] font-medium text-slate-500 lg:text-xs">{{ $activities->total() }} kegiatan</p>
                    </div>
                    <form
                        method="POST"
                        action="{{ route('activities.sync-all') }}"
                        x-on:submit="submitWithLoading($event, 'Menyinkronkan semua kegiatan...')"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 active:bg-emerald-100 lg:px-3 lg:py-2 lg:text-xs lg:hover:bg-emerald-100"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Sinkron semua
                        </button>
                    </form>
                </div>

                @forelse ($activities as $activity)
                    <x-activity-card :activity="$activity" />
                @empty
                    <x-empty-state
                        title="Tidak ada kegiatan yang butuh bukti"
                        message="Semua kegiatan sudah lengkap, atau belum ada data yang cocok dengan filter."
                    />
                @endforelse

                <div class="pt-1">
                    {{ $activities->links() }}
                </div>
            </section>
        </div>
    </div>
@endsection

@section('fab')
    <x-fab-add-activity />
@endsection
