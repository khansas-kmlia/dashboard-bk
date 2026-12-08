@extends('layouts.app')

@section('page_title', 'Identitas')
@section('page_subtitle', 'Pencatatan dan direktori biodata lengkap: Data Diri, Identitas Keluarga (Ayah & Ibu), Urutan Saudara, Riwayat Pendidikan, dan Riwayat Kesehatan')

@section('content')
<div class="space-y-6 no-print">
    <!-- Header Intro Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Formulir Pencatatan Identitas Lengkap</h1>
            <p class="text-xs text-slate-500 mt-0.5">Terdiri dari 5 segmen terstruktur: Data Diri, Identitas Keluarga (Ayah &amp; Ibu), Urutan Saudara, Riwayat Pendidikan, dan Riwayat Kesehatan Fisik &amp; Psikologis</p>
        </div>
        <span class="rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 self-start sm:self-auto">
            Akses: {{ auth()->user()->role->label() }}
        </span>
    </div>

    <!-- Form Pencatatan Identitas 4 Segmen -->
    <form action="{{ route('bk.identitas.store') }}" method="POST">
        @csrf
        @include('bk._identitas_form')
    </form>

    @include('bk._export_import_panel', [
        'allowAccess' => auth()->user()?->canAccessIdentitas(),
        'badgeLabel' => 'Super Admin, Psikolog & Staff',
        'title' => 'Export & Import Excel Data Identitas',
        'description' => 'Unduh seluruh data identitas ke file Microsoft Excel (.xlsx) atau impor data identitas secara massal menggunakan file Excel (.xlsx).',
        'columnHint' => 'File hasil Export Excel dan Template Excel (.xlsx) dapat langsung diisi atau diperbarui lalu diimpor kembali (kolom wajib: Nama Lengkap, Jenis Kelamin).',
        'exportUrl' => route('bk.identitas.export', array_filter([
            'search' => $search,
            'prodi' => $prodiFilter,
            'tingkat' => $tingkatFilter,
        ])),
        'exportLabel' => 'Export Identitas (Excel)',
        'templateUrl' => route('bk.identitas.template'),
        'importUrl' => route('bk.identitas.import'),
        'importLabel' => 'Import Excel',
    ])

    <!-- Direktori Identitas Terdaftar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-50/50">
            <div>
                <h3 class="text-base font-bold text-slate-900">Direktori Identitas Terdaftar</h3>
                <p class="text-xs text-slate-500">Menampilkan {{ $records->total() }} data identitas lengkap yang tercatat di sistem C-AJI</p>
            </div>

            <form action="{{ route('bk.identitas') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / nama cover / WA / email..."
                       class="rounded-xl border border-slate-300 bg-white px-3.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                <select name="prodi" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                    <option value="">Semua Prodi</option>
                    @foreach (\App\Models\ProdiItem::names() as $prodiOption)
                        <option value="{{ $prodiOption }}" @selected($prodiFilter === $prodiOption)>{{ $prodiOption }}</option>
                    @endforeach
                </select>
                <select name="tingkat" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                    <option value="">Semua Tingkat</option>
                    @foreach (\App\Models\Identity::TINGKAT_OPTIONS as $tingkatOption)
                        <option value="{{ $tingkatOption }}" @selected($tingkatFilter === $tingkatOption)>{{ $tingkatOption }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-sky-500 cursor-pointer">
                    Cari
                </button>
                @if ($search !== '' || $prodiFilter !== '' || $tingkatFilter !== '')
                    <a href="{{ route('bk.identitas') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if ($records->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                Belum ada data identitas yang sesuai filter pencarian.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3.5 pl-6 pr-3">Nama Lengkap & Cover</th>
                            <th class="px-3 py-3.5">TTL, Agama & Suku</th>
                            <th class="px-3 py-3.5">Prodi & Tingkat</th>
                            <th class="px-3 py-3.5">Kontak WA & Email</th>
                            <th class="px-3 py-3.5">Keluarga & Pendidikan</th>
                            <th class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white align-top">
                        @foreach ($records as $record)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 pl-6 pr-3 whitespace-nowrap">
                                    <a href="{{ route('bk.identitas.show', $record) }}" class="font-bold text-sm text-slate-900 hover:text-sky-600 block">
                                        {{ $record->full_name }}
                                    </a>
                                    <span class="text-slate-500 block">
                                        Cover: <strong class="text-slate-700">{{ $record->cover_name ?: '-' }}</strong> &bull; {{ $record->gender }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-slate-600">
                                    <span class="block font-medium text-slate-800">
                                        {{ $record->birth_place ?: '-' }}{{ $record->birth_date ? ', ' . $record->birth_date->locale('id')->translatedFormat('d M Y') : '' }}
                                    </span>
                                    <span class="block text-[11px] text-slate-500">
                                        {{ $record->religion ?: '-' }} &bull; Suku {{ $record->ethnicity ?: '-' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    @if ($record->prodi || $record->tingkat)
                                        <span class="inline-flex items-center rounded-md bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-600/20">
                                            {{ $record->prodi ?: '-' }} {{ $record->tingkat ? '• ' . $record->tingkat : '' }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-slate-600">
                                    <span class="block font-medium text-slate-800">WA: {{ $record->whatsapp_number ?: '-' }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ $record->email ?: '-' }}</span>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-slate-600">
                                    <span class="block">Ayah: <strong class="text-slate-800">{{ $record->father_name ?: '-' }}</strong></span>
                                    <span class="block">Ibu: <strong class="text-slate-800">{{ $record->mother_name ?: '-' }}</strong></span>
                                    <span class="block text-[11px] text-sky-700 mt-0.5">
                                        {{ $record->child_order ? "Anak ke-{$record->child_order} dari " . ($record->total_siblings ?: '?') . " bersaudara" : 'Urutan anak belum diisi' }}
                                        &bull; {{ count($record->educations ?? []) }} Riwayat Pendidikan
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('bk.identitas.show', $record) }}"
                                           class="rounded-lg bg-sky-50 px-2.5 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-600 hover:text-white transition-colors">
                                            Detail
                                        </a>
                                        <button type="button"
                                                onclick="cetakIdentitasDirektori({{ $record->id }})"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                                            Cetak
                                        </button>
                                        <a href="{{ route('bk.identitas.download', $record) }}"
                                           class="rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-600 hover:text-white transition-colors">
                                            PDF
                                        </a>
                                        <a href="{{ route('bk.identitas.edit', $record) }}"
                                           class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition-colors">
                                            Edit
                                        </a>
                                        <form action="{{ route('bk.identitas.destroy', $record) }}" method="POST" class="inline"
                                              data-confirm-name="{{ $record->full_name }}"
                                              onsubmit="return confirm('Hapus data identitas ' + this.dataset.confirmName + '?');">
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

            @if ($records->hasPages())
                <div class="px-6 py-4 border-t border-slate-200">
                    {{ $records->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

@include('bk._official_identity_sheet_styles')
<div id="directory-print-target" class="print-only"></div>

@foreach ($records as $record)
    <template id="identity-sheet-tpl-{{ $record->id }}">
        @include('bk._official_identity_sheet', [
            'identity' => $record,
            'nit' => $nitMap[$record->id] ?? null,
        ])
    </template>
@endforeach

<script>
    function cetakIdentitasDirektori(identityId) {
        const template = document.getElementById('identity-sheet-tpl-' + identityId);
        const target = document.getElementById('directory-print-target');
        if (!template || !target) {
            return;
        }

        target.innerHTML = '';
        target.appendChild(template.content.cloneNode(true));
        window.print();
    }

    window.addEventListener('afterprint', function () {
        const target = document.getElementById('directory-print-target');
        if (target) {
            target.innerHTML = '';
        }
    });
</script>
@endsection
