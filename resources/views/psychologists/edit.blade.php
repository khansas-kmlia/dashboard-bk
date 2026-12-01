@extends('layouts.app')

@section('page_title', 'Edit Pilihan Psikolog')
@section('page_subtitle', 'Khusus Super Admin: Perbarui nama psikolog — ' . $psychologist->name)

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('psychologists.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700 mb-1">
            <span>&larr; Kembali ke Pilihan Psikolog</span>
        </a>
        <h1 class="text-xl font-extrabold text-slate-900">Edit Data Psikolog</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('psychologists.update', $psychologist) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Psikolog (beserta gelar) <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       required
                       value="{{ old('name', $psychologist->name) }}"
                       placeholder="Contoh: Bella Kissela, M. Psi., Psikolog."
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <p class="text-[11px] text-slate-500 mt-1">
                    Perubahan nama akan otomatis disinkronkan ke seluruh data konseling terkait.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Status <span class="text-rose-500">*</span>
                    </label>
                    <select name="status"
                            id="status"
                            required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                        @php($currentStatus = old('status', $psychologist->status ?: 'Psikolog'))
                        @foreach (($statusOptions ?? ['Psikolog', 'Asisten Psikolog']) as $statusOption)
                            <option value="{{ $statusOption }}" @selected($currentStatus === $statusOption)>{{ $statusOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Spesialisasi / Jabatan <span class="text-rose-500">*</span>
                    </label>
                    <select name="description"
                            id="description"
                            required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                        @php($currentSpec = old('description', $psychologist->description ?: 'Psikolog'))
                        @foreach (($specializationOptions ?? ['Psikolog', 'Asisten Psikolog']) as $specOption)
                            <option value="{{ $specOption }}" @selected($currentSpec === $specOption)>{{ $specOption }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('psychologists.index') }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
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
@endsection
