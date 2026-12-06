@extends('layouts.app')

@section('page_title', 'Status Penanganan')
@section('page_subtitle', 'Khusus Super Admin: Kelola daftar status penanganan kasus BK pada form pencatatan, filter rekap, dan laporan')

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
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Status Penanganan</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $statuses->count() }} <span class="text-sm font-semibold text-slate-500">Status</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Status Terpakai</span>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1">{{ count(array_filter($caseCounts, fn ($c) => $c > 0)) }} <span class="text-sm font-semibold text-slate-500">Aktif</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Total Kasus Tercatat</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ array_sum($caseCounts) }} <span class="text-sm font-semibold text-slate-500">Kasus</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                </svg>
            </span>
        </div>
    </div>

    <!-- Form Tambah Status Penanganan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="pb-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Tambah Status Penanganan Baru</h2>
            <p class="text-xs text-slate-500">Status baru akan otomatis muncul pada formulir pencatatan konseling dan filter halaman rekap kasus</p>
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

        <form action="{{ route('statuses.store') }}" method="POST" class="mt-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="md:col-span-4">
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Status Penanganan <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       required
                       value="{{ old('name') }}"
                       placeholder="Contoh: Rujukan Psikiater"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-3">
                <label for="color" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Warna Badge <span class="text-rose-500">*</span>
                </label>
                <select name="color"
                        id="color"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach ($colorThemes as $colorKey => $theme)
                        <option value="{{ $colorKey }}" @selected(old('color') === $colorKey)>{{ $theme['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label for="description" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Deskripsi / Keterangan
                </label>
                <input type="text"
                       name="description"
                       id="description"
                       value="{{ old('description') }}"
                       placeholder="Keterangan singkat status..."
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <span>+ Tambah Status</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar & Edit Status Penanganan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h3 class="text-base font-bold text-slate-900">Daftar Status Penanganan Aktif</h3>
            <p class="text-xs text-slate-500">Ubah nama status, warna label, atau keterangan langsung pada baris tabel (tersinkron otomatis ke seluruh kasus)</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3.5 pl-6 pr-3">Pratinjau Badge</th>
                        <th class="px-3 py-3.5">Nama Status</th>
                        <th class="px-3 py-3.5">Warna Label</th>
                        <th class="px-3 py-3.5">Deskripsi Singkat</th>
                        <th class="px-3 py-3.5 text-center">Jumlah Kasus</th>
                        <th class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white align-middle">
                    @foreach ($statuses as $statusItem)
                        @php
                            $count = (int) ($caseCounts[$statusItem->name] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 pl-6 pr-3 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusItem->badgeClasses() }}">
                                    {{ $statusItem->name }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5">
                                <input type="text"
                                       name="name"
                                       form="update-status-{{ $statusItem->id }}"
                                       value="{{ $statusItem->name }}"
                                       required
                                       class="w-full min-w-[170px] rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-900 focus:border-sky-500 focus:outline-none">
                            </td>
                            <td class="px-3 py-3.5">
                                <select name="color"
                                        form="update-status-{{ $statusItem->id }}"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:border-sky-500 focus:outline-none">
                                    @foreach ($colorThemes as $colorKey => $theme)
                                        <option value="{{ $colorKey }}" @selected($statusItem->color === $colorKey)>{{ $theme['label'] }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-3.5">
                                <input type="text"
                                       name="description"
                                       form="update-status-{{ $statusItem->id }}"
                                       value="{{ $statusItem->description }}"
                                       placeholder="Deskripsi status..."
                                       class="w-full min-w-[210px] rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-700 focus:border-sky-500 focus:outline-none">
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                <a href="{{ route('bk.index', ['status' => $statusItem->name]) }}"
                                   class="inline-flex items-center gap-1 rounded-full bg-slate-100 hover:bg-sky-50 px-3 py-1 text-xs font-bold text-slate-700 hover:text-sky-700 transition-colors">
                                    <span>{{ $count }} Kasus</span>
                                </a>
                            </td>
                            <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form id="update-status-{{ $statusItem->id }}"
                                          action="{{ route('statuses.update', $statusItem) }}"
                                          method="POST"
                                          class="inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit"
                                                class="rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-600 hover:text-white transition-colors cursor-pointer">
                                            Simpan
                                        </button>
                                    </form>

                                    <form action="{{ route('statuses.destroy', $statusItem) }}"
                                          method="POST"
                                          class="inline"
                                          data-confirm-name="{{ $statusItem->name }}"
                                          onsubmit="return confirm('Hapus status ' + this.dataset.confirmName + '?');">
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
