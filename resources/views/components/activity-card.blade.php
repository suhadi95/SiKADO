@props([
    'activity',
    'showDriveActions' => false,
])

<article
    class="rounded-2xl bg-white p-2.5 shadow-sm ring-1 ring-slate-200/70"
    x-data="{
        menuOpen: false,
        filesOpen: false,
        toggleMenu() { this.menuOpen = ! this.menuOpen },
        closeMenu() { this.menuOpen = false },
    }"
>
    <div class="flex items-start gap-2">
        <div class="min-w-0 flex-1">
            <h3 class="text-[14px] font-semibold leading-snug text-slate-900">{{ $activity->name }}</h3>
            <p class="mt-0.5 text-[11px] leading-snug text-slate-600">
                <span class="font-medium text-slate-700">{{ $activity->activity_date->translatedFormat('d M Y') }}</span>
                @if ($showDriveActions)
                    <span class="text-slate-300"> · </span>
                    <span>{{ $activity->files_count }} file</span>
                @endif
            </p>
            <div class="mt-1 flex flex-wrap items-center gap-1">
                <x-category-badge :category="$activity->category" />
                <span class="inline-flex rounded-md px-1.5 py-0.5 text-[10px] font-semibold {{ $activity->status->colorClasses() }}">
                    {{ $activity->status_label }}
                </span>
            </div>

            @if ($showDriveActions)
                @php
                    $hasMergedPdf = $activity->hasMergedPdf();
                    $canGeneratePdf = ! $hasMergedPdf && $activity->files->isNotEmpty() && ! $activity->hasDriveFolderIssue();
                    $mergeFilesPayload = $activity->files
                        ->sortBy(fn ($f) => ($f->type->value === 'dasar' ? 0 : 1).'_'.str_pad((string) $f->id, 10, '0', STR_PAD_LEFT))
                        ->values()
                        ->map(fn ($f) => [
                            'id' => $f->id,
                            'name' => $f->stored_name,
                            'typeLabel' => $f->type->label(),
                            'typeValue' => $f->type->value,
                            'selected' => true,
                        ]);
                @endphp
                <div class="mt-1.5 flex flex-wrap items-center gap-1">
                    <button
                        type="button"
                        class="inline-flex items-center gap-0.5 rounded-md bg-slate-50 px-1.5 py-1 text-[10px] font-semibold text-slate-600 active:bg-slate-100"
                        x-on:click="filesOpen = ! filesOpen"
                        :aria-expanded="filesOpen.toString()"
                        title="Daftar berkas"
                    >
                        <span>Berkas</span>
                        <span class="tabular-nums">({{ $activity->files->count() }})</span>
                        <svg
                            class="h-3 w-3 text-slate-500 transition-transform"
                            :class="filesOpen && 'rotate-180'"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @if (! $canGeneratePdf) disabled @endif
                        title="{{ $hasMergedPdf ? 'PDF gabungan sudah ada di folder kegiatan' : ($activity->files->isEmpty() ? 'Sinkronkan berkas terlebih dahulu' : 'Gabungkan berkas Dasar & Bukti menjadi 1 PDF') }}"
                        class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-[10px] font-semibold transition {{ $canGeneratePdf ? 'bg-indigo-50 text-indigo-700 active:bg-indigo-100' : 'cursor-not-allowed bg-slate-100 text-slate-400' }}"
                        @if ($canGeneratePdf)
                            x-on:click="$dispatch('open-pdf-merge', {
                                action: @js(route('activities.generate-pdf', $activity)),
                                activityName: @js($activity->name),
                                files: @js($mergeFilesPayload)
                            })"
                        @endif
                    >
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>{{ $hasMergedPdf ? 'PDF Tersedia' : 'Generate PDF' }}</span>
                    </button>

                    @if ($hasMergedPdf && $activity->merged_pdf_file_url)
                        <a
                            href="{{ $activity->merged_pdf_file_url }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-0.5 rounded-md bg-emerald-50 px-2 py-1 text-[10px] font-semibold text-emerald-700 active:bg-emerald-100"
                            title="Buka file PDF gabungan di Google Drive"
                        >
                            <span>Lihat PDF</span>
                            <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid shrink-0 grid-cols-2 gap-1">
            {{-- Atas: Sinkron + Menu --}}
            <button
                type="button"
                title="Sinkronkan berkas"
                aria-label="Sinkronkan berkas"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 active:bg-emerald-100"
                x-on:click="$refs.syncForm.requestSubmit()"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>

            <div class="relative" @click.outside="closeMenu()">
                <button
                    type="button"
                    title="Menu aksi"
                    aria-label="Menu aksi"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-700 active:bg-slate-200"
                    x-on:click="toggleMenu()"
                >
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="5" r="1.75" />
                        <circle cx="12" cy="12" r="1.75" />
                        <circle cx="12" cy="19" r="1.75" />
                    </svg>
                </button>

                <div
                    x-show="menuOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="absolute right-0 top-10 z-40 w-64 origin-top-right overflow-hidden rounded-xl bg-white py-1 shadow-lg ring-1 ring-slate-200"
                >
                    @if ($activity->drive_folder_url)
                        <a
                            href="{{ $activity->drive_folder_url }}"
                            target="_blank"
                            rel="noopener"
                            class="tap flex w-full items-center gap-2.5 whitespace-nowrap px-3 py-2.5 text-left text-sm text-slate-700 active:bg-slate-50"
                            x-on:click="closeMenu()"
                        >
                            <svg class="h-4 w-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                            </svg>
                            Buka folder kegiatan
                        </a>
                        <button
                            type="button"
                            class="flex w-full items-center gap-2.5 whitespace-nowrap px-3 py-2.5 text-left text-sm text-slate-700 active:bg-slate-50"
                            x-on:click="closeMenu(); copyToClipboard(@js($activity->drive_folder_url), 'Tautan folder berhasil disalin.')"
                        >
                            <svg class="h-4 w-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            Salin link folder
                        </button>
                    @endif

                    <a
                        href="{{ route('activities.edit', $activity) }}"
                        class="tap flex w-full items-center gap-2.5 whitespace-nowrap px-3 py-2.5 text-left text-sm text-slate-700 active:bg-slate-50"
                        x-on:click="closeMenu()"
                    >
                        <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Edit kegiatan
                    </a>

                    <div class="my-1 border-t border-slate-100"></div>

                    <form
                        id="delete-activity-{{ $activity->id }}"
                        method="POST"
                        action="{{ route('activities.destroy', $activity) }}"
                        x-on:submit="submitWithLoading($event, 'Menghapus kegiatan...')"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="button"
                            class="flex w-full items-center gap-2.5 whitespace-nowrap px-3 py-2.5 text-left text-sm font-medium text-rose-600 active:bg-rose-50"
                            x-on:click="closeMenu(); $dispatch('confirm-delete', {
                                title: 'Hapus Kegiatan',
                                message: @js('Kegiatan "'.$activity->name.'" akan dihapus beserta folder di Google Drive. Lanjutkan?'),
                                formId: @js('delete-activity-'.$activity->id)
                            })"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Hapus kegiatan
                        </button>
                    </form>
                </div>
            </div>

            {{-- Bawah: Dasar + Bukti --}}
            @if ($activity->drive_dasar_folder_url)
                <a
                    href="{{ $activity->drive_dasar_folder_url }}"
                    target="_blank"
                    rel="noopener"
                    title="Buka Drive Dasar"
                    aria-label="Buka Drive Dasar"
                    class="tap inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700 active:bg-brand-100"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                    </svg>
                </a>
            @else
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-400" title="Folder Dasar belum tersedia">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                    </svg>
                </span>
            @endif

            @if ($activity->drive_bukti_folder_url)
                <a
                    href="{{ $activity->drive_bukti_folder_url }}"
                    target="_blank"
                    rel="noopener"
                    title="Buka Drive Bukti"
                    aria-label="Buka Drive Bukti"
                    class="tap inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700 active:bg-brand-100"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2z" />
                    </svg>
                </a>
            @else
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-400" title="Folder Bukti belum tersedia">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2z" />
                    </svg>
                </span>
            @endif
        </div>
    </div>

    @if ($showDriveActions)
        <div
            x-show="filesOpen"
            x-cloak
            class="mt-2 space-y-1 border-t border-slate-100 pt-2"
        >
            <p class="px-0.5 text-[10px] leading-snug text-slate-500">
                Unggah di Google Drive, lalu Sinkronkan agar daftar dan status terbarui.
            </p>

            @forelse ($activity->files as $file)
                <div class="flex items-start gap-2 rounded-lg border border-slate-200 px-2.5 py-2">
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                            {{ $file->type->label() }}
                        </p>
                        <p class="break-all text-xs font-semibold leading-snug text-slate-800">
                            {{ $file->stored_name }}
                        </p>
                    </div>

                    @if ($file->drive_file_url)
                        <div class="flex shrink-0 items-center gap-1">
                            <a
                                href="{{ $file->drive_file_url }}"
                                target="_blank"
                                rel="noopener"
                                title="Buka berkas"
                                aria-label="Buka berkas"
                                class="tap inline-flex h-8 w-8 items-center justify-center rounded-md bg-slate-100 text-slate-600 active:bg-slate-200"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                            <button
                                type="button"
                                title="Salin tautan berkas"
                                aria-label="Salin tautan berkas"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-brand-50 text-brand-700 active:bg-brand-100"
                                x-on:click="copyToClipboard(@js($file->drive_file_url), 'Tautan berkas berhasil disalin.')"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <p class="rounded-lg bg-slate-50 px-2.5 py-2 text-xs text-slate-500">
                    Belum ada berkas tersinkron. Buka Drive Dasar/Bukti untuk mengunggah, lalu Sinkronkan.
                </p>
            @endforelse
        </div>
    @endif

    <form
        x-ref="syncForm"
        method="POST"
        action="{{ route('activities.sync', $activity) }}"
        class="hidden"
        x-on:submit="submitWithLoading($event, 'Menyinkronkan berkas...')"
    >
        @csrf
    </form>
</article>
