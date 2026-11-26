@extends('layouts.app')

@section('page_title', 'Master Pilihan Prodi')
@section('page_subtitle', 'Khusus Super Admin: Kelola daftar pilihan Prodi yang tampil di halaman Identitas, Pencatatan Kasus, dan Filter Pencarian')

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
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Pilihan Prodi</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $prodiItems->count() }} <span class="text-sm font-semibold text-slate-500">Prodi</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Tercatat di Identitas</span>
                <p class="text-3xl font-extrabold text-sky-600 mt-1">{{ array_sum($identityCounts) }} <span class="text-sm font-semibold text-slate-500">Data</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Tercatat di Kasus BK</span>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1">{{ array_sum($caseCounts) }} <span class="text-sm font-semibold text-slate-500">Kasus</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </div>
    </div>

    <!-- Form Tambah Prodi Baru -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Tambah Pilihan Prodi Baru</h2>
                <p class="text-xs text-slate-500">Pilihan yang ditambahkan akan langsung muncul di dropdown Prodi pada halaman Identitas, Konseling, dan Filter</p>
            </div>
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

        <form action="{{ route('prodi.store') }}" method="POST" class="mt-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="md:col-span-4">
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Pilihan Prodi <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       required
                       value="{{ old('name') }}"
                       placeholder="Contoh: Sandi / Pegawai / Agen"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-6">
                <label for="description" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Keterangan / Deskripsi Singkat
                </label>
                <input type="text"
                       name="description"
                       id="description"
                       value="{{ old('description') }}"
                       placeholder="Keterangan singkat program studi atau golongan..."
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <span>+ Tambah Prodi</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar & Edit Prodi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h3 class="text-base font-bold text-slate-900">Daftar Pilihan Prodi Aktif</h3>
            <p class="text-xs text-slate-500">Ubah nama pilihan Prodi atau keterangannya secara langsung pada baris tabel di bawah (otomatis tersinkron ke data Identitas & Kasus)</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3.5 pl-6 pr-3">No</th>
                        <th class="px-3 py-3.5">Nama Pilihan Prodi</th>
                        <th class="px-3 py-3.5">Keterangan / Deskripsi</th>
                        <th class="px-3 py-3.5 text-center">Penggunaan Data</th>
                        <th class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white align-middle">
                    @foreach ($prodiItems as $item)
                        @php
                            $idCount = (int) ($identityCounts[$item->name] ?? 0);
                            $caseCount = (int) ($caseCounts[$item->name] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 pl-6 pr-3 font-bold text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3.5">
                                <input type="text"
                                       name="name"
                                       form="update-prodi-{{ $item->id }}"
                                       value="{{ $item->name }}"
                                       required
                                       class="w-full min-w-[180px] rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-900 focus:border-sky-500 focus:outline-none">
                            </td>
                            <td class="px-3 py-3.5">
                                <input type="text"
                                       name="description"
                                       form="update-prodi-{{ $item->id }}"
                                       value="{{ $item->description }}"
                                       placeholder="Keterangan prodi..."
                                       class="w-full min-w-[240px] rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-700 focus:border-sky-500 focus:outline-none">
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('bk.identitas', ['prodi' => $item->name]) }}"
                                       class="inline-flex items-center rounded-full bg-sky-50 hover:bg-sky-100 px-2.5 py-1 text-[11px] font-bold text-sky-700 transition-colors">
                                        {{ $idCount }} Identitas
                                    </a>
                                    <a href="{{ route('bk.index', ['class' => $item->name]) }}"
                                       class="inline-flex items-center rounded-full bg-slate-100 hover:bg-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition-colors">
                                        {{ $caseCount }} Kasus
                                    </a>
                                </div>
                            </td>
                            <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form id="update-prodi-{{ $item->id }}"
                                          action="{{ route('prodi.update', $item) }}"
                                          method="POST"
                                          class="inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit"
                                                class="rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-600 hover:text-white transition-colors cursor-pointer">
                                            Simpan
                                        </button>
                                    </form>

                                    <form action="{{ route('prodi.destroy', $item) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Hapus pilihan Prodi {{ $item->name }}?');">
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
