<section class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70">
    <h2 class="text-sm font-bold text-slate-900">Ubah Kata Sandi</h2>
    <p class="mt-0.5 text-[11px] text-slate-500">Ganti kata sandi akun Anda.</p>

    <form
        method="POST"
        action="{{ route('password.update') }}"
        class="mt-2.5 space-y-2.5"
        @submit="submitWithLoading($event, 'Mengubah kata sandi...')"
    >
        @csrf
        @method('PUT')

        <div>
            <label class="mb-0.5 block text-xs font-semibold text-slate-700">Kata sandi saat ini</label>
            <input
                type="password"
                name="current_password"
                required
                autocomplete="current-password"
                class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
            @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-0.5 block text-xs font-semibold text-slate-700">Kata sandi baru</label>
            <input
                type="password"
                name="password"
                required
                autocomplete="new-password"
                class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
            @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-0.5 block text-xs font-semibold text-slate-700">Konfirmasi kata sandi baru</label>
            <input
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
        </div>

        <button type="submit" class="w-full rounded-lg bg-slate-800 px-3 py-2.5 text-sm font-semibold text-white">
            Simpan Kata Sandi
        </button>
    </form>
</section>
