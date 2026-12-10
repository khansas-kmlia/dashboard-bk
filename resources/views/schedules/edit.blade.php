@extends('layouts.app')

@section('page_title', 'Edit Jadwal Konseling')
@section('page_subtitle', 'Perbarui data jadwal sesi konseling untuk ' . $schedule->name)

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('schedules.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700">
            <span>&larr; Kembali ke Catat Jadwal</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="pb-4 border-b border-slate-100">
            <h1 class="text-lg font-extrabold text-slate-900">Edit Jadwal Konseling</h1>
            <p class="text-xs text-slate-500 mt-0.5">Ubah nama, nomor telepon, Hari/Tanggal, waktu, tempat ruang konseling, atau nama konselor</p>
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

        <form action="{{ route('schedules.update', $schedule) }}" method="POST" class="mt-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            @method('PUT')

            <div class="md:col-span-6">
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       list="schedule-edit-identity-names"
                       required
                       value="{{ old('name', $schedule->name) }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <datalist id="schedule-edit-identity-names">
                    @foreach ($identityNames as $identityName)
                        <option value="{{ $identityName }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div class="md:col-span-6">
                <label for="phone_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor Telepon Peserta <span class="text-rose-500">*</span>
                </label>
                <input type="tel"
                       name="phone_number"
                       id="phone_number"
                       required
                       value="{{ old('phone_number', $schedule->phone_number) }}"
                       placeholder="Contoh: 081234567890"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-6">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="schedule_date" class="block text-xs font-bold text-slate-700">
                        Hari/Tanggal <span class="text-rose-500">*</span>
                    </label>
                    <span id="schedule-edit-day-preview" class="text-[11px] font-semibold text-sky-700"></span>
                </div>
                <input type="date"
                       name="schedule_date"
                       id="schedule_date"
                       required
                       value="{{ old('schedule_date', $schedule->schedule_date?->toDateString()) }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-6">
                <label for="schedule_time" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Waktu (WIB) <span class="text-rose-500">*</span>
                </label>
                <input type="time"
                       name="schedule_time"
                       id="schedule_time"
                       required
                       value="{{ old('schedule_time', $schedule->schedule_time) }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-12">
                <label for="location" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Tempat <span class="text-rose-500">*</span>
                </label>
                <select name="location"
                        id="location"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach ($locationOptions as $room)
                        <option value="{{ $room }}" @selected(old('location', $schedule->location) === $room)>{{ $room }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-6">
                <label for="counselor_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Konselor (Psikolog) <span class="text-rose-500">*</span>
                </label>
                <select name="counselor_name"
                        id="counselor_name"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach ($psychologists as $psychologist)
                        <option value="{{ $psychologist->name }}" @selected(old('counselor_name', $schedule->counselor_name) === $psychologist->name)>
                            {{ $psychologist->name }} ({{ $psychologist->status }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-6">
                <label for="counselor_phone_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor Telepon Psikolog <span class="text-rose-500">*</span>
                </label>
                <input type="tel"
                       name="counselor_phone_number"
                       id="counselor_phone_number"
                       required
                       value="{{ old('counselor_phone_number', $schedule->counselor_phone_number) }}"
                       placeholder="Contoh: 081234567890"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-12 flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('schedules.index') }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const dateInput = document.getElementById('schedule_date');
        const preview = document.getElementById('schedule-edit-day-preview');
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
    })();
</script>
@endsection
