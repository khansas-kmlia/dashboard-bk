@php
    $isEdit = isset($record);
    $identityList = $identities ?? \App\Models\Identity::query()->orderBy('full_name')->get();

    $selectedIdentityId = old('identity_id', $record->identity_id ?? null);
    if (! $selectedIdentityId && $isEdit && ! empty($record->student_name)) {
        $matched = $identityList->first(fn ($item): bool => strcasecmp($item->full_name, $record->student_name) === 0);
        if ($matched) {
            $selectedIdentityId = $matched->id;
        }
    }
    $selectedIdentity = $selectedIdentityId ? $identityList->firstWhere('id', (int) $selectedIdentityId) : null;
    $hasLegacySnapshot = $isEdit && ! $selectedIdentity;

    $identityPayloadMap = $identityList->mapWithKeys(fn (\App\Models\Identity $item): array => [
        $item->id => [
            'id' => $item->id,
            'full_name' => $item->full_name,
            'cover_name' => $item->cover_name ?: '-',
            'ttl' => trim(($item->birth_place ?: '-') . ($item->birth_date ? ', ' . $item->birth_date->locale('id')->translatedFormat('d F Y') : '')),
            'gender' => $item->gender ?: '-',
            'prodi' => $item->prodi ?: '-',
            'tingkat' => $item->tingkat ?: '-',
            'whatsapp' => $item->whatsapp_number ?: '-',
            'email' => $item->email ?: '-',
            'parents' => trim(collect([$item->father_name, $item->mother_name])->filter()->implode(' & ')) ?: '-',
            'address' => $item->address ?: '-',
            'show_url' => route('bk.identitas.show', $item),
        ],
    ]);
@endphp

@if ($errors->any())
    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 mb-6">
        <div class="flex items-start gap-3">
            <div class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold">!</div>
            <div>
                <h3 class="text-sm font-bold text-rose-900">Mohon periksa kembali isian formulir Anda:</h3>
                <ul class="mt-1.5 list-disc list-inside text-xs text-rose-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif

<div class="space-y-6 w-full">
    <!-- Proportional Full-Width 2x2 Grid Layout -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-stretch">
        <!-- Card 1: Cari & Pilih Identitas Berdasarkan Nama Lengkap (Left Top - 6 cols) -->
        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-sky-600 text-white font-bold text-sm flex items-center justify-center shrink-0">1</span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Identitas</h2>
                            <p class="text-xs text-slate-500">Cari langsung berdasarkan Nama Lengkap dari data Identitas terdaftar</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">Bagian 1 / 7</span>
                </div>

                <div class="space-y-4 mt-5">
                    <!-- Search Input by Full Name -->
                    <div class="relative">
                        <label for="identity-search" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Cari Berdasarkan Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="search"
                                   id="identity-search"
                                   autocomplete="off"
                                   value="{{ $selectedIdentity->full_name ?? '' }}"
                                   placeholder="Ketik nama lengkap untuk mencari identitas..."
                                   class="w-full rounded-xl border border-slate-300 bg-white pl-10 pr-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </div>

                        <!-- Live Search Results Dropdown -->
                        <div id="identity-search-results"
                             class="hidden absolute z-20 mt-1.5 w-full max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg divide-y divide-slate-100">
                        </div>
                    </div>

                    <!-- Direct Select Dropdown synced with Search -->
                    <div>
                        <label for="identity_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pilih Identitas Terdaftar <span class="text-rose-500">*</span>
                        </label>
                        <select name="identity_id"
                                id="identity_id"
                                {{ $hasLegacySnapshot ? '' : 'required' }}
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            <option value="">-- Pilih Nama Lengkap Identitas --</option>
                            @foreach ($identityList as $item)
                                <option value="{{ $item->id }}" @selected((int) $selectedIdentityId === $item->id)>
                                    {{ $item->full_name }}{{ $item->prodi ? ' — ' . $item->prodi : '' }}{{ $item->tingkat ? ' (' . $item->tingkat . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Tidak perlu mengetik ulang data diri atau keluarga.</span>
                            <a href="{{ route('bk.identitas') }}" class="font-semibold text-sky-600 hover:text-sky-700">
                                + Catat Identitas Baru &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Preview Ringkasan Identitas Terpilih -->
                    <div id="identity-preview-card"
                         class="{{ ($selectedIdentity || $hasLegacySnapshot) ? '' : 'hidden' }} rounded-2xl border border-sky-200/80 bg-sky-50/50 p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-sky-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-700">Ringkasan Data Identitas Terpilih</span>
                            <a id="preview-detail-link"
                               href="{{ $selectedIdentity ? route('bk.identitas.show', $selectedIdentity) : '#' }}"
                               target="_blank"
                               class="{{ $selectedIdentity ? '' : 'hidden' }} text-[11px] font-semibold text-sky-600 hover:text-sky-700">
                                Lihat Biodata Lengkap &rarr;
                            </a>
                        </div>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2 text-xs">
                            <div>
                                <dt class="text-slate-500">Nama Lengkap</dt>
                                <dd id="preview-full-name" class="font-bold text-slate-900">{{ $selectedIdentity->full_name ?? ($record->student_name ?? '-') }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Nama Cover</dt>
                                <dd id="preview-cover-name" class="font-semibold text-slate-800">{{ $selectedIdentity->cover_name ?? ($record->student_id_number ?? '-') }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Prodi & Tingkat</dt>
                                <dd id="preview-prodi-tingkat" class="font-semibold text-slate-800">
                                    @if ($selectedIdentity)
                                        {{ $selectedIdentity->prodi ?: '-' }}{{ $selectedIdentity->tingkat ? ' • ' . $selectedIdentity->tingkat : '' }}
                                    @elseif ($hasLegacySnapshot)
                                        {{ $record->student_class ?: ($record->homeroom_teacher ?: '-') }}{{ $record->student_grade ? ' • ' . $record->student_grade : '' }}
                                    @else
                                        -
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Jenis Kelamin & TTL</dt>
                                <dd id="preview-gender-ttl" class="font-semibold text-slate-800">
                                    @if ($selectedIdentity)
                                        {{ $selectedIdentity->gender }}{{ $selectedIdentity->birth_place ? ' • ' . $selectedIdentity->birth_place : '' }}
                                    @elseif ($hasLegacySnapshot)
                                        {{ $record->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}
                                    @else
                                        -
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Kontak WA / Email</dt>
                                <dd id="preview-contact" class="font-semibold text-slate-800">
                                    @if ($selectedIdentity)
                                        {{ $selectedIdentity->whatsapp_number ?: '-' }}{{ $selectedIdentity->email ? ' • ' . $selectedIdentity->email : '' }}
                                    @else
                                        -
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Orang Tua (Ayah / Ibu)</dt>
                                <dd id="preview-parents" class="font-semibold text-slate-800">
                                    @if ($selectedIdentity)
                                        {{ collect([$selectedIdentity->father_name, $selectedIdentity->mother_name])->filter()->implode(' & ') ?: '-' }}
                                    @elseif ($hasLegacySnapshot)
                                        {{ $record->parent_contact ?: '-' }}
                                    @else
                                        -
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    @if ($hasLegacySnapshot)
                        <div id="legacy-identity-inputs">
                            <input type="hidden" name="student_name" value="{{ old('student_name', $record->student_name) }}">
                            <input type="hidden" name="student_id_number" value="{{ old('student_id_number', $record->student_id_number) }}">
                            <input type="hidden" name="homeroom_teacher" value="{{ old('homeroom_teacher', $record->homeroom_teacher) }}">
                            <input type="hidden" name="student_class" value="{{ old('student_class', $record->student_class) }}">
                            <input type="hidden" name="student_grade" value="{{ old('student_grade', $record->student_grade) }}">
                            <input type="hidden" name="gender" value="{{ old('gender', $record->gender) }}">
                            <input type="hidden" name="parent_contact" value="{{ old('parent_contact', $record->parent_contact) }}">
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Card 2: Konselor (Right Top - 6 cols) -->
        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-cyan-600 text-white font-bold text-sm flex items-center justify-center shrink-0">2</span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Konselor</h2>
                            <p class="text-xs text-slate-500">Tanggal konseling, pilihan psikolog, dan pilihan asisten psikolog</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-cyan-700 bg-cyan-50 px-2.5 py-1 rounded-lg">Bagian 2 / 7</span>
                </div>

                <div class="space-y-4 mt-5">
                    <div>
                        <label for="counseling_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Konseling <span class="text-rose-500">*</span>
                        </label>
                        <input type="date"
                               name="counseling_date"
                               id="counseling_date"
                               required
                               value="{{ old('counseling_date', isset($record) ? $record->counseling_date->format('Y-m-d') : now()->format('Y-m-d')) }}"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>

                    <div>
                        <label for="counselor_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pilihan Psikolog <span class="text-rose-500">*</span>
                        </label>
                        @php
                            $psychologistList = $psychologists ?? \App\Models\PsychologistItem::psychologistNames();
                            $selectedCounselor = old('counselor_name', $record->counselor_name ?? ($psychologistList[0] ?? ''));
                            if ($selectedCounselor !== '' && ! in_array($selectedCounselor, $psychologistList, true)) {
                                $psychologistList[] = $selectedCounselor;
                            }
                        @endphp
                        <select name="counselor_name"
                                id="counselor_name"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            <option value="" disabled {{ $selectedCounselor ? '' : 'selected' }}>-- Pilih Psikolog --</option>
                            @foreach ($psychologistList as $psychologistName)
                                <option value="{{ $psychologistName }}" @selected($selectedCounselor === $psychologistName)>
                                    {{ $psychologistName }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="assistant_psychologist_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pilihan Asisten Psikolog
                        </label>
                        @php
                            $assistantList = $assistantPsychologists ?? \App\Models\PsychologistItem::names();
                            $selectedAssistant = old('assistant_psychologist_name', $record->assistant_psychologist_name ?? '');
                            if ($selectedAssistant === $selectedCounselor) {
                                $selectedAssistant = '';
                            }
                            if ($selectedAssistant !== '' && ! in_array($selectedAssistant, $assistantList, true)) {
                                $assistantList[] = $selectedAssistant;
                            }
                        @endphp
                        <select name="assistant_psychologist_name"
                                id="assistant_psychologist_name"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            <option value="">-- Pilih Asisten Psikolog (Opsional) --</option>
                            @foreach ($assistantList as $assistantName)
                                @if ($assistantName !== $selectedCounselor)
                                    <option value="{{ $assistantName }}" @selected($selectedAssistant === $assistantName)>
                                        {{ $assistantName }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Diambil dari daftar Pilihan Psikolog (psikolog yang sudah dipilih di atas otomatis tidak muncul di sini).
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Masalah / Case (Left Mid - 6 cols) -->
        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-rose-600 text-white font-bold text-sm flex items-center justify-center shrink-0">3</span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Masalah / Case</h2>
                            <p class="text-xs text-slate-500">Kategori permasalahan, urgensi &amp; kronologi</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-rose-600 bg-rose-50 px-2.5 py-1 rounded-lg">Bagian 3 / 7</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-5">
                    <div>
                        <label for="case_category" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kategori Case / Masalah <span class="text-rose-500">*</span>
                        </label>
                        @php
                            $selectedCat = old('case_category', isset($record) ? $record->case_category->value : '');
                        @endphp
                        <select name="case_category"
                                id="case_category"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            <option value="" disabled @selected(empty($selectedCat))>-- Pilih Kategori Masalah --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected($selectedCat === $category->value)>
                                    {{ $category->value }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="severity" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tingkat Urgensi / Keparahan <span class="text-rose-500">*</span>
                        </label>
                        @php
                            $selectedSeverity = old('severity', isset($record) ? $record->severity->value : 'Sedang');
                        @endphp
                        <select name="severity"
                                id="severity"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            @foreach ($severities as $severity)
                                <option value="{{ $severity->value }}" @selected($selectedSeverity === $severity->value)>
                                    {{ $severity->value }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="case_title" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Judul Singkat Masalah / Case <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               name="case_title"
                               id="case_title"
                               required
                               value="{{ old('case_title', $record->case_title ?? '') }}"
                               placeholder="Contoh: Kesulitan penyesuaian jadwal dan target studi"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="problem_description" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Deskripsi Masalah / Kronologi <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="problem_description"
                                  id="problem_description"
                                  rows="3"
                                  required
                                  placeholder="Uraikan kronologi, gejala, atau laporan permasalahan yang dialami..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ old('problem_description', $record->problem_description ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Hasil Konseling (Right Mid - 6 cols) -->
        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-sky-500 text-white font-bold text-sm flex items-center justify-center shrink-0">4</span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Hasil Konseling</h2>
                            <p class="text-xs text-slate-500">Temuan psikologis dan hasil asesmen selama sesi konseling</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">Bagian 4 / 7</span>
                </div>

                <div class="mt-5">
                    <label for="counseling_result" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Hasil Konseling
                    </label>
                    <textarea name="counseling_result"
                              id="counseling_result"
                              rows="11"
                              placeholder="Tuliskan hasil observasi, temuan psikologis, dinamika emosi/perilaku, serta respons selama sesi konseling..."
                              class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ old('counseling_result', $record->counseling_result ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Card 5: Tindak Lanjut dan Rencana (Left Bottom - 6 cols) -->
        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-amber-500 text-white font-bold text-sm flex items-center justify-center shrink-0">5</span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Tindak Lanjut dan Rencana</h2>
                            <p class="text-xs text-slate-500">Tindak lanjut yang dilakukan, rencana lanjutan, serta status penanganan</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg">Bagian 5 / 7</span>
                </div>

                <div class="grid grid-cols-1 gap-4 mt-5">
                    <div>
                        <label for="handling_action" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tindak Lanjut <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="handling_action"
                                  id="handling_action"
                                  rows="3"
                                  required
                                  placeholder="Tuliskan langkah tindak lanjut yang dilakukan oleh Psikolog / Konselor BK..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ old('handling_action', $record->handling_action ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="follow_up" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Rencana
                        </label>
                        <textarea name="follow_up"
                                  id="follow_up"
                                  rows="3"
                                  placeholder="Contoh: Pemantauan berkala 2 minggu ke depan, konseling lanjutan, atau koordinasi pembina..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ old('follow_up', $record->follow_up ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Status Penanganan Kasus <span class="text-rose-500">*</span>
                        </label>
                        @php
                            $selectedStatus = old('status', isset($record) ? $record->status->value : 'Dalam Pemantauan');
                        @endphp
                        <select name="status"
                                id="status"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>
                                    {{ $status->value }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 6: Kesimpulan (Right Bottom - 6 cols) -->
        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-bold text-sm flex items-center justify-center shrink-0">6</span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Kesimpulan</h2>
                            <p class="text-xs text-slate-500">Rangkuman hasil konseling secara menyeluruh</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg">Bagian 6 / 7</span>
                </div>

                <div class="mt-5">
                    <label for="counseling_summary" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Rangkuman Hasil Konseling <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="counseling_summary"
                              id="counseling_summary"
                              rows="11"
                              required
                              placeholder="Tuliskan kesimpulan dan rangkuman hasil konseling secara keseluruhan..."
                              class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ old('counseling_summary', $record->counseling_summary ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Card 7: Dokumentasi (Full Width - 12 cols) -->
        <div class="xl:col-span-12 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
            <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-sky-600 text-white font-bold text-sm flex items-center justify-center shrink-0">7</span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Dokumentasi</h2>
                        <p class="text-xs text-slate-500">Unggah foto dokumentasi kegiatan atau bukti pendukung sesi konseling (JPG, PNG, WEBP maks. 5 MB per foto)</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">Bagian 7 / 7</span>
            </div>

            <div class="mt-5 space-y-5">
                <div>
                    <label for="documentation_photos" class="block text-xs font-bold text-slate-700 mb-2">
                        Upload Foto Dokumentasi
                    </label>
                    <label for="documentation_photos"
                           class="flex flex-col items-center justify-center w-full rounded-2xl border-2 border-dashed border-sky-300 bg-sky-50/40 hover:bg-sky-50 px-6 py-8 text-center cursor-pointer transition-colors">
                        <svg class="w-8 h-8 text-sky-500 mb-2" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                        </svg>
                        <span class="text-sm font-bold text-sky-700">Klik untuk memilih foto dokumentasi</span>
                        <span class="text-xs text-slate-500 mt-1">Bisa memilih lebih dari 1 foto sekaligus (JPG, JPEG, PNG, WEBP • Maks. 5 MB/file)</span>
                        <input type="file"
                               name="documentation_photos[]"
                               id="documentation_photos"
                               accept="image/jpeg,image/png,image/webp"
                               multiple
                               class="sr-only">
                    </label>
                </div>

                <!-- Live Preview of Newly Selected Photos -->
                <div id="new-photos-preview-wrapper" class="hidden">
                    <p class="text-xs font-bold text-slate-700 mb-2">Pratinjau Foto Baru yang Akan Diupload:</p>
                    <div id="new-photos-preview-grid" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3"></div>
                </div>

                <!-- Existing Uploaded Photos (Edit Mode) -->
                @if ($isEdit && ! empty($record->documentation_photos))
                    <div>
                        <p class="text-xs font-bold text-slate-700 mb-2">Foto Dokumentasi Tersimpan (Centang untuk menghapus):</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
                            @foreach ($record->documentation_photos as $photoPath)
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-2 space-y-2">
                                    <a href="{{ asset('storage/' . $photoPath) }}" target="_blank" class="block aspect-square overflow-hidden rounded-lg bg-white border border-slate-200">
                                        <img src="{{ asset('storage/' . $photoPath) }}" alt="Dokumentasi konseling" class="w-full h-full object-cover">
                                    </a>
                                    <label class="flex items-center gap-1.5 text-[11px] font-semibold text-rose-700 cursor-pointer">
                                        <input type="checkbox" name="remove_photos[]" value="{{ $photoPath }}" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                        <span>Hapus foto</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Bottom Action Bar Full Width -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <p class="text-xs text-slate-500">
            Pastikan seluruh kolom bertanda bintang (<span class="text-rose-500 font-bold">*</span>) telah terisi dengan benar sebelum menyimpan data.
        </p>
        <div class="flex items-center justify-end gap-3 shrink-0">
            <a href="{{ $isEdit ? route('bk.show', $record) : (auth()->user()?->canAccessRekap() ? route('bk.index') : route('bk.dashboard')) }}"
               class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-sky-500 transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                <span>{{ $isEdit ? 'Simpan Perubahan Data BK' : 'Simpan Catatan Kasus & Konseling' }}</span>
            </button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const identityData = @json($identityPayloadMap);
        const searchInput = document.getElementById('identity-search');
        const resultsBox = document.getElementById('identity-search-results');
        const identitySelect = document.getElementById('identity_id');
        const previewCard = document.getElementById('identity-preview-card');
        const previewDetailLink = document.getElementById('preview-detail-link');
        const legacyInputs = document.getElementById('legacy-identity-inputs');

        const elFullName = document.getElementById('preview-full-name');
        const elCoverName = document.getElementById('preview-cover-name');
        const elProdiTingkat = document.getElementById('preview-prodi-tingkat');
        const elGenderTtl = document.getElementById('preview-gender-ttl');
        const elContact = document.getElementById('preview-contact');
        const elParents = document.getElementById('preview-parents');

        function renderPreview(id) {
            const item = identityData[id];
            if (!item) {
                if (!legacyInputs && previewCard) {
                    previewCard.classList.add('hidden');
                }
                return;
            }

            if (previewCard) previewCard.classList.remove('hidden');
            if (elFullName) elFullName.textContent = item.full_name;
            if (elCoverName) elCoverName.textContent = item.cover_name;
            if (elProdiTingkat) elProdiTingkat.textContent = item.prodi + (item.tingkat && item.tingkat !== '-' ? ' • ' + item.tingkat : '');
            if (elGenderTtl) elGenderTtl.textContent = item.gender + (item.ttl && item.ttl !== '-' ? ' • ' + item.ttl : '');
            if (elContact) elContact.textContent = item.whatsapp + (item.email && item.email !== '-' ? ' • ' + item.email : '');
            if (elParents) elParents.textContent = item.parents;

            if (previewDetailLink) {
                previewDetailLink.href = item.show_url;
                previewDetailLink.classList.remove('hidden');
            }

            if (legacyInputs) {
                legacyInputs.querySelectorAll('input').forEach(inp => inp.disabled = true);
            }
        }

        function renderSearchMatches(query) {
            if (!resultsBox) return;
            const term = query.trim().toLowerCase();
            if (!term) {
                resultsBox.classList.add('hidden');
                resultsBox.innerHTML = '';
                return;
            }

            const matches = Object.values(identityData).filter(item =>
                item.full_name.toLowerCase().includes(term) ||
                (item.cover_name && item.cover_name.toLowerCase().includes(term))
            );

            resultsBox.innerHTML = '';
            if (matches.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'p-3 text-xs text-slate-500 italic';
                empty.textContent = 'Identitas dengan nama "' + query + '" tidak ditemukan.';
                resultsBox.appendChild(empty);
                resultsBox.classList.remove('hidden');
                return;
            }

            matches.slice(0, 10).forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-left px-3.5 py-2.5 hover:bg-sky-50 transition-colors flex items-center justify-between gap-2 cursor-pointer';

                const left = document.createElement('div');
                const title = document.createElement('div');
                title.className = 'text-xs font-bold text-slate-900';
                title.textContent = item.full_name;
                const sub = document.createElement('div');
                sub.className = 'text-[11px] text-slate-500';
                sub.textContent = 'Cover: ' + item.cover_name + ' • ' + item.prodi + (item.tingkat !== '-' ? ' (' + item.tingkat + ')' : '');
                left.appendChild(title);
                left.appendChild(sub);

                const badge = document.createElement('span');
                badge.className = 'shrink-0 rounded-md bg-sky-100 px-2 py-0.5 text-[10px] font-bold text-sky-700';
                badge.textContent = 'Pilih';

                btn.appendChild(left);
                btn.appendChild(badge);
                btn.addEventListener('click', function () {
                    if (identitySelect) {
                        identitySelect.value = item.id;
                    }
                    if (searchInput) {
                        searchInput.value = item.full_name;
                    }
                    resultsBox.classList.add('hidden');
                    renderPreview(item.id);
                });

                resultsBox.appendChild(btn);
            });

            resultsBox.classList.remove('hidden');
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                renderSearchMatches(searchInput.value);
            });
            searchInput.addEventListener('focus', function () {
                if (searchInput.value.trim() !== '') {
                    renderSearchMatches(searchInput.value);
                }
            });
        }

        if (identitySelect) {
            identitySelect.addEventListener('change', function () {
                const val = identitySelect.value;
                if (val && identityData[val]) {
                    if (searchInput) searchInput.value = identityData[val].full_name;
                    renderPreview(val);
                } else {
                    if (searchInput) searchInput.value = '';
                    if (previewCard && !legacyInputs) previewCard.classList.add('hidden');
                    if (legacyInputs) {
                        legacyInputs.querySelectorAll('input').forEach(inp => inp.disabled = false);
                    }
                }
            });
        }

        document.addEventListener('click', function (e) {
            if (resultsBox && searchInput && !resultsBox.contains(e.target) && e.target !== searchInput) {
                resultsBox.classList.add('hidden');
            }
        });

        const photoInput = document.getElementById('documentation_photos');
        const previewWrapper = document.getElementById('new-photos-preview-wrapper');
        const previewGrid = document.getElementById('new-photos-preview-grid');

        if (photoInput && previewWrapper && previewGrid) {
            photoInput.addEventListener('change', function () {
                previewGrid.innerHTML = '';
                const files = Array.from(photoInput.files || []);
                if (files.length === 0) {
                    previewWrapper.classList.add('hidden');
                    return;
                }

                previewWrapper.classList.remove('hidden');
                files.forEach(file => {
                    const card = document.createElement('div');
                    card.className = 'rounded-xl border border-sky-200 bg-sky-50/40 p-2 space-y-1.5';

                    const imgBox = document.createElement('div');
                    imgBox.className = 'aspect-square overflow-hidden rounded-lg bg-white border border-slate-200';
                    const img = document.createElement('img');
                    img.className = 'w-full h-full object-cover';
                    img.alt = file.name;
                    img.src = URL.createObjectURL(file);
                    imgBox.appendChild(img);

                    const caption = document.createElement('p');
                    caption.className = 'text-[11px] font-medium text-slate-700 truncate';
                    caption.textContent = file.name;

                    card.appendChild(imgBox);
                    card.appendChild(caption);
                    previewGrid.appendChild(card);
                });
            });
        }
        const counselorSelect = document.getElementById('counselor_name');
        const assistantSelect = document.getElementById('assistant_psychologist_name');
        const allPsychologists = @json(array_values($assistantList ?? \App\Models\PsychologistItem::names()));

        function syncAssistantOptions() {
            if (!counselorSelect || !assistantSelect) {
                return;
            }
            const chosenCounselor = counselorSelect.value;
            const currentAssistant = assistantSelect.value;

            assistantSelect.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = '-- Pilih Asisten Psikolog (Opsional) --';
            assistantSelect.appendChild(defaultOpt);

            allPsychologists.forEach((name) => {
                if (name === chosenCounselor) {
                    return;
                }
                const opt = document.createElement('option');
                opt.value = name;
                opt.textContent = name;
                if (currentAssistant && currentAssistant === name) {
                    opt.selected = true;
                }
                assistantSelect.appendChild(opt);
            });

            if (currentAssistant === chosenCounselor) {
                assistantSelect.value = '';
            }
        }

        if (counselorSelect && assistantSelect) {
            counselorSelect.addEventListener('change', syncAssistantOptions);
            syncAssistantOptions();
        }
    });
</script>
