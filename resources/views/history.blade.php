@extends('layouts.app')

@section('title', 'Riwayat')
@section('heading', 'Riwayat')

@section('content')
    <x-filter-bar
        :action="route('history')"
        :categories="$categories"
        :statuses="$statuses"
        :filters="$filters"
    />

    <x-activity-period-summary
        :summary="$summary"
        :period-label="$periodLabel"
    />

    <section class="space-y-2">
        <div class="flex items-center justify-between gap-2 px-0.5">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900">
                    @if ($periodLabel)
                        Kegiatan · {{ $periodLabel }}
                    @else
                        Semua Kegiatan
                    @endif
                </h2>
                <p class="text-[11px] font-medium text-slate-500">{{ $activities->total() }} kegiatan</p>
            </div>
            <form
                method="POST"
                action="{{ route('activities.sync-all') }}"
                x-on:submit="submitWithLoading($event, 'Menyinkronkan semua kegiatan...')"
            >
                @csrf
                <button
                    type="submit"
                    class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 active:bg-emerald-100"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Sinkron semua
                </button>
            </form>
        </div>

        @forelse ($activities as $activity)
            <x-activity-card :activity="$activity" :show-drive-actions="true" />
        @empty
            <x-empty-state
                title="Belum ada kegiatan pada periode ini"
                message="Ubah filter bulan/tahun, atau tambahkan kegiatan baru untuk periode yang dipilih."
            >
                <a href="{{ route('activities.create') }}" class="tap mt-3 inline-flex rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white">
                    Tambah Kegiatan
                </a>
            </x-empty-state>
        @endforelse

        <div class="pt-1">
            {{ $activities->links() }}
        </div>
    </section>
@endsection

@section('fab')
    <x-fab-add-activity />
@endsection
