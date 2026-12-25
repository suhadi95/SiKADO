<a
    href="{{ route('activities.create') }}"
    class="fab-add tap lg:hidden"
    aria-label="Tambah kegiatan"
>
    {{-- Mobile: lingkaran + label --}}
    <span class="fab-add__mobile">
        <span class="fab-add__circle">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
            </svg>
        </span>
        <span class="fab-add__label">Tambah</span>
    </span>

    {{-- Desktop/web: tombol dengan teks --}}
    <span class="fab-add__desktop">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
        </svg>
        Tambah Kegiatan
    </span>
</a>
