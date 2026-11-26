@extends('layouts.app')

@section('page_title', 'Edit Data Identitas')
@section('page_subtitle', 'Perbarui data diri, identitas keluarga (Ayah & Ibu), urutan saudara, dan riwayat pendidikan — ' . $identity->full_name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('bk.identitas.show', $identity) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700 mb-1">
                <span>&larr; Kembali ke Detail Identitas</span>
            </a>
            <h1 class="text-xl font-extrabold text-slate-900">Edit Identitas: {{ $identity->full_name }}</h1>
        </div>
    </div>

    <form action="{{ route('bk.identitas.update', $identity) }}" method="POST">
        @csrf
        @method('PUT')
        @include('bk._identitas_form', ['identity' => $identity])
    </form>
</div>
@endsection

