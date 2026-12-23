<div
    x-data="pdfMergeModal"
    x-cloak
    @open-pdf-merge.window="openWith($event.detail)"
>
    <div
        x-show="open"
        class="fixed inset-0 z-[70] flex items-end justify-center bg-slate-900/50 p-3 sm:items-center"
        @keydown.escape.window="close"
    >
        <div class="absolute inset-0" @click="close"></div>

        <div class="relative flex max-h-[85vh] w-full max-w-md flex-col rounded-3xl bg-white p-4 shadow-2xl">
            <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900">Susun &amp; Generate PDF</h3>
                    <p class="mt-0.5 truncate text-xs text-slate-500" x-text="activityName"></p>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    @click="close"
                    aria-label="Tutup"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mt-2.5 flex items-center justify-between text-xs">
                <span class="text-slate-500">
                    Pilih berkas &amp; atur urutannya (<span class="font-semibold text-slate-700" x-text="selectedFiles.length"></span> dipilih)
                </span>
                <div class="flex gap-2">
                    <button type="button" class="font-semibold text-brand-600" @click="selectAll(true)">Pilih Semua</button>
                    <span class="text-slate-300">|</span>
                    <button type="button" class="font-semibold text-slate-500" @click="selectAll(false)">Kosongkan</button>
                </div>
            </div>

            <div class="mt-2.5 flex-1 space-y-1.5 overflow-y-auto pr-0.5">
                <template x-for="(file, index) in files" :key="file.id">
                    <div
                        class="flex items-center gap-2 rounded-xl border p-2 transition"
                        :class="file.selected ? 'border-brand-200 bg-brand-50/30' : 'border-slate-200 bg-slate-50 opacity-65'"
                    >
                        <input
                            type="checkbox"
                            x-model="file.selected"
                            class="h-4 w-4 shrink-0 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                        >

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span
                                    class="inline-flex rounded px-1.5 py-0.5 text-[10px] font-semibold"
                                    :class="file.typeValue === 'dasar' ? 'bg-sky-100 text-sky-700' : 'bg-emerald-100 text-emerald-700'"
                                    x-text="file.typeLabel"
                                ></span>
                                <span class="text-[10px] font-medium text-slate-400" x-text="'#' + (index + 1)"></span>
                            </div>
                            <p class="mt-0.5 break-all text-xs font-semibold text-slate-800" x-text="file.name"></p>
                        </div>

                        <div class="flex shrink-0 flex-col gap-1">
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 disabled:opacity-30"
                                :disabled="index === 0"
                                @click="moveUp(index)"
                                title="Naikkan posisi"
                                aria-label="Naikkan posisi"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 disabled:opacity-30"
                                :disabled="index === files.length - 1"
                                @click="moveDown(index)"
                                title="Turunkan posisi"
                                aria-label="Turunkan posisi"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <form x-ref="mergeForm" method="POST" :action="action" class="hidden">
                @csrf
                <template x-for="file in selectedFiles" :key="'input-' + file.id">
                    <input type="hidden" name="file_ids[]" :value="file.id">
                </template>
            </form>

            <div class="mt-4 flex gap-2 border-t border-slate-100 pt-3">
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700"
                    @click="close"
                >
                    Batal
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl bg-brand-600 px-3 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-45"
                    :disabled="selectedFiles.length === 0"
                    @click="submitForm"
                >
                    Generate PDF
                </button>
            </div>
        </div>
    </div>
</div>
