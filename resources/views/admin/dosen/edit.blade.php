@extends('layouts.app')

@section('title', 'Edit Dosen')
@section('heading', 'Edit Dosen')

@section('content')
    <form
        method="POST"
        action="{{ route('admin.dosen.update', $dosen) }}"
        class="space-y-3 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70 lg:mx-auto lg:max-w-2xl lg:p-6"
        @submit="submitWithLoading($event, 'Menyimpan...')"
    >
        @csrf
        @method('PUT')

        <div>
            <label class="mb-0.5 block text-xs font-semibold text-slate-700">Nama</label>
            <input
                type="text"
                name="name"
                value="{{ old('name', $dosen->name) }}"
                required
                class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-0.5 block text-xs font-semibold text-slate-700">Email</label>
            <input
                type="email"
                name="email"
                value="{{ old('email', $dosen->email) }}"
                required
                class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
            @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-0.5 block text-xs font-semibold text-slate-700">Kata sandi baru (opsional)</label>
            <input
                type="password"
                name="password"
                class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
            @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-0.5 block text-xs font-semibold text-slate-700">Konfirmasi kata sandi</label>
            <input
                type="password"
                name="password_confirmation"
                class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
            >
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $dosen->is_active))
                class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
            >
            Akun aktif
        </label>

        <label class="flex items-center gap-2 text-xs text-slate-700">
            <input type="hidden" name="is_admin" value="0">
            <input
                type="checkbox"
                name="is_admin"
                value="1"
                @checked(old('is_admin', $dosen->is_admin))
                class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
            >
            Juga sebagai Admin (dapat mengakses Pantauan, Kelola Dosen, &amp; Pengaturan API)
        </label>

        <div class="flex gap-2 pt-1">
            <a href="{{ route('admin.dosen.index') }}" class="flex-1 rounded-lg border border-slate-200 px-3 py-2.5 text-center text-sm font-semibold text-slate-700">
                Batal
            </a>
            <button type="submit" class="flex-1 rounded-lg bg-brand-600 px-3 py-2.5 text-sm font-semibold text-white">
                Simpan
            </button>
        </div>
    </form>
@endsection
