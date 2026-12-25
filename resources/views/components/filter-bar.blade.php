@props([
    'action' => '',
    'categories' => collect(),
    'statuses' => [],
    'filters' => [],
    'compact' => false,
])

@php
    $sort = $filters['sort'] ?? 'date_desc';
    $selectedQuarter = $filters['quarter'] ?? null;
    $selectedYear = $filters['year'] ?? null;
    $hasActiveFilter = filled($filters['name'] ?? null)
        || filled($filters['category_id'] ?? null)
        || filled($filters['status'] ?? null)
        || filled($filters['date_from'] ?? null)
        || filled($filters['date_to'] ?? null)
        || filled($filters['month'] ?? null)
        || filled($selectedQuarter)
        || filled($selectedYear)
        || $sort === 'date_asc';
    $sortLabel = $sort === 'date_asc' ? 'Tanggal terlama' : 'Tanggal terbaru';
    $quarters = [
        1 => ['short' => 'TW 1', 'label' => 'Triwulan 1 (Jan–Mar)'],
        2 => ['short' => 'TW 2', 'label' => 'Triwulan 2 (Apr–Jun)'],
        3 => ['short' => 'TW 3', 'label' => 'Triwulan 3 (Jul–Sep)'],
        4 => ['short' => 'TW 4', 'label' => 'Triwulan 4 (Okt–Des)'],
    ];
    $currentYear = now()->year;
@endphp

<div
    class="mb-3 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 {{ $compact ? 'lg:mb-0' : 'lg:mb-4' }}"
    x-data="{
        open: {{ $hasActiveFilter ? 'true' : 'false' }},
        isDesktop: window.innerWidth >= 1024,
        selectQuarter(q) {
            this.$refs.quarterSelect.value = q ? String(q) : '';
            if (q && !this.$refs.yearSelect.value) {
                this.$refs.yearSelect.value = '{{ $currentYear }}';
            }
            if (q) {
                this.$refs.dateFromInput.value = '';
                this.$refs.dateToInput.value = '';
            }
            this.$refs.filterForm.requestSubmit();
        }
    }"
    @resize.window="isDesktop = window.innerWidth >= 1024"
>
    <button
        type="button"
        class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-left lg:hidden"
        @click="open = !open"
    >
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-900">Filter & Urutan</p>
            <p class="truncate text-[11px] text-slate-500">
                @if ($hasActiveFilter)
                    {{ $sortLabel }}
                    @if ($selectedQuarter)
                        · TW {{ $selectedQuarter }}{{ $selectedYear ? ' '.$selectedYear : '' }}
                    @endif
                    · filter aktif — ketuk untuk ubah
                @else
                    {{ $sortLabel }} · pilih triwulan atau rentang tanggal
                @endif
            </p>
        </div>
        <span class="shrink-0 rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600" x-text="open ? 'Tutup' : 'Buka'"></span>
    </button>

    <form
        x-ref="filterForm"
        method="GET"
        action="{{ $action }}"
        class="space-y-2.5 border-t border-slate-100 px-3 pb-3 pt-2.5 lg:border-t-0 lg:p-4"
        x-show="open || isDesktop"
        x-cloak
    >
        {{-- Quick filter Triwulan 1-4 --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="mr-1 text-[11px] font-semibold text-slate-500">Triwulan:</span>
            <button
                type="button"
                @click="selectQuarter('')"
                class="rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ blank($selectedQuarter) ? 'bg-brand-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80' }}"
            >
                Semua
            </button>
            @foreach ($quarters as $qNum => $qInfo)
                <button
                    type="button"
                    @click="selectQuarter({{ $qNum }})"
                    title="{{ $qInfo['label'] }}"
                    class="rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ (int) $selectedQuarter === $qNum ? 'bg-brand-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80' }}"
                >
                    {{ $qInfo['short'] }}
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-2 gap-2 {{ $compact ? '' : 'lg:grid-cols-4 lg:gap-3' }}">
            <div class="col-span-2">
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Nama kegiatan</label>
                <input
                    type="search"
                    name="name"
                    value="{{ $filters['name'] ?? '' }}"
                    placeholder="Cari nama kegiatan..."
                    class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Triwulan</label>
                <select
                    x-ref="quarterSelect"
                    name="quarter"
                    class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                >
                    <option value="">Semua triwulan</option>
                    @foreach ($quarters as $qNum => $qInfo)
                        <option value="{{ $qNum }}" @selected((int) $selectedQuarter === $qNum)>
                            {{ $qInfo['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Tahun</label>
                <select
                    x-ref="yearSelect"
                    name="year"
                    class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                >
                    <option value="">Semua tahun</option>
                    @for ($y = $currentYear + 1; $y >= $currentYear - 5; $y--)
                        <option value="{{ $y }}" @selected((int) $selectedYear === $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Tanggal awal</label>
                <input
                    x-ref="dateFromInput"
                    type="date"
                    name="date_from"
                    value="{{ $filters['date_from'] ?? '' }}"
                    class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Tanggal akhir</label>
                <input
                    x-ref="dateToInput"
                    type="date"
                    name="date_to"
                    value="{{ $filters['date_to'] ?? '' }}"
                    class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Kategori</label>
                <select name="category_id" class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Status</label>
                <select name="status" class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-col gap-2 pt-0.5 {{ $compact ? '' : 'sm:flex-row sm:items-end sm:justify-between' }}">
            <div class="{{ $compact ? '' : 'sm:w-52' }}">
                <label class="mb-0.5 block text-[11px] font-semibold text-slate-500">Urutkan tanggal</label>
                <select name="sort" class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="date_desc" @selected($sort === 'date_desc')>Tanggal terbaru</option>
                    <option value="date_asc" @selected($sort === 'date_asc')>Tanggal terlama</option>
                </select>
            </div>

            <div class="flex gap-2">
                <a href="{{ $action }}" class="rounded-lg border border-slate-200 px-4 py-2 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
                <button type="submit" class="flex-1 rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700 {{ $compact ? '' : 'sm:flex-none' }}">
                    Terapkan
                </button>
            </div>
        </div>
    </form>
</div>
