@extends('layouts.app')

@section('page_title', 'Master Pilihan Psikolog')
@section('page_subtitle', 'Khusus Super Admin: Kelola daftar psikolog dan asisten psikolog berdasarkan status pada formulir pencatatan konseling')

@section('content')
<div class="w-full space-y-6">
    @if (session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm font-medium text-rose-800 flex items-center gap-3">
            <span class="w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-bold flex items-center justify-center shrink-0">!</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Psikolog</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $totalPsikolog }} <span class="text-sm font-semibold text-slate-500">Personil</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-600">Total Asisten Psikolog</span>
                <p class="text-3xl font-extrabold text-cyan-700 mt-1">{{ $totalAsisten }} <span class="text-sm font-semibold text-slate-500">Personil</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Total Personil Terdaftar</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $allCount }} <span class="text-sm font-semibold text-slate-500">Aktif</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </div>
    </div>

    <!-- Form Tambah Psikolog / Asisten Psikolog -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="pb-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Tambah Pilihan Psikolog / Asisten Psikolog Baru</h2>
            <p class="text-xs text-slate-500">Pilih status sebagai <strong class="text-slate-700">Psikolog</strong> atau <strong class="text-slate-700">Asisten Psikolog</strong>; pilihan akan otomatis muncul pada dropdown sesuai bagian Konselor</p>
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

        <form action="{{ route('psychologists.store') }}" method="POST" class="mt-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="md:col-span-4">
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Lengkap & Gelar <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       required
                       value="{{ old('name') }}"
                       placeholder="Contoh: Dr. Maya Puspita, M.Psi."
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-3">
                <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Status <span class="text-rose-500">*</span>
                </label>
                <select name="status"
                        id="status"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}" @selected(old('status', 'Psikolog') === $statusOption)>
                            {{ $statusOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label for="description" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Spesialisasi / Keterangan
                </label>
                <input type="text"
                       name="description"
                       id="description"
                       value="{{ old('description') }}"
                       placeholder="Contoh: Psikolog Klinis / Asesmen"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <span>+ Simpan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar & Edit Psikolog + Asisten Psikolog -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Psikolog & Asisten Psikolog</h3>
                <p class="text-xs text-slate-500">Perubahan nama atau status akan langsung menyesuaikan pilihan pada formulir konseling</p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('psychologists.index') }}"
                   class="rounded-xl px-3 py-1.5 text-xs font-bold transition-colors {{ $selectedStatus === '' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                    Semua ({{ $allCount }})
                </a>
                <a href="{{ route('psychologists.index', ['status' => 'Psikolog']) }}"
                   class="rounded-xl px-3 py-1.5 text-xs font-bold transition-colors {{ $selectedStatus === 'Psikolog' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                    Psikolog ({{ $totalPsikolog }})
                </a>
                <a href="{{ route('psychologists.index', ['status' => 'Asisten Psikolog']) }}"
                   class="rounded-xl px-3 py-1.5 text-xs font-bold transition-colors {{ $selectedStatus === 'Asisten Psikolog' ? 'bg-cyan-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                    Asisten Psikolog ({{ $totalAsisten }})
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3.5 pl-6 pr-3">No</th>
                        <th class="px-3 py-3.5">Nama</th>
                        <th class="px-3 py-3.5">Status</th>
                        <th class="px-3 py-3.5">Spesialisasi / Keterangan</th>
                        <th class="px-3 py-3.5 text-center">Jumlah Kasus</th>
                        <th class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white align-middle">
                    @foreach ($psychologists as $psychologist)
                        @php
                            $count = (int) ($caseCounts[$psychologist->name] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 pl-6 pr-3 font-bold text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3.5 font-bold text-slate-900">
                                {{ $psychologist->name }}
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 ring-inset {{ $psychologist->badgeClasses() }}">
                                    {{ $psychologist->status }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-slate-600">
                                {{ $psychologist->description ?: '-' }}
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                                    {{ $count }} Kasus
                                </span>
                            </td>
                            <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('psychologists.edit', $psychologist) }}"
                                       class="rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-600 hover:text-white transition-colors">
                                        Edit
                                    </a>

                                    <form action="{{ route('psychologists.destroy', $psychologist) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Hapus {{ $psychologist->status }} {{ $psychologist->name }}?');">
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
    </div>
</div>
@endsection
