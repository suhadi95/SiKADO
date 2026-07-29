@props([
    'summary',
    'periodLabel' => null,
])

@php
    $activeCategories = $summary['by_category']->filter(fn ($c) => $c->activities_count > 0);
@endphp

<section class="mb-3 rounded-xl bg-white px-3 py-2.5 shadow-sm ring-1 ring-slate-200/70">
    <p class="text-[11px] font-medium text-slate-500">
        @if ($periodLabel)
            Rekap · {{ $periodLabel }}
        @else
            Rekap semua periode
        @endif
    </p>

    <p class="mt-1 text-[13px] leading-snug text-slate-800">
        <span class="font-semibold tabular-nums">{{ $summary['total'] }}</span> kegiatan
        <span class="text-slate-300">·</span>
        <span class="font-semibold tabular-nums text-amber-600">{{ $summary['needs_evidence'] }}</span> butuh bukti
        <span class="text-slate-300">·</span>
        <span class="font-semibold tabular-nums text-emerald-600">{{ $summary['complete'] }}</span> lengkap
        <span class="text-slate-300">·</span>
        <span class="font-semibold tabular-nums text-brand-700">{{ $summary['category_with_activity'] }}</span> kategori
    </p>

    @if ($activeCategories->isNotEmpty())
        <p class="mt-1.5 flex flex-wrap gap-x-2.5 gap-y-0.5 text-[11px] text-slate-600">
            @foreach ($activeCategories as $category)
                <span class="inline-flex items-center gap-1">
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
                    <span class="truncate">{{ $category->name }}</span>
                    <span class="tabular-nums font-semibold text-slate-800">{{ $category->activities_count }}</span>
                </span>
            @endforeach
        </p>
    @endif
</section>
