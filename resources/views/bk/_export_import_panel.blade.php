@if ($allowAccess ?? auth()->user()?->canManageUsers())
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 no-print">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-2">
                    <span class="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-sky-700 ring-1 ring-inset ring-sky-600/20">
                        {{ $badgeLabel ?? 'Khusus Super Admin' }}
                    </span>
                    <h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>
                </div>
                <p class="text-xs text-slate-500">{{ $description }}</p>
                @if (! empty($columnHint))
                    <p class="text-[11px] text-slate-400">{{ $columnHint }}</p>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5 shrink-0">
                <a href="{{ $exportUrl }}"
                   class="h-9 inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 text-xs font-bold text-emerald-700 hover:bg-emerald-600 hover:text-white transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>{{ $exportLabel }}</span>
                </a>

                <a href="{{ $templateUrl }}"
                   class="h-9 inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                    <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <span>Template Excel</span>
                </a>

                <form action="{{ $importUrl }}"
                      method="POST"
                      enctype="multipart/form-data"
                      class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50/80 p-1">
                    @csrf
                    <input type="file"
                           name="import_file"
                           accept=".xlsx"
                           required
                           aria-label="Pilih file Excel (.xlsx) untuk diimpor"
                           class="block max-w-[220px] text-xs text-slate-600 file:mr-2.5 file:rounded-lg file:border-0 file:bg-white file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
                    <button type="submit"
                            class="h-8 inline-flex items-center justify-center gap-1.5 rounded-lg bg-sky-600 px-3.5 text-xs font-bold text-white hover:bg-sky-500 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>{{ $importLabel }}</span>
                    </button>
                </form>
            </div>
        </div>

        @if ($errors->has('import_file'))
            <div class="mt-3 rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs font-medium text-rose-800">
                {{ $errors->first('import_file') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mt-3 rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs font-medium text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        @if (session('import_warnings'))
            <div class="mt-3 rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                <p class="font-bold mb-1">Sebagian baris dilewati saat impor:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach (session('import_warnings') as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
