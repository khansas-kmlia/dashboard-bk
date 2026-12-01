<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login C-AJI — Counseling Administration Journaling of Intelligence</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-full font-sans text-slate-800 antialiased flex items-center justify-center p-4 sm:p-6 lg:p-10 bg-gradient-to-br from-slate-950 via-sky-950 to-slate-900 selection:bg-sky-500 selection:text-white">
    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 bg-white rounded-3xl shadow-2xl overflow-hidden border border-white/10">
        <!-- Left Column: Brand & Role Access Matrix -->
        <div class="lg:col-span-6 bg-gradient-to-br from-sky-900 via-sky-800 to-blue-900 p-8 sm:p-10 text-white flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-white shadow-inner">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-2xl tracking-tight text-white">C-AJI</span>
                            <span class="rounded bg-sky-400/30 px-2 py-0.5 text-[10px] font-bold text-sky-200 uppercase tracking-wider">JOURNALING</span>
                        </div>
                        <p class="text-xs text-sky-200">Counseling Administration Journaling of Intelligence</p>
                    </div>
                </div>

                <h1 class="mt-8 text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                    Portal Administrasi Jurnal Layanan Konseling (C-AJI)
                </h1>
                <p class="mt-2.5 text-sm text-sky-100/90 leading-relaxed">
                    Masuk menggunakan <strong>NIP</strong> dan kata sandi sesuai peran Anda. Data kasus &amp; hasil konseling dijaga kerahasiaannya dan hanya dapat diakses oleh akun Super Admin dan Psikolog/Konselor.
                </p>

                <!-- Quick Demo Login Cards -->
                <div class="mt-6 space-y-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-sky-200">Pilih Akun Demo (Klik untuk isi NIP &amp; kata sandi otomatis):</p>

                    <button type="button"
                            onclick="fillCredentials('198001012005011001', 'password')"
                            class="w-full text-left rounded-2xl bg-white/10 hover:bg-white/20 border border-white/15 p-3.5 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-white group-hover:text-sky-200">1. Super Admin</span>
                            <span class="text-[11px] font-mono bg-sky-500/40 px-2 py-0.5 rounded text-sky-100">NIP: 198001012005011001</span>
                        </div>
                        <p class="text-xs text-sky-100/80 mt-1">Akses penuh ke seluruh fitur, rekam kasus, cetak resmi &amp; manajemen data.</p>
                    </button>

                    <button type="button"
                            onclick="fillCredentials('198204122008012002', 'konseling')"
                            class="w-full text-left rounded-2xl bg-white/10 hover:bg-white/20 border border-white/15 p-3.5 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-white group-hover:text-emerald-200">2. Psikolog/Konselor</span>
                            <span class="text-[11px] font-mono bg-emerald-500/40 px-2 py-0.5 rounded text-emerald-100">NIP: 198204122008012002</span>
                        </div>
                        <p class="text-xs text-sky-100/80 mt-1">Satu-satunya role dengan akses penuh Kasus, Hasil Konseling, Rekap, Cetak Lembar Rekam Kasus &amp; Laporan.</p>
                    </button>

                    <button type="button"
                            onclick="fillCredentials('198706152010011003', 'password')"
                            class="w-full text-left rounded-2xl bg-white/10 hover:bg-white/20 border border-white/15 p-3.5 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-white group-hover:text-amber-200">3. Staff Administrasi</span>
                            <span class="text-[11px] font-mono bg-amber-500/40 px-2 py-0.5 rounded text-amber-100">NIP: 198706152010011003</span>
                        </div>
                        <p class="text-xs text-sky-100/80 mt-1">Input Identitas, Pencatatan Konseling &amp; Laporan Agregat (tanpa akses melihat kembali catatan kasus/rekam medis).</p>
                    </button>

                    <button type="button"
                            onclick="fillCredentials('197503202000011004', 'password')"
                            class="w-full text-left rounded-2xl bg-white/10 hover:bg-white/20 border border-white/15 p-3.5 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-white group-hover:text-purple-200">4. Kepala Unit Bimbingan Konseling</span>
                            <span class="text-[11px] font-mono bg-purple-500/40 px-2 py-0.5 rounded text-purple-100">NIP: 197503202000011004</span>
                        </div>
                        <p class="text-xs text-sky-100/80 mt-1">Melihat ringkasan &amp; statistik umum agregat tanpa data detail kasus / rekam medis.</p>
                    </button>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-white/15 text-xs text-sky-200 flex flex-wrap items-center justify-between gap-2">
                <span>Kata sandi demo: <strong class="font-mono text-white">password</strong> &bull; Psikolog/Konselor: <strong class="font-mono text-white">konseling</strong></span>
                <span class="font-bold">C-AJI v2.0</span>
            </div>
        </div>

        <!-- Right Column: Login Form -->
        <div class="lg:col-span-6 p-8 sm:p-12 flex flex-col justify-center bg-white">
            <div class="max-w-md mx-auto w-full">
                <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Masuk ke C-AJI</h2>
                <p class="text-xs text-sky-600 font-semibold uppercase tracking-wider mt-0.5">Counseling Administration Journaling of Intelligence</p>
                <p class="text-xs text-slate-500 mt-1">Masukkan NIP dan kata sandi akun Anda untuk melanjutkan</p>

                @if (session('success'))
                    <div class="mt-5 rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs font-medium text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-5 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs font-medium text-rose-800">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="nip" class="block text-xs font-bold text-slate-700 mb-1.5">NIP</label>
                        <input type="text"
                               name="nip"
                               id="nip"
                               required
                               autofocus
                               value="{{ old('nip', '198001012005011001') }}"
                               placeholder="Masukkan NIP Anda"
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-mono text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input type="password"
                               name="password"
                               id="password"
                               required
                               value="{{ old('nip') === '198204122008012002' ? 'konseling' : 'password' }}"
                               placeholder="••••••••"
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span>Ingat sesi login saya</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-3 text-sm font-bold text-white shadow-md shadow-sky-600/20 hover:bg-sky-500 transition-colors cursor-pointer">
                        <span>Masuk ke Portal C-AJI</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </form>

                <!-- Matrix Hak Akses Ringkas -->
                <div class="mt-8 pt-6 border-t border-slate-100">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Tabel Matriks Hak Akses Role</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-[11px] text-left border border-slate-200 rounded-xl overflow-hidden">
                            <thead class="bg-slate-50 text-slate-600 font-bold">
                                <tr>
                                    <th class="p-2">Role</th>
                                    <th class="p-2 text-center">Identitas</th>
                                    <th class="p-2 text-center">Kasus &amp; Cetak</th>
                                    <th class="p-2 text-center">Statistik Umum</th>
                                    <th class="p-2 text-center">Akun &amp; Pengaturan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 text-slate-700">
                                <tr>
                                    <td class="p-2 font-bold">Super Admin</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                </tr>
                                <tr>
                                    <td class="p-2 font-bold">Psikolog/Konselor</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-rose-400">&times;</td>
                                </tr>
                                <tr>
                                    <td class="p-2 font-bold">Staff</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-rose-400">&times;</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-rose-400">&times;</td>
                                </tr>
                                <tr>
                                    <td class="p-2 font-bold">Kepala Unit BK</td>
                                    <td class="p-2 text-center text-rose-400">&times;</td>
                                    <td class="p-2 text-center text-rose-400">&times;</td>
                                    <td class="p-2 text-center text-emerald-600 font-bold">&check;</td>
                                    <td class="p-2 text-center text-rose-400">&times;</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function fillCredentials(nip, password) {
            document.getElementById('nip').value = nip;
            document.getElementById('password').value = password;
        }
    </script>
</body>
</html>
