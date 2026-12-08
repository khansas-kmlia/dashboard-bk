@php
    $isEdit = isset($identity);
    $siblingsData = old('siblings', $isEdit ? ($identity->siblings ?? []) : []);
    if (! is_array($siblingsData)) {
        $siblingsData = [];
    }

    $educationsData = old('educations', $isEdit ? ($identity->educations ?? []) : []);
    if (! is_array($educationsData)) {
        $educationsData = [];
    }
    if (empty($educationsData) && ! $isEdit) {
        $educationsData = [['level' => '', 'institution_name' => '', 'entry_year' => '', 'graduation_year' => '']];
    }

    $healthHistoryData = old('health_history', $isEdit ? ($identity->health_history ?? []) : []);
    if (! is_array($healthHistoryData)) {
        $healthHistoryData = [];
    }
@endphp

@if ($errors->any())
    <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 mb-6">
        <div class="flex items-start gap-3">
            <div class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold">!</div>
            <div>
                <h3 class="text-sm font-bold text-rose-900">Mohon periksa kembali isian formulir identitas:</h3>
                <ul class="mt-1.5 list-disc list-inside text-xs text-rose-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif

<div class="space-y-6">
    <!-- SEGMEN 1: DATA DIRI -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-sky-600 text-white font-bold text-sm flex items-center justify-center shrink-0">1</span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Data Diri</h2>
                    <p class="text-xs text-slate-500">Informasi pribadi lengkap, identitas cover, kontak, dan penempatan prodi/tingkat</p>
                </div>
            </div>
            <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">Segmen 1 / 5</span>
        </div>

        <div class="space-y-4 mt-5">
            <div>
                <label for="full_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="full_name"
                       id="full_name"
                       required
                       value="{{ old('full_name', $identity->full_name ?? '') }}"
                       placeholder="Contoh: Aditya Pratama Putra"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div>
                <label for="cover_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nama Cover
                </label>
                <input type="text"
                       name="cover_name"
                       id="cover_name"
                       value="{{ old('cover_name', $identity->cover_name ?? '') }}"
                       placeholder="Contoh: Arjuna Senja"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div>
                <label for="birth_place" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Tempat Lahir
                </label>
                <input type="text"
                       name="birth_place"
                       id="birth_place"
                       value="{{ old('birth_place', $identity->birth_place ?? '') }}"
                       placeholder="Contoh: Jakarta"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div>
                <label for="birth_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Tanggal Lahir
                </label>
                <input type="date"
                       name="birth_date"
                       id="birth_date"
                       value="{{ old('birth_date', isset($identity->birth_date) ? $identity->birth_date->format('Y-m-d') : '') }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div>
                <label for="gender" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Jenis Kelamin <span class="text-rose-500">*</span>
                </label>
                <select name="gender"
                        id="gender"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach (\App\Models\Identity::GENDER_OPTIONS as $genderOption)
                        <option value="{{ $genderOption }}" @selected(old('gender', $identity->gender ?? 'Laki-laki') === $genderOption)>
                            {{ $genderOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="religion" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Agama
                </label>
                <select name="religion"
                        id="religion"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="">Pilih Agama</option>
                    @foreach (\App\Models\Identity::RELIGION_OPTIONS as $religionOption)
                        <option value="{{ $religionOption }}" @selected(old('religion', $identity->religion ?? '') === $religionOption)>
                            {{ $religionOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="ethnicity" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Suku Bangsa
                </label>
                <input type="text"
                       name="ethnicity"
                       id="ethnicity"
                       value="{{ old('ethnicity', $identity->ethnicity ?? '') }}"
                       placeholder="Contoh: Jawa / Sunda / Batak"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div>
                <label for="address" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Alamat
                </label>
                <textarea name="address"
                          id="address"
                          rows="2"
                          placeholder="Alamat domisili / tempat tinggal saat ini..."
                          class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ old('address', $identity->address ?? '') }}</textarea>
            </div>

            <div>
                <label for="whatsapp_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor WA
                </label>
                <input type="text"
                       name="whatsapp_number"
                       id="whatsapp_number"
                       value="{{ old('whatsapp_number', $identity->whatsapp_number ?? '') }}"
                       placeholder="Contoh: 081234567890"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Email
                </label>
                <input type="email"
                       name="email"
                       id="email"
                       value="{{ old('email', $identity->email ?? '') }}"
                       placeholder="Contoh: nama@email.com"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <div>
                <label for="prodi" class="block text-xs font-bold text-slate-700 mb-1.5">Prodi</label>
                <select name="prodi"
                        id="prodi"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="">Pilih Prodi</option>
                    @foreach (\App\Models\ProdiItem::names() as $prodiOption)
                        <option value="{{ $prodiOption }}" @selected(old('prodi', $identity->prodi ?? '') === $prodiOption)>
                            {{ $prodiOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="tingkat" class="block text-xs font-bold text-slate-700 mb-1.5">Tingkat</label>
                <select name="tingkat"
                        id="tingkat"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="">Pilih Tingkat</option>
                    @foreach (\App\Models\Identity::TINGKAT_OPTIONS as $tingkatOption)
                        <option value="{{ $tingkatOption }}" @selected(old('tingkat', $identity->tingkat ?? '') === $tingkatOption)>
                            {{ $tingkatOption }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- SEGMEN 2: IDENTITAS KELUARGA (AYAH & IBU) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-sky-600 text-white font-bold text-sm flex items-center justify-center shrink-0">2</span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Identitas Keluarga (Ayah & Ibu)</h2>
                    <p class="text-xs text-slate-500">Data identitas orang tua kandung / wali meliputi data lengkap Ayah dan Ibu</p>
                </div>
            </div>
            <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">Segmen 2 / 5</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-5">
            <!-- Sub-card A: Ayah -->
            <div class="rounded-2xl border border-sky-200/80 bg-sky-50/30 p-5 space-y-4">
                <div class="flex items-center gap-2 pb-2 border-b border-sky-100">
                    <span class="w-6 h-6 rounded-lg bg-sky-600 text-white text-xs font-bold flex items-center justify-center">A</span>
                    <h3 class="text-sm font-bold text-slate-900">Identitas Ayah</h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ayah</label>
                        <input type="text" name="father_name" value="{{ old('father_name', $identity->father_name ?? '') }}" placeholder="Nama lengkap ayah"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Usia (Tahun)</label>
                        <input type="number" min="0" max="150" name="father_age" value="{{ old('father_age', $identity->father_age ?? '') }}" placeholder="Contoh: 52"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pendidikan</label>
                        <select name="father_education" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                            <option value="">Pilih Pendidikan</option>
                            @foreach (\App\Models\Identity::EDUCATION_LEVEL_OPTIONS as $eduOpt)
                                <option value="{{ $eduOpt }}" @selected(old('father_education', $identity->father_education ?? '') === $eduOpt)>{{ $eduOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Agama</label>
                        <select name="father_religion" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                            <option value="">Pilih Agama</option>
                            @foreach (\App\Models\Identity::RELIGION_OPTIONS as $relOpt)
                                <option value="{{ $relOpt }}" @selected(old('father_religion', $identity->father_religion ?? '') === $relOpt)>{{ $relOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Suku Bangsa</label>
                        <input type="text" name="father_ethnicity" value="{{ old('father_ethnicity', $identity->father_ethnicity ?? '') }}" placeholder="Contoh: Jawa"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pekerjaan</label>
                        <input type="text" name="father_occupation" value="{{ old('father_occupation', $identity->father_occupation ?? '') }}" placeholder="Contoh: PNS / Wiraswasta / TNI"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Perkawinan ke</label>
                        <input type="number" min="1" max="20" name="father_marriage_order" value="{{ old('father_marriage_order', $identity->father_marriage_order ?? '') }}" placeholder="1"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Anak</label>
                        <input type="number" min="0" max="30" name="father_children_count" value="{{ old('father_children_count', $identity->father_children_count ?? '') }}" placeholder="Contoh: 3"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Ayah</label>
                        <textarea name="father_address" rows="2" placeholder="Alamat lengkap tempat tinggal ayah..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">{{ old('father_address', $identity->father_address ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Sub-card B: Ibu -->
            <div class="rounded-2xl border border-cyan-200/80 bg-cyan-50/30 p-5 space-y-4">
                <div class="flex items-center gap-2 pb-2 border-b border-cyan-100">
                    <span class="w-6 h-6 rounded-lg bg-cyan-600 text-white text-xs font-bold flex items-center justify-center">B</span>
                    <h3 class="text-sm font-bold text-slate-900">Identitas Ibu</h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ibu</label>
                        <input type="text" name="mother_name" value="{{ old('mother_name', $identity->mother_name ?? '') }}" placeholder="Nama lengkap ibu"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Usia (Tahun)</label>
                        <input type="number" min="0" max="150" name="mother_age" value="{{ old('mother_age', $identity->mother_age ?? '') }}" placeholder="Contoh: 48"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pendidikan</label>
                        <select name="mother_education" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                            <option value="">Pilih Pendidikan</option>
                            @foreach (\App\Models\Identity::EDUCATION_LEVEL_OPTIONS as $eduOpt)
                                <option value="{{ $eduOpt }}" @selected(old('mother_education', $identity->mother_education ?? '') === $eduOpt)>{{ $eduOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Agama</label>
                        <select name="mother_religion" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                            <option value="">Pilih Agama</option>
                            @foreach (\App\Models\Identity::RELIGION_OPTIONS as $relOpt)
                                <option value="{{ $relOpt }}" @selected(old('mother_religion', $identity->mother_religion ?? '') === $relOpt)>{{ $relOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Suku Bangsa</label>
                        <input type="text" name="mother_ethnicity" value="{{ old('mother_ethnicity', $identity->mother_ethnicity ?? '') }}" placeholder="Contoh: Sunda"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pekerjaan</label>
                        <input type="text" name="mother_occupation" value="{{ old('mother_occupation', $identity->mother_occupation ?? '') }}" placeholder="Contoh: Ibu Rumah Tangga / Guru"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Perkawinan ke</label>
                        <input type="number" min="1" max="20" name="mother_marriage_order" value="{{ old('mother_marriage_order', $identity->mother_marriage_order ?? '') }}" placeholder="1"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Anak</label>
                        <input type="number" min="0" max="30" name="mother_children_count" value="{{ old('mother_children_count', $identity->mother_children_count ?? '') }}" placeholder="Contoh: 3"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Ibu</label>
                        <textarea name="mother_address" rows="2" placeholder="Alamat lengkap tempat tinggal ibu..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">{{ old('mother_address', $identity->mother_address ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SEGMEN 3: URUTAN ANAK & SAUDARA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-sky-600 text-white font-bold text-sm flex items-center justify-center shrink-0">3</span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Urutan Anak & Daftar Saudara</h2>
                    <p class="text-xs text-slate-500">Keterangan urutan kelahiran dan data seluruh saudara</p>
                </div>
            </div>
            <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg self-start sm:self-auto">Segmen 3 / 5</span>
        </div>

        <!-- Kalimat Dropdown Anak ke ... dari ... bersaudara -->
        <div class="mt-5 rounded-xl bg-sky-50/70 border border-sky-200/80 p-4 flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-800">
            <span>Saya adalah anak ke</span>
            <select name="child_order" id="child_order"
                    class="rounded-lg border border-sky-300 bg-white px-3 py-1.5 text-sm font-bold text-sky-800 focus:border-sky-500 focus:outline-none">
                <option value="">-</option>
                @for ($n = 1; $n <= 15; $n++)
                    <option value="{{ $n }}" @selected((string) old('child_order', $identity->child_order ?? '') === (string) $n)>{{ $n }}</option>
                @endfor
            </select>
            <span>dari</span>
            <select name="total_siblings" id="total_siblings"
                    class="rounded-lg border border-sky-300 bg-white px-3 py-1.5 text-sm font-bold text-sky-800 focus:border-sky-500 focus:outline-none">
                <option value="">-</option>
                @for ($n = 1; $n <= 15; $n++)
                    <option value="{{ $n }}" @selected((string) old('total_siblings', $identity->total_siblings ?? '') === (string) $n)>{{ $n }}</option>
                @endfor
            </select>
            <span>bersaudara, urutan saudara saya :</span>

            <button type="button"
                    onclick="addSiblingRow()"
                    class="ml-auto inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-sky-500 transition-colors cursor-pointer">
                <span>+ Tambah Saudara</span>
            </button>
        </div>

        <div id="siblings-container" class="space-y-4 mt-4">
            @foreach ($siblingsData as $idx => $sib)
                <div class="sibling-row rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="flex items-center justify-between mb-3">
                        <span class="sibling-title text-xs font-bold uppercase tracking-wider text-sky-700">Saudara #{{ $loop->iteration }}</span>
                        <button type="button" onclick="removeDynamicRow(this, 'sibling-row', 'Saudara')"
                                class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                            Hapus
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama <span class="text-rose-500">*</span></label>
                            <input type="text" name="siblings[{{ $idx }}][name]" value="{{ $sib['name'] ?? '' }}" placeholder="Nama saudara"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                            <select name="siblings[{{ $idx }}][gender]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                                <option value="">Pilih</option>
                                @foreach (\App\Models\Identity::GENDER_OPTIONS as $genderOption)
                                    <option value="{{ $genderOption }}" @selected(($sib['gender'] ?? '') === $genderOption)>{{ $genderOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Usia</label>
                            <input type="number" min="0" max="150" name="siblings[{{ $idx }}][age]" value="{{ $sib['age'] ?? '' }}" placeholder="Tahun"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Pendidikan</label>
                            <select name="siblings[{{ $idx }}][education]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                                <option value="">Pilih</option>
                                @foreach (\App\Models\Identity::EDUCATION_LEVEL_OPTIONS as $eduOpt)
                                    <option value="{{ $eduOpt }}" @selected(($sib['education'] ?? '') === $eduOpt)>{{ $eduOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Agama</label>
                            <select name="siblings[{{ $idx }}][religion]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                                <option value="">Pilih</option>
                                @foreach (\App\Models\Identity::RELIGION_OPTIONS as $relOpt)
                                    <option value="{{ $relOpt }}" @selected(($sib['religion'] ?? '') === $relOpt)>{{ $relOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Suku Bangsa</label>
                            <input type="text" name="siblings[{{ $idx }}][ethnicity]" value="{{ $sib['ethnicity'] ?? '' }}" placeholder="Suku"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Pekerjaan</label>
                            <input type="text" name="siblings[{{ $idx }}][occupation]" value="{{ $sib['occupation'] ?? '' }}" placeholder="Pekerjaan"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Saudara</label>
                            <select name="siblings[{{ $idx }}][sibling_status]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                                <option value="">Pilih</option>
                                @foreach (\App\Models\Identity::SIBLING_STATUS_OPTIONS as $statusOpt)
                                    <option value="{{ $statusOpt }}" @selected(($sib['sibling_status'] ?? '') === $statusOpt)>{{ $statusOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Alamat</label>
                            <input type="text" name="siblings[{{ $idx }}][address]" value="{{ $sib['address'] ?? '' }}" placeholder="Alamat saudara"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                            <input type="text" name="siblings[{{ $idx }}][notes]" value="{{ $sib['notes'] ?? '' }}" placeholder="Keterangan tambahan"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <p id="siblings-empty-hint" class="mt-3 text-xs text-slate-400 italic {{ count($siblingsData) > 0 ? 'hidden' : '' }}">
            Klik tombol "+ Tambah Saudara" untuk menambahkan daftar urutan saudara.
        </p>
    </div>

    <!-- SEGMEN 4: RIWAYAT PENDIDIKAN -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-sky-600 text-white font-bold text-sm flex items-center justify-center shrink-0">4</span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Riwayat Pendidikan</h2>
                    <p class="text-xs text-slate-500">Jenjang pendidikan, nama lembaga pendidikan, tahun masuk, dan tahun lulus</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        onclick="addEducationRow()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-sky-500 transition-colors cursor-pointer">
                    <span>+ Tambah Riwayat Pendidikan</span>
                </button>
                <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">Segmen 4 / 5</span>
            </div>
        </div>

        <div id="educations-container" class="space-y-3 mt-4">
            @foreach ($educationsData as $idx => $edu)
                <div class="education-row rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="education-title text-xs font-bold uppercase tracking-wider text-sky-700">Pendidikan #{{ $loop->iteration }}</span>
                        <button type="button" onclick="removeDynamicRow(this, 'education-row', 'Pendidikan')"
                                class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                            Hapus
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenjang Pendidikan <span class="text-rose-500">*</span></label>
                            <select name="educations[{{ $idx }}][level]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                                <option value="">Pilih Jenjang Pendidikan</option>
                                @foreach (\App\Models\Identity::EDUCATION_HISTORY_LEVELS as $lvlOpt)
                                    <option value="{{ $lvlOpt }}" @selected(($edu['level'] ?? '') === $lvlOpt)>{{ $lvlOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Lembaga Pendidikan <span class="text-rose-500">*</span></label>
                            <input type="text" name="educations[{{ $idx }}][institution_name]" value="{{ $edu['institution_name'] ?? '' }}" placeholder="Contoh: SMA Negeri 1 Jakarta"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tahun Masuk</label>
                            <input type="number" min="1950" max="2100" name="educations[{{ $idx }}][entry_year]" value="{{ $edu['entry_year'] ?? '' }}" placeholder="Contoh: 2019"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tahun Lulus</label>
                            <input type="number" min="1950" max="2100" name="educations[{{ $idx }}][graduation_year]" value="{{ $edu['graduation_year'] ?? '' }}" placeholder="Contoh: 2022"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <p id="educations-empty-hint" class="mt-3 text-xs text-slate-400 italic {{ count($educationsData) > 0 ? 'hidden' : '' }}">
            Klik tombol "+ Tambah Riwayat Pendidikan" untuk menambahkan jenjang pendidikan.
        </p>
    </div>

    <!-- SEGMEN 5: RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-sky-600 text-white font-bold text-sm flex items-center justify-center shrink-0">5</span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Riwayat Kesehatan Fisik dan Psikologis</h2>
                    <p class="text-xs text-slate-500">Pilih Tidak atau Ya untuk setiap poin pertanyaan kesehatan fisik dan psikologis, serta isi keterangan bila memilih Ya</p>
                </div>
            </div>
            <span class="text-[11px] font-semibold text-sky-600 bg-sky-50 px-2.5 py-1 rounded-lg">Segmen 5 / 5</span>
        </div>

        <div class="mt-5 overflow-x-auto rounded-xl border border-slate-300">
            <table class="min-w-full border-collapse text-left text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-200/80 border-b border-slate-300">
                        <th colspan="6" class="px-4 py-2.5 text-center font-extrabold uppercase tracking-wide text-slate-900">
                            RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS
                        </th>
                    </tr>
                    <tr class="bg-slate-100 border-b border-slate-300 font-bold text-slate-900">
                        <th scope="col" class="px-4 py-2.5 text-center border-r border-slate-300 w-28">Aspek</th>
                        <th scope="col" class="px-3 py-2.5 text-center border-r border-slate-300 w-14">No.</th>
                        <th scope="col" class="px-4 py-2.5 border-r border-slate-300 min-w-[240px]">Pertanyaan</th>
                        <th scope="col" class="px-3 py-2.5 text-center border-r border-slate-300 w-20">Tidak</th>
                        <th scope="col" class="px-3 py-2.5 text-center border-r border-slate-300 w-20">Ya</th>
                        <th scope="col" class="px-4 py-2.5 min-w-[240px]">Keterangan (bila Ya)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300 bg-white">
                    @php
                        $healthGroups = collect(\App\Models\Identity::HEALTH_HISTORY_QUESTIONS)
                            ->map(fn (array $meta, string $key): array => array_merge($meta, ['key' => $key]))
                            ->groupBy('aspect');
                    @endphp
                    @foreach ($healthGroups as $aspectName => $aspectItems)
                        @foreach ($aspectItems as $item)
                            @php
                                $qKey = $item['key'];
                                $entry = is_array($healthHistoryData[$qKey] ?? null) ? $healthHistoryData[$qKey] : [];
                                $selectedAnswer = (string) ($entry['answer'] ?? '');
                                $notesValue = (string) ($entry['notes'] ?? '');
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                @if ($loop->first)
                                    <td rowspan="{{ $aspectItems->count() }}"
                                        class="px-4 py-3 text-center font-extrabold text-slate-900 bg-slate-50/60 border-r border-slate-300 align-middle">
                                        {{ $aspectName }}
                                    </td>
                                @endif
                                <td class="px-3 py-2.5 text-center font-semibold text-slate-700 border-r border-slate-300">
                                    {{ $item['no'] }}.
                                </td>
                                <td class="px-4 py-2.5 text-slate-900 font-medium border-r border-slate-300">
                                    {{ $item['question'] }}
                                </td>
                                <td class="px-3 py-2.5 text-center border-r border-slate-300">
                                    <label class="inline-flex items-center justify-center w-full py-1 cursor-pointer">
                                        <input type="radio"
                                               name="health_history[{{ $qKey }}][answer]"
                                               value="Tidak"
                                               @checked($selectedAnswer === 'Tidak')
                                               aria-label="{{ $item['question'] }} - Tidak"
                                               class="h-4 w-4 text-sky-600 border-slate-300 focus:ring-sky-500 cursor-pointer">
                                    </label>
                                </td>
                                <td class="px-3 py-2.5 text-center border-r border-slate-300">
                                    <label class="inline-flex items-center justify-center w-full py-1 cursor-pointer">
                                        <input type="radio"
                                               name="health_history[{{ $qKey }}][answer]"
                                               value="Ya"
                                               @checked($selectedAnswer === 'Ya')
                                               aria-label="{{ $item['question'] }} - Ya"
                                               class="h-4 w-4 text-sky-600 border-slate-300 focus:ring-sky-500 cursor-pointer">
                                    </label>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text"
                                           name="health_history[{{ $qKey }}][notes]"
                                           value="{{ $notesValue }}"
                                           placeholder="Isi keterangan bila Ya..."
                                           aria-label="Keterangan {{ $item['question'] }}"
                                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Submit Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
        <p class="text-xs text-slate-500">
            Pastikan <strong class="text-slate-700">Data Diri, Identitas Keluarga, Urutan Saudara, Riwayat Pendidikan, dan Riwayat Kesehatan</strong> telah diperiksa sebelum disimpan.
        </p>
        <div class="flex items-center gap-3">
            @if ($isEdit)
                <a href="{{ route('bk.identitas.show', $identity) }}"
                   class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            @endif
            <button type="submit"
                    class="rounded-xl bg-sky-600 px-6 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan Identitas' : '+ Simpan Data Identitas Lengkap' }}
            </button>
        </div>
    </div>
</div>

<!-- Hidden Templates for Dynamic Rows -->
<template id="sibling-row-template">
    <div class="sibling-row rounded-xl border border-slate-200 bg-slate-50/60 p-4">
        <div class="flex items-center justify-between mb-3">
            <span class="sibling-title text-xs font-bold uppercase tracking-wider text-sky-700">Saudara #__NUM__</span>
            <button type="button" onclick="removeDynamicRow(this, 'sibling-row', 'Saudara')"
                    class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                Hapus
            </button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama <span class="text-rose-500">*</span></label>
                <input type="text" name="siblings[__INDEX__][name]" placeholder="Nama saudara"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                <select name="siblings[__INDEX__][gender]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                    <option value="">Pilih</option>
                    @foreach (\App\Models\Identity::GENDER_OPTIONS as $genderOption)
                        <option value="{{ $genderOption }}">{{ $genderOption }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Usia</label>
                <input type="number" min="0" max="150" name="siblings[__INDEX__][age]" placeholder="Tahun"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Pendidikan</label>
                <select name="siblings[__INDEX__][education]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                    <option value="">Pilih</option>
                    @foreach (\App\Models\Identity::EDUCATION_LEVEL_OPTIONS as $eduOpt)
                        <option value="{{ $eduOpt }}">{{ $eduOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Agama</label>
                <select name="siblings[__INDEX__][religion]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                    <option value="">Pilih</option>
                    @foreach (\App\Models\Identity::RELIGION_OPTIONS as $relOpt)
                        <option value="{{ $relOpt }}">{{ $relOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Suku Bangsa</label>
                <input type="text" name="siblings[__INDEX__][ethnicity]" placeholder="Suku"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Pekerjaan</label>
                <input type="text" name="siblings[__INDEX__][occupation]" placeholder="Pekerjaan"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Saudara</label>
                <select name="siblings[__INDEX__][sibling_status]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                    <option value="">Pilih</option>
                    @foreach (\App\Models\Identity::SIBLING_STATUS_OPTIONS as $statusOpt)
                        <option value="{{ $statusOpt }}">{{ $statusOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Alamat</label>
                <input type="text" name="siblings[__INDEX__][address]" placeholder="Alamat saudara"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                <input type="text" name="siblings[__INDEX__][notes]" placeholder="Keterangan tambahan"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
        </div>
    </div>
</template>

<template id="education-row-template">
    <div class="education-row rounded-xl border border-slate-200 bg-slate-50/60 p-4">
        <div class="flex items-center justify-between mb-2.5">
            <span class="education-title text-xs font-bold uppercase tracking-wider text-sky-700">Pendidikan #__NUM__</span>
            <button type="button" onclick="removeDynamicRow(this, 'education-row', 'Pendidikan')"
                    class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                Hapus
            </button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenjang Pendidikan <span class="text-rose-500">*</span></label>
                <select name="educations[__INDEX__][level]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
                    <option value="">Pilih Jenjang Pendidikan</option>
                    @foreach (\App\Models\Identity::EDUCATION_HISTORY_LEVELS as $lvlOpt)
                        <option value="{{ $lvlOpt }}">{{ $lvlOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Lembaga Pendidikan <span class="text-rose-500">*</span></label>
                <input type="text" name="educations[__INDEX__][institution_name]" placeholder="Contoh: SMA Negeri 1 Jakarta"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Tahun Masuk</label>
                <input type="number" min="1950" max="2100" name="educations[__INDEX__][entry_year]" placeholder="Contoh: 2019"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Tahun Lulus</label>
                <input type="number" min="1950" max="2100" name="educations[__INDEX__][graduation_year]" placeholder="Contoh: 2022"
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-500 focus:outline-none">
            </div>
        </div>
    </div>
</template>

<script>
    let siblingCounter = {{ count($siblingsData) }};
    let educationCounter = {{ count($educationsData) }};

    function addSiblingRow() {
        const container = document.getElementById('siblings-container');
        const template = document.getElementById('sibling-row-template');
        const emptyHint = document.getElementById('siblings-empty-hint');
        if (!container || !template) return;

        const index = siblingCounter++;
        const num = container.querySelectorAll('.sibling-row').length + 1;
        const html = template.innerHTML
            .replace(/__INDEX__/g, index)
            .replace(/__NUM__/g, num);

        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        container.appendChild(wrapper.firstElementChild);

        if (emptyHint) emptyHint.classList.add('hidden');
    }

    function addEducationRow() {
        const container = document.getElementById('educations-container');
        const template = document.getElementById('education-row-template');
        const emptyHint = document.getElementById('educations-empty-hint');
        if (!container || !template) return;

        const index = educationCounter++;
        const num = container.querySelectorAll('.education-row').length + 1;
        const html = template.innerHTML
            .replace(/__INDEX__/g, index)
            .replace(/__NUM__/g, num);

        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        container.appendChild(wrapper.firstElementChild);

        if (emptyHint) emptyHint.classList.add('hidden');
    }

    function removeDynamicRow(buttonEl, rowClass, labelPrefix) {
        const row = buttonEl.closest('.' + rowClass);
        if (!row) return;

        const container = row.parentElement;
        row.remove();

        const remaining = container.querySelectorAll('.' + rowClass);
        remaining.forEach((item, idx) => {
            const titleEl = item.querySelector(rowClass === 'sibling-row' ? '.sibling-title' : '.education-title');
            if (titleEl) {
                titleEl.textContent = labelPrefix + ' #' + (idx + 1);
            }
        });

        const hintId = rowClass === 'sibling-row' ? 'siblings-empty-hint' : 'educations-empty-hint';
        const hintEl = document.getElementById(hintId);
        if (hintEl && remaining.length === 0) {
            hintEl.classList.remove('hidden');
        }
    }
</script>

