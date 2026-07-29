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
        <div class="flex items-center justify-between px-0.5">
            <h2 class="text-sm font-bold text-slate-900">
                @if ($periodLabel)
                    Kegiatan · {{ $periodLabel }}
                @else
                    Semua Kegiatan
                @endif
            </h2>
            <span class="text-[11px] font-medium text-slate-500">{{ $activities->total() }} kegiatan</span>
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
