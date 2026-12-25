@props([
    'summary',
    'periodLabel' => null,
])

@php
    $activeCategories = $summary['by_category']->filter(fn ($c) => $c->activities_count > 0);
@endphp

<section class="mb-3 rounded-xl bg-white px-3 py-2.5 shadow-sm ring-1 ring-slate-200/70 lg:mb-0 lg:rounded-2xl lg:p-4">
    <p class="text-[11px] font-medium text-slate-500 lg:text-xs">
        @if ($periodLabel)
            Rekap · {{ $periodLabel }}
        @else
            Rekap semua periode
        @endif
    </p>

    <p class="mt-1 text-[13px] leading-snug text-slate-800 lg:hidden">
        <span class="font-semibold tabular-nums">{{ $summary['total'] }}</span> kegiatan
        <span class="text-slate-300">·</span>
        <span class="font-semibold tabular-nums text-amber-600">{{ $summary['needs_evidence'] }}</span> butuh bukti
        <span class="text-slate-300">·</span>
        <span class="font-semibold tabular-nums text-emerald-600">{{ $summary['complete'] }}</span> lengkap
        <span class="text-slate-300">·</span>
        <span class="font-semibold tabular-nums text-brand-700">{{ $summary['category_with_activity'] }}</span> kategori
    </p>

    {{-- Desktop summary grid --}}
    <div class="mt-3 hidden grid-cols-2 gap-2.5 lg:grid">
        <div class="rounded-xl bg-slate-50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-slate-500">Total Kegiatan</p>
            <p class="mt-0.5 text-xl font-bold tabular-nums text-slate-900">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl bg-amber-50/70 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-amber-700">Butuh Bukti</p>
            <p class="mt-0.5 text-xl font-bold tabular-nums text-amber-600">{{ $summary['needs_evidence'] }}</p>
        </div>
        <div class="rounded-xl bg-emerald-50/70 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-emerald-700">Lengkap</p>
            <p class="mt-0.5 text-xl font-bold tabular-nums text-emerald-600">{{ $summary['complete'] }}</p>
        </div>
        <div class="rounded-xl bg-brand-50/70 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-brand-700">Kategori Aktif</p>
            <p class="mt-0.5 text-xl font-bold tabular-nums text-brand-700">{{ $summary['category_with_activity'] }}</p>
        </div>
    </div>

    @if ($activeCategories->isNotEmpty())
        <p class="mt-1.5 flex flex-wrap gap-x-2.5 gap-y-0.5 text-[11px] text-slate-600 lg:hidden">
            @foreach ($activeCategories as $category)
                <span class="inline-flex items-center gap-1">
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
                    <span class="truncate">{{ $category->name }}</span>
                    <span class="tabular-nums font-semibold text-slate-800">{{ $category->activities_count }}</span>
                </span>
            @endforeach
        </p>

        <div class="mt-4 hidden border-t border-slate-100 pt-3 lg:block">
            <h3 class="mb-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">Per kategori</h3>
            <div class="space-y-2">
                @foreach ($activeCategories as $category)
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="flex min-w-0 items-center gap-2 text-slate-700">
                            <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
                            <span class="truncate">{{ $category->name }}</span>
                        </span>
                        <span class="tabular-nums font-semibold text-slate-900">{{ $category->activities_count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
