@extends('layouts.app')

@section('page_title', 'Catat Jadwal')
@section('page_subtitle', 'Pencatatan dan pemantauan jadwal sesi bimbingan konseling taruna bersama psikolog konselor')

@section('content')
<div class="w-full space-y-6">
    @if (session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm font-medium text-rose-800 flex items-center gap-3">
            <span class="w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-bold flex items-center justify-center shrink-0">!</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Status Pengiriman & Koneksi WhatsApp Unit BK -->
    @if ($whatsAppIsLocal)
        <div id="wa-local-panel" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span id="wa-status-badge" class="mt-0.5 inline-flex items-center rounded-lg bg-amber-500 px-2.5 py-1 text-[11px] font-bold text-white shrink-0">
                        Menghubungkan WA...
                    </span>
                    <div class="text-xs text-slate-700">
                        <p class="font-bold text-slate-900">
                            Unit BK ({{ $whatsAppSender }}) &bull; Pengingat WhatsApp Web Lokal Jam 08:00 WIB (1x Kirim ke Peserta &amp; Psikolog, Satu Arah)
                        </p>
                        <p id="wa-status-desc" class="mt-0.5 text-slate-600">
                            Memeriksa koneksi WhatsApp Web lokal. Web bertindak satu arah mengirim reminder 1x pukul 08:00 WIB di hari jadwal ke nomor peserta &amp; psikolog, tanpa balas/telepon.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            id="wa-refresh-btn"
                            onclick="refreshLocalWaStatus()"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                        Cek Status
                    </button>
                    <form id="wa-logout-form" action="{{ route('schedules.whatsapp.logout') }}" method="POST" class="hidden"
                          onsubmit="return confirm('Putuskan sesi WhatsApp saat ini dan buat QR Code baru?');">
                        @csrf
                        <button type="submit"
                                class="rounded-xl bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer">
                            Putuskan Sesi
                        </button>
                    </form>
                </div>
            </div>

            <div id="wa-qr-container" class="hidden rounded-xl border border-sky-200 bg-sky-50/60 p-4 flex flex-col sm:flex-row items-center gap-5">
                <div class="rounded-xl bg-white p-2.5 border border-slate-200 shadow-xs shrink-0">
                    <img id="wa-qr-image" src="" alt="QR Code WhatsApp Unit BK" class="w-44 h-44 object-contain">
                </div>
                <div class="text-xs text-slate-700 space-y-2">
                    <p class="text-sm font-extrabold text-slate-900">Tautkan WhatsApp Nomor {{ $whatsAppSender }}</p>
                    <ol class="list-decimal list-inside space-y-1">
                        <li>Buka aplikasi <strong>WhatsApp</strong> di HP dengan nomor <strong>{{ $whatsAppSender }}</strong>.</li>
                        <li>Masuk ke menu <strong>Perangkat Tertaut (Linked Devices)</strong> &rarr; <strong>Tautkan Perangkat</strong>.</li>
                        <li>Arahkan kamera ke QR Code di samping. Status akan otomatis berubah menjadi terhubung setelah scan berhasil.</li>
                    </ol>
                </div>
            </div>

            <div id="wa-mismatch-warning" class="hidden rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-900"></div>
        </div>
    @else
        <div class="rounded-2xl border {{ $whatsAppGatewayReady ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/80' }} px-5 py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex items-center rounded-lg {{ $whatsAppGatewayReady ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white' }} px-2.5 py-1 text-[11px] font-bold shrink-0">
                    WA {{ $whatsAppDriver }}
                </span>
                <div class="text-xs {{ $whatsAppGatewayReady ? 'text-emerald-900' : 'text-amber-950' }}">
                    <p class="font-bold">
                        Unit BK ({{ $whatsAppSender }}) &bull; Pengingat WhatsApp Jam 08:00 WIB (1x Kirim ke Peserta &amp; Psikolog, Satu Arah)
                        — {{ $whatsAppGatewayReady ? 'Gateway API Terkonfigurasi' : 'Menunggu WHATSAPP_API_TOKEN di .env' }}
                    </p>
                    <p class="mt-0.5 opacity-90">
                        @if ($whatsAppGatewayReady)
                            Web bertindak satu arah sebagai Unit BK untuk mengirim pengingat jadwal konseling sebanyak 1 kali setiap pukul 08:00 WIB di hari jadwal (durasi sesi otomatis +60 menit) ke nomor peserta &amp; psikolog, tanpa fitur membalas atau menelepon.
                        @else
                            Web bertindak satu arah sebagai Unit BK (1x pengingat jam 08:00 WIB di hari jadwal, tanpa balas/telepon). Isi <code class="font-mono font-semibold">WHATSAPP_API_TOKEN</code> pada <code class="font-mono font-semibold">.env</code> untuk mengaktifkan pengiriman otomatis dan tombol <strong>Kirim WA</strong>.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Jadwal</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $totalSchedules }} <span class="text-sm font-semibold text-slate-500">Sesi</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Jadwal Hari Ini</span>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $todayCount }} <span class="text-sm font-semibold text-slate-500">Sesi</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Ruang Konseling 1</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $room1Count }} <span class="text-sm font-semibold text-slate-500">Sesi</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm font-extrabold">
                R1
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Ruang Konseling 2</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $room2Count }} <span class="text-sm font-semibold text-slate-500">Sesi</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-extrabold">
                R2
            </span>
        </div>
    </div>

    <!-- Form Catat Jadwal Baru -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="pb-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Formulir Catat Jadwal Konseling</h2>
                <p class="text-xs text-slate-500">Catat nama peserta, nomor telepon, Hari/Tanggal, waktu, ruang konseling, dan nama konselor (psikolog)</p>
            </div>
            <span class="rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 self-start sm:self-auto">
                Akses: {{ auth()->user()->role->label() }}
            </span>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('schedules.store') }}" method="POST" class="mt-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="md:col-span-3">
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       list="schedule-identity-names"
                       required
                       value="{{ old('name') }}"
                       placeholder="Ketik atau pilih nama taruna/peserta..."
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <datalist id="schedule-identity-names">
                    @foreach ($identityNames as $identityName)
                        <option value="{{ $identityName }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div class="md:col-span-3">
                <label for="phone_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor Telepon Peserta <span class="text-rose-500">*</span>
                </label>
                <input type="tel"
                       name="phone_number"
                       id="phone_number"
                       required
                       value="{{ old('phone_number') }}"
                       placeholder="Contoh: 081234567890"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-3">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="schedule_date" class="block text-xs font-bold text-slate-700">
                        Hari/Tanggal <span class="text-rose-500">*</span>
                    </label>
                    <span id="schedule-day-preview" class="text-[11px] font-semibold text-sky-700"></span>
                </div>
                <input type="date"
                       name="schedule_date"
                       id="schedule_date"
                       required
                       value="{{ old('schedule_date', now()->toDateString()) }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-3">
                <label for="schedule_time" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Waktu (WIB) <span class="text-rose-500">*</span>
                </label>
                <input type="time"
                       name="schedule_time"
                       id="schedule_time"
                       required
                       value="{{ old('schedule_time', '09:00') }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-3">
                <label for="location" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Tempat <span class="text-rose-500">*</span>
                </label>
                <select name="location"
                        id="location"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="">-- Pilih Tempat Konseling --</option>
                    @foreach ($locationOptions as $room)
                        <option value="{{ $room }}" @selected(old('location') === $room)>{{ $room }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4">
                <label for="counselor_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Konselor (Psikolog) <span class="text-rose-500">*</span>
                </label>
                <select name="counselor_name"
                        id="counselor_name"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="">-- Pilih Psikolog Konselor --</option>
                    @foreach ($psychologists as $psychologist)
                        <option value="{{ $psychologist->name }}" @selected(old('counselor_name') === $psychologist->name)>
                            {{ $psychologist->name }} ({{ $psychologist->status }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label for="counselor_phone_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor Telepon Psikolog <span class="text-rose-500">*</span>
                </label>
                <input type="tel"
                       name="counselor_phone_number"
                       id="counselor_phone_number"
                       required
                       value="{{ old('counselor_phone_number') }}"
                       placeholder="Contoh: 081234567890"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <span>+ Simpan Jadwal</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Filter & Daftar Jadwal -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar Jadwal Konseling</h2>
                <p class="text-xs text-slate-500">Diurutkan berdasarkan Hari/Tanggal dan waktu terdekat</p>
            </div>

            <form method="GET" action="{{ route('schedules.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nama peserta..."
                       class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-sky-500 focus:outline-none">

                <input type="date"
                       name="date"
                       value="{{ $dateFilter }}"
                       aria-label="Filter tanggal jadwal"
                       class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-sky-500 focus:outline-none">

                <select name="location"
                        aria-label="Filter tempat konseling"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-sky-500 focus:outline-none">
                    <option value="">Semua Tempat</option>
                    @foreach ($locationOptions as $room)
                        <option value="{{ $room }}" @selected($locationFilter === $room)>{{ $room }}</option>
                    @endforeach
                </select>

                <select name="counselor"
                        aria-label="Filter nama konselor"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-sky-500 focus:outline-none">
                    <option value="">Semua Konselor</option>
                    @foreach ($psychologists as $psychologist)
                        <option value="{{ $psychologist->name }}" @selected($counselorFilter === $psychologist->name)>{{ $psychologist->name }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-slate-800 transition-colors cursor-pointer">
                        Filter
                    </button>
                    @if ($search !== '' || $dateFilter !== '' || $locationFilter !== '' || $counselorFilter !== '')
                        <a href="{{ route('schedules.index') }}"
                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if ($schedules->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada jadwal konseling yang tercatat.</p>
                <p class="text-xs text-slate-500 mt-1">Gunakan formulir di atas untuk mencatat jadwal baru.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/90">
                        <tr>
                            <th class="py-3 pl-6 pr-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500 w-12">No.</th>
                            <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Nama</th>
                            <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">No. Telp Peserta</th>
                            <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Hari / Tanggal</th>
                            <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Waktu</th>
                            <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Tempat</th>
                            <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Konselor &amp; No. Telp</th>
                            <th class="py-3 px-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Status WA</th>
                            <th class="py-3 pl-3 pr-6 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($schedules as $idx => $schedule)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 pl-6 pr-3 text-xs font-semibold text-slate-500">
                                    {{ $schedules->firstItem() + $idx }}.
                                </td>
                                <td class="py-3.5 px-3 font-bold text-slate-900">
                                    {{ $schedule->name }}
                                </td>
                                <td class="py-3.5 px-3 text-xs font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $schedule->phone_number ?: '-' }}
                                </td>
                                <td class="py-3.5 px-3 text-xs font-semibold text-slate-800 whitespace-nowrap">
                                    {{ $schedule->formattedDayDate() }}
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-700">
                                        {{ $schedule->formattedTimeRange() }} WIB
                                    </span>
                                </td>
                                <td class="py-3.5 px-3 text-xs font-semibold text-slate-700">
                                    <span class="inline-flex items-center rounded-lg px-2.5 py-1 {{ $schedule->location === \App\Models\CounselingSchedule::ROOM_1 ? 'bg-slate-100 text-slate-800' : 'bg-indigo-50 text-indigo-700' }}">
                                        {{ $schedule->location }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3 text-xs font-semibold text-slate-800">
                                    <div>{{ $schedule->counselor_name }}</div>
                                    <div class="text-[11px] font-medium text-slate-500 mt-0.5">{{ $schedule->counselor_phone_number ?: '-' }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-xs whitespace-nowrap">
                                    @if ($schedule->whatsapp_status === 'sent')
                                        <span class="inline-flex items-center rounded-lg bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700"
                                              title="Terkirim 1x pada {{ $schedule->whatsapp_sent_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB">
                                            Terkirim (1x) {{ $schedule->whatsapp_sent_at?->timezone('Asia/Jakarta')->format('H:i') }}
                                        </span>
                                    @elseif ($schedule->whatsapp_status === 'failed')
                                        <span class="inline-flex items-center rounded-lg bg-rose-50 px-2.5 py-1 font-bold text-rose-700"
                                              title="{{ $schedule->whatsapp_error }}">
                                            Gagal Kirim
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-lg bg-amber-50 px-2.5 py-1 font-semibold text-amber-800"
                                              title="Terkirim otomatis pukul 08:00 WIB pada hari jadwal ({{ $schedule->schedule_date?->format('d/m/Y') }})">
                                            Terjadwal 08:00 WIB
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($schedule->whatsapp_status !== 'sent')
                                            <form action="{{ route('schedules.send-whatsapp', $schedule) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-500 transition-colors cursor-pointer">
                                                    Kirim WA
                                                </button>
                                            </form>
                                        @else
                                            <span class="rounded-lg bg-emerald-50/70 px-2.5 py-1.5 text-xs font-semibold text-emerald-700">
                                                Sudah 1x
                                            </span>
                                        @endif
                                        <a href="{{ route('schedules.edit', $schedule) }}"
                                           class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition-colors">
                                            Edit
                                        </a>
                                        <form action="{{ route('schedules.destroy', $schedule) }}" method="POST" class="inline"
                                              data-confirm-name="{{ $schedule->name }}"
                                              onsubmit="return confirm('Hapus jadwal konseling untuk ' + this.dataset.confirmName + '?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($schedules->hasPages())
                <div class="px-6 py-4 border-t border-slate-200">
                    {{ $schedules->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<script>
    (function () {
        const dateInput = document.getElementById('schedule_date');
        const preview = document.getElementById('schedule-day-preview');
        if (!dateInput || !preview) {
            return;
        }

        const formatter = new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        });

        function updateDayPreview() {
            if (!dateInput.value) {
                preview.textContent = '';
                return;
            }
            const parsed = new Date(dateInput.value + 'T00:00:00');
            if (!Number.isNaN(parsed.getTime())) {
                preview.textContent = formatter.format(parsed);
            }
        }

        dateInput.addEventListener('change', updateDayPreview);
        updateDayPreview();

        const nameInput = document.getElementById('name');
        const phoneInput = document.getElementById('phone_number');
        const identityPhones = @json($identityPhones ?? []);
        let lastAutoPhone = '';

        if (nameInput && phoneInput) {
            nameInput.addEventListener('input', function () {
                const matchedPhone = identityPhones[nameInput.value.trim()] || '';
                if (matchedPhone !== '' && (phoneInput.value.trim() === '' || phoneInput.value === lastAutoPhone)) {
                    phoneInput.value = matchedPhone;
                    lastAutoPhone = matchedPhone;
                }
            });
        }
    })();

    @if ($whatsAppIsLocal)
    (function () {
        const statusUrl = @json(route('schedules.whatsapp.status'));
        const expectedSender = @json($whatsAppSender);
        const badge = document.getElementById('wa-status-badge');
        const desc = document.getElementById('wa-status-desc');
        const qrContainer = document.getElementById('wa-qr-container');
        const qrImage = document.getElementById('wa-qr-image');
        const logoutForm = document.getElementById('wa-logout-form');
        const mismatchWarning = document.getElementById('wa-mismatch-warning');
        let pollTimer = null;

        function scheduleNextPoll(ms) {
            if (pollTimer) {
                clearTimeout(pollTimer);
            }
            pollTimer = setTimeout(window.refreshLocalWaStatus, ms);
        }

        window.refreshLocalWaStatus = async function () {
            try {
                const res = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                const data = await res.json();

                if (!data.reachable) {
                    badge.className = 'mt-0.5 inline-flex items-center rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white shrink-0';
                    badge.textContent = 'Gateway Offline';
                    desc.textContent = 'Server WhatsApp Web lokal belum aktif (127.0.0.1:3001). Jalankan perintah: node whatsapp-gateway/server.js';
                    qrContainer.classList.add('hidden');
                    logoutForm.classList.add('hidden');
                    mismatchWarning.classList.add('hidden');
                    scheduleNextPoll(5000);
                    return;
                }

                if (data.connected) {
                    badge.className = 'mt-0.5 inline-flex items-center rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white shrink-0';
                    badge.textContent = 'Terhubung Permanen';
                    const activeNumber = data.phone || expectedSender;
                    const activeName = data.name ? ' (' + data.name + ')' : '';
                    desc.textContent = 'Terhubung ke WhatsApp ' + activeNumber + activeName + '. Tautan tersimpan permanen — pengingat otomatis terkirim 1x pada jam 08:00 WIB di hari jadwal ke kedua nomor selama tidak menekan "Putuskan Sesi".';
                    qrContainer.classList.add('hidden');
                    logoutForm.classList.remove('hidden');

                    if (data.senderMismatch) {
                        mismatchWarning.textContent = 'Perhatian: Akun yang terpindai adalah ' + activeNumber + ', berbeda dengan nomor Unit BK yang ditargetkan (' + expectedSender + '). Putuskan sesi jika ingin menautkan ulang nomor ' + expectedSender + '.';
                        mismatchWarning.classList.remove('hidden');
                    } else {
                        mismatchWarning.classList.add('hidden');
                    }
                    scheduleNextPoll(15000);
                    return;
                }

                if (data.status === 'qr' && data.qrDataUrl) {
                    badge.className = 'mt-0.5 inline-flex items-center rounded-lg bg-sky-600 px-2.5 py-1 text-[11px] font-bold text-white shrink-0';
                    badge.textContent = 'Scan QR Code';
                    desc.textContent = 'Silakan scan QR Code di bawah menggunakan aplikasi WhatsApp nomor ' + expectedSender + '.';
                    qrImage.src = data.qrDataUrl;
                    qrContainer.classList.remove('hidden');
                    logoutForm.classList.add('hidden');
                    mismatchWarning.classList.add('hidden');
                    scheduleNextPoll(3000);
                    return;
                }

                badge.className = 'mt-0.5 inline-flex items-center rounded-lg bg-amber-500 px-2.5 py-1 text-[11px] font-bold text-white shrink-0';
                badge.textContent = data.status === 'disconnected' ? 'Terputus Sementara' : 'Menghubungkan...';
                desc.textContent = data.lastError || 'Menghubungkan ke server WhatsApp Web memakai tautan tersimpan...';
                qrContainer.classList.add('hidden');
                logoutForm.classList.toggle('hidden', data.status !== 'disconnected');
                mismatchWarning.classList.add('hidden');
                scheduleNextPoll(2500);
            } catch (err) {
                badge.className = 'mt-0.5 inline-flex items-center rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white shrink-0';
                badge.textContent = 'Gagal Cek';
                desc.textContent = 'Tidak dapat memeriksa status WhatsApp lokal.';
                scheduleNextPoll(5000);
            }
        };

        document.addEventListener('DOMContentLoaded', window.refreshLocalWaStatus);
    })();
    @endif
</script>
@endsection
