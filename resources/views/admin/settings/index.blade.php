@extends('layouts.app')

@section('title', 'Google API')
@section('heading', 'Pengaturan Google API')

@section('content')
    <div class="space-y-3 lg:grid lg:grid-cols-12 lg:items-start lg:gap-6 lg:space-y-0">
        <section class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70 lg:col-span-6 lg:p-5">
            <div class="mb-2.5 flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-900">Kredensial Google Drive</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        Untuk Drive pribadi, wajib OAuth (Client ID, Secret, Refresh Token). Service Account bersifat opsional.
                    </p>
                </div>
                @php
                    $status = $drive['connection_status'] ?? 'belum_dikonfigurasi';
                    $statusClass = match ($status) {
                        'terhubung' => 'bg-emerald-50 text-emerald-700',
                        'gagal' => 'bg-rose-50 text-rose-700',
                        default => 'bg-amber-50 text-amber-700',
                    };
                    $statusLabel = match ($status) {
                        'terhubung' => 'Terhubung',
                        'gagal' => 'Gagal',
                        'belum_diuji' => 'Belum Diuji',
                        default => 'Belum Siap',
                    };
                @endphp
                <span class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $statusClass }}">
                    {{ $statusLabel }}
                </span>
            </div>

            <div class="mb-2.5 space-y-1 rounded-lg bg-slate-50 px-2.5 py-2 text-xs text-slate-600">
                <p class="font-medium {{ ($drive['auth_mode'] ?? '') === 'oauth' ? 'text-emerald-700' : 'text-amber-700' }}">
                    Mode aktif:
                    {{ ($drive['auth_mode'] ?? '') === 'oauth' ? 'OAuth (direkomendasikan)' : (($drive['auth_mode'] ?? '') === 'service_account' ? 'Service Account' : 'Belum siap') }}
                </p>

                @if ($drive['has_oauth'])
                    <p class="font-medium text-emerald-700">OAuth: lengkap (ID, Secret, Refresh Token)</p>
                    @if ($drive['oauth_client_id_masked'])
                        <p class="truncate text-[11px] text-slate-500">ID: {{ $drive['oauth_client_id_masked'] }}</p>
                    @endif
                @else
                    <p class="font-medium text-amber-700">OAuth: belum lengkap — Refresh Token wajib untuk unggah file</p>
                @endif

                @if ($drive['has_service_account'])
                    <p class="font-medium text-slate-600">Service Account: tersimpan (opsional)</p>
                    @if ($drive['client_email'])
                        <p class="truncate text-[11px] text-slate-500">{{ $drive['client_email'] }}</p>
                    @endif
                @endif
            </div>

            @if ($drive['connection_message'])
                <p class="mb-2.5 rounded-lg bg-slate-50 px-2.5 py-2 text-xs leading-relaxed text-slate-600">
                    {{ $drive['connection_message'] }}
                    @if ($drive['last_checked_at'])
                        <span class="mt-0.5 block text-[11px] text-slate-400">
                            Dicek: {{ $drive['last_checked_at']->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                        </span>
                    @endif
                </p>
            @endif

            <form
                method="POST"
                action="{{ route('admin.settings.google-drive.credentials') }}"
                enctype="multipart/form-data"
                class="space-y-2.5"
                @submit="submitWithLoading($event, 'Menyimpan kredensial...')"
            >
                @csrf
                @method('PUT')

                <div>
                    <label class="mb-0.5 block text-xs font-semibold text-slate-700">
                        Client ID
                        @if ($drive['has_oauth_client'])
                            <span class="font-normal text-slate-400">(kosongkan jika tidak diganti)</span>
                        @endif
                    </label>
                    <input
                        type="text"
                        name="oauth_client_id"
                        value="{{ old('oauth_client_id') }}"
                        placeholder="{{ $drive['oauth_client_id_masked'] ?? 'xxxx.apps.googleusercontent.com' }}"
                        class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                    @error('oauth_client_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-0.5 block text-xs font-semibold text-slate-700">
                        Client Secret
                        @if ($drive['has_oauth_client_secret'])
                            <span class="font-normal text-slate-400">(kosongkan jika tidak diganti)</span>
                        @endif
                    </label>
                    <input
                        type="password"
                        name="oauth_client_secret"
                        value="{{ old('oauth_client_secret') }}"
                        placeholder="{{ $drive['has_oauth_client_secret'] ? '••••••••' : 'GOCSPX-...' }}"
                        autocomplete="new-password"
                        class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                    @error('oauth_client_secret') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-0.5 block text-xs font-semibold text-slate-700">
                        Refresh Token
                        @if ($drive['has_oauth_refresh_token'])
                            <span class="font-normal text-slate-400">(kosongkan jika tidak diganti)</span>
                        @endif
                    </label>
                    <input
                        type="password"
                        name="oauth_refresh_token"
                        value="{{ old('oauth_refresh_token') }}"
                        placeholder="{{ $drive['has_oauth_refresh_token'] ? '••••••••' : '1//0...' }}"
                        autocomplete="new-password"
                        class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                    @error('oauth_refresh_token') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-[11px] text-slate-500">Wajib untuk unggah file ke Google Drive pribadi (@gmail.com).</p>
                </div>

                <div class="border-t border-slate-100 pt-2.5">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Opsional</p>
                    <label class="mb-0.5 block text-xs font-semibold text-slate-700">
                        JSON Service Account
                        @if ($drive['has_service_account'])
                            <span class="font-normal text-slate-400">(kosongkan jika tidak diganti)</span>
                        @endif
                    </label>
                    <textarea
                        name="service_account_json"
                        rows="4"
                        placeholder='{"type":"service_account",...}'
                        class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 font-mono text-[11px] focus:border-brand-500 focus:ring-brand-500"
                    >{{ old('service_account_json') }}</textarea>
                    @error('service_account_json') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-0.5 block text-xs font-semibold text-slate-700">Atau unggah file JSON</label>
                    <input
                        type="file"
                        name="service_account_file"
                        accept=".json,application/json"
                        class="block w-full text-xs text-slate-600 file:mr-2 file:rounded-md file:border-0 file:bg-brand-50 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700"
                    >
                    @error('service_account_file') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="w-full rounded-lg bg-brand-600 px-3 py-2.5 text-sm font-semibold text-white">
                    Simpan Kredensial
                </button>
            </form>

            <form method="POST" action="{{ route('admin.settings.google-drive.test') }}" class="mt-2" @submit="submitWithLoading($event, 'Menguji koneksi...')">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700">
                    Uji Koneksi API
                </button>
            </form>
        </section>

        <div class="space-y-3 lg:col-span-6 lg:space-y-4">
        @include('components.password-form')

        <section class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70">
            <div class="mb-2.5 flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-900">Pembaruan Aplikasi (GitHub)</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        Periksa dan deploy versi terbaru langsung dari GitHub tanpa perlu melalui cPanel.
                    </p>
                </div>
                @php
                    if ($update['has_update']) {
                        $updateBadgeClass = 'bg-amber-50 text-amber-700';
                        $updateBadgeLabel = 'Pembaruan Tersedia';
                    } elseif ($update['latest_commit']) {
                        $updateBadgeClass = 'bg-emerald-50 text-emerald-700';
                        $updateBadgeLabel = 'Versi Terbaru';
                    } else {
                        $updateBadgeClass = 'bg-slate-100 text-slate-600';
                        $updateBadgeLabel = 'Belum Dicek';
                    }
                @endphp
                <span class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $updateBadgeClass }}">
                    {{ $updateBadgeLabel }}
                </span>
            </div>

            <div class="mb-2.5 space-y-1.5 rounded-lg bg-slate-50 px-2.5 py-2 text-xs text-slate-600">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Repository:</span>
                    <span class="truncate font-mono font-medium text-slate-800">{{ $update['repo'] }} ({{ $update['branch'] }})</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Versi terpasang:</span>
                    <span class="font-mono font-semibold text-slate-800">
                        {{ $update['current_commit_short'] ?? 'Belum tercatat' }}
                    </span>
                </div>
                @if ($update['current_commit_message'])
                    <p class="truncate text-[11px] text-slate-500">{{ $update['current_commit_message'] }}</p>
                @endif

                @if ($update['latest_commit'])
                    <div class="border-t border-slate-200/70 pt-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500">Versi terbaru GitHub:</span>
                            <span class="font-mono font-semibold {{ $update['has_update'] ? 'text-amber-700' : 'text-emerald-700' }}">
                                {{ $update['latest_commit_short'] }}
                            </span>
                        </div>
                        @if ($update['latest_commit_message'])
                            <p class="truncate text-[11px] text-slate-600">{{ $update['latest_commit_message'] }}</p>
                        @endif
                        @if ($update['last_checked_at'])
                            <p class="mt-0.5 text-[11px] text-slate-400">
                                Dicek: {{ $update['last_checked_at']->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <form
                    method="POST"
                    action="{{ route('admin.settings.updates.check') }}"
                    @submit="submitWithLoading($event, 'Memeriksa pembaruan GitHub...')"
                >
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700">
                        Cek Pembaruan
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ route('admin.settings.updates.deploy') }}"
                    @submit="if (!confirm('Unduh dan deploy versi terbaru dari GitHub? Aplikasi akan masuk mode maintenance sesaat selama proses berlangsung.')) { $event.preventDefault(); return; } submitWithLoading($event, 'Mengunduh & men-deploy pembaruan...')"
                >
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded-lg px-3 py-2.5 text-sm font-semibold text-white {{ $update['has_update'] ? 'bg-amber-600' : 'bg-brand-600' }}"
                    >
                        Update &amp; Deploy Sekarang
                    </button>
                </form>
            </div>

            @if ($update['last_deployed_at'] && $update['last_deploy_log'])
                <div class="mt-2.5 rounded-lg border {{ $update['last_deploy_status'] === 'berhasil' ? 'border-emerald-200 bg-emerald-50/50' : 'border-rose-200 bg-rose-50/50' }} px-2.5 py-2">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-semibold {{ $update['last_deploy_status'] === 'berhasil' ? 'text-emerald-700' : 'text-rose-700' }}">
                            Deploy terakhir: {{ ucfirst($update['last_deploy_status'] ?? '') }}
                        </span>
                        <span class="text-slate-400">
                            {{ $update['last_deployed_at']->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                        </span>
                    </div>
                    <pre class="mt-1 whitespace-pre-wrap font-mono text-[11px] leading-relaxed text-slate-600">{{ $update['last_deploy_log'] }}</pre>
                </div>
            @endif

            <details class="mt-3 border-t border-slate-100 pt-2.5">
                <summary class="cursor-pointer text-xs font-semibold text-slate-700">
                    Konfigurasi Repository GitHub
                </summary>

                <form
                    method="POST"
                    action="{{ route('admin.settings.github.update') }}"
                    class="mt-2.5 space-y-2.5"
                    @submit="submitWithLoading($event, 'Menyimpan konfigurasi GitHub...')"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="mb-0.5 block text-xs font-semibold text-slate-700">Repository (owner/repo)</label>
                        <input
                            type="text"
                            name="github_repo"
                            value="{{ old('github_repo', $update['repo']) }}"
                            placeholder="suhadi95/SiKADO"
                            class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                        >
                        @error('github_repo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-0.5 block text-xs font-semibold text-slate-700">Branch</label>
                        <input
                            type="text"
                            name="github_branch"
                            value="{{ old('github_branch', $update['branch']) }}"
                            placeholder="persiapan_penelitian"
                            class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                        >
                        @error('github_branch') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-0.5 block text-xs font-semibold text-slate-700">
                            Personal Access Token (Opsional)
                            @if ($update['has_token'])
                                <span class="font-normal text-slate-400">(tersimpan — kosongkan jika tidak diganti)</span>
                            @endif
                        </label>
                        <input
                            type="password"
                            name="github_token"
                            value=""
                            placeholder="{{ $update['has_token'] ? '••••••••' : 'ghp_... (wajib jika repo private)' }}"
                            autocomplete="new-password"
                            class="w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 py-2 text-sm focus:border-brand-500 focus:ring-brand-500"
                        >
                        @error('github_token') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

                        @if ($update['has_token'])
                            <label class="mt-1.5 inline-flex items-center gap-1.5 text-xs text-slate-600">
                                <input type="checkbox" name="clear_github_token" value="1" class="rounded border-slate-300 text-brand-600">
                                Hapus token yang tersimpan
                            </label>
                        @endif
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-slate-800 px-3 py-2 text-xs font-semibold text-white">
                        Simpan Konfigurasi GitHub
                    </button>
                </form>
            </details>
        </section>

        <section class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200/70">
            <h2 class="text-sm font-bold text-slate-900">Catatan untuk dosen</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                Dosen dapat berbagi folder dengan dua cara: (1) link publik sebagai <strong>Editor</strong>,
                atau (2) link publik sebagai <strong>Penglihat</strong> plus bagikan ke email akun API sebagai <strong>Editor</strong>.
                @if ($drive['api_account_email'] ?? null)
                    Email akun API saat ini:
                    <span class="font-semibold text-slate-700">{{ $drive['api_account_email'] }}</span>
                    (muncul setelah Uji Koneksi API berhasil).
                @else
                    Jalankan <strong>Uji Koneksi API</strong> agar email akun API tersimpan dan tampil di panduan dosen.
                @endif
            </p>
        </section>
        </div>
    </div>
@endsection
