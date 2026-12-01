@extends('layouts.app')

@section('page_title', 'Edit Kategori Case / Masalah BK')
@section('page_subtitle', 'Perbarui nama kategori, warna label, atau deskripsi — ' . $category->name)

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('categories.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700 mb-1">
            <span>&larr; Kembali ke Kelola Kategori Case</span>
        </a>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-extrabold text-slate-900">Edit Kategori Case</h1>
            <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $category->badgeClasses() }}">
                <span class="w-2 h-2 rounded-full {{ $category->barColorClass() }}"></span>
                <span>{{ $category->name }}</span>
            </span>
        </div>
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

        <form action="{{ route('categories.update', $category) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Kategori Case <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       required
                       value="{{ old('name', $category->name) }}"
                       placeholder="Contoh: Kesehatan Mental & Emosi"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                <p class="text-[11px] text-slate-500 mt-1">
                    Perubahan nama kategori akan otomatis disinkronkan ke seluruh data kasus terkait.
                </p>
            </div>

            <div>
                <label for="color" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Warna Label &amp; Grafik <span class="text-rose-500">*</span>
                </label>
                <select name="color"
                        id="color"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @php($currentColor = old('color', $category->color))
                    @foreach ($colorThemes as $colorKey => $theme)
                        <option value="{{ $colorKey }}" @selected($currentColor === $colorKey)>{{ $theme['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="description" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Deskripsi / Cakupan Masalah
                </label>
                <input type="text"
                       name="description"
                       id="description"
                       value="{{ old('description', $category->description) }}"
                       placeholder="Keterangan singkat cakupan kategori..."
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('categories.index') }}"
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
