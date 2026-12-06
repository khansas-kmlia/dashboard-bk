@extends('layouts.app')

@section('page_title', 'Pilihan Psikolog')
@section('page_subtitle', 'Khusus Super Admin: Kelola daftar psikolog beserta pilihan status dan spesialisasi/jabatan Psikolog atau Asisten Psikolog')

@section('content')
<div class="w-full space-y-6">
    @if (session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm font-medium text-rose-800 flex items-center gap-3">
            <span class="w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-bold flex items-center justify-center shrink-0">!</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Psikolog Terdaftar</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $psychologists->count() }} <span class="text-sm font-semibold text-slate-500">Psikolog</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Psikolog Aktif Bertugas</span>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1">{{ count(array_filter($caseCounts, fn ($c) => $c > 0)) }} <span class="text-sm font-semibold text-slate-500">Personil</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </div>
    </div>

    <!-- Form Tambah Psikolog -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="pb-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Tambah Pilihan Psikolog Baru</h2>
            <p class="text-xs text-slate-500">Pilih status dan spesialisasi/jabatan sebagai <strong>Psikolog</strong> atau <strong>Asisten Psikolog</strong>.</p>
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
            <div class="md:col-span-5">
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Psikolog (beserta gelar) <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       required
                       value="{{ old('name') }}"
                       placeholder="Contoh: Bella Kissela, M. Psi., Psikolog."
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-2">
                <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Status <span class="text-rose-500">*</span>
                </label>
                <select name="status"
                        id="status"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach (($statusOptions ?? ['Psikolog', 'Asisten Psikolog']) as $statusOption)
                        <option value="{{ $statusOption }}" @selected(old('status', 'Psikolog') === $statusOption)>{{ $statusOption }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label for="description" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Spesialisasi / Jabatan <span class="text-rose-500">*</span>
                </label>
                <select name="description"
                        id="description"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach (($specializationOptions ?? ['Psikolog', 'Asisten Psikolog']) as $specOption)
                        <option value="{{ $specOption }}" @selected(old('description', 'Psikolog') === $specOption)>{{ $specOption }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <span>+ Tambah Psikolog</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar & Edit Psikolog -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h3 class="text-base font-bold text-slate-900">Daftar Psikolog Aktif</h3>
            <p class="text-xs text-slate-500">Data ini muncul pada Pilihan Psikolog dan Pilihan Asisten Psikolog di formulir pencatatan konseling</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3.5 pl-6 pr-3">No</th>
                        <th class="px-3 py-3.5">Nama Psikolog</th>
                        <th class="px-3 py-3.5">Status</th>
                        <th class="px-3 py-3.5">Spesialisasi / Jabatan</th>
                        <th class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white align-middle">
                    @foreach ($psychologists as $psychologist)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 pl-6 pr-3 font-bold text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3.5 font-bold text-slate-900">
                                {{ $psychologist->name }}
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                @php
                                    $rowStatus = $psychologist->status ?: 'Psikolog';
                                    $isAssistantStatus = $rowStatus === \App\Models\PsychologistItem::STATUS_ASISTEN_PSIKOLOG;
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 ring-inset {{ $isAssistantStatus ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-sky-50 text-sky-700 ring-sky-200' }}">
                                    {{ $rowStatus }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-slate-700 font-medium">
                                {{ $psychologist->description ?: 'Psikolog' }}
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
                                          data-confirm-name="{{ $psychologist->name }}"
                                          onsubmit="return confirm('Hapus psikolog ' + this.dataset.confirmName + '?');">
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
