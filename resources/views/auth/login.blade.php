<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1d4ed8">
    <meta name="description" content="Sistem Informasi Kegiatan Dosen untuk pelaporan BKD dan E-Kin.">

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">

    <title>Masuk — SiKADO</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-slate-800 antialiased" x-data>
    @php
        $flashPayload = [
            'success' => session('success'),
            'error' => session('error') ?? ($errors->any() ? $errors->first() : null),
        ];
    @endphp
    @if ($flashPayload['success'] || $flashPayload['error'])
        <script type="application/json" id="page-flash">@json($flashPayload)</script>
    @endif

    <div class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-3 py-8">
        <div class="mb-6 text-center">
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand-600">SiKADO</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Masuk</h1>
            <p class="mt-1 text-sm text-slate-500">Sistem Informasi Kegiatan Dosen</p>
        </div>

        <form
            method="POST"
            action="{{ route('login') }}"
            class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/70"
            @submit="submitWithLoading($event, 'Masuk...')"
        >
            @csrf

            <div class="space-y-3">
                <div>
                    <label for="email" class="mb-0.5 block text-xs font-semibold text-slate-700">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                    @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="mb-0.5 block text-xs font-semibold text-slate-700">Kata sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <p class="text-[11px] leading-relaxed text-slate-500">
                    Setelah masuk di perangkat ini, Anda tetap terhubung dan tidak perlu login ulang setiap membuka aplikasi.
                </p>

                <button type="submit" class="w-full rounded-lg bg-brand-600 px-3 py-2.5 text-sm font-semibold text-white">
                    Masuk
                </button>
            </div>
        </form>

        <p class="mt-4 text-center text-[11px] text-slate-400">
            Akun dibuat oleh administrator.
        </p>
    </div>

    @include('components.toast')
    @include('components.loading')
</body>
</html>
