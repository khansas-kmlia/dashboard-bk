<?php

namespace App\Http\Requests;

use App\Enums\CaseSeverity;
use App\Models\CaseCategoryItem;
use App\Models\CaseStatusItem;
use App\Models\Identity;
use App\Models\ProdiItem;
use App\Models\PsychologistItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCounselingRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->canCreateCounselingCases() ?? false;
    }

    /**
     * Hydrate snapshot identity columns automatically when an existing Identity is selected.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('identity_id')) {
            return;
        }

        $identity = Identity::find($this->input('identity_id'));
        if (! $identity) {
            return;
        }

        $isPegawai = $identity->prodi === 'Pegawai' || empty($identity->prodi);
        $parentParts = array_filter([
            $identity->father_name,
            $identity->mother_name,
            $identity->whatsapp_number,
        ]);

        $this->merge([
            'student_name' => $identity->full_name,
            'student_id_number' => $identity->cover_name ?: ($identity->whatsapp_number ?: 'ID-'.str_pad((string) $identity->id, 5, '0', STR_PAD_LEFT)),
            'homeroom_teacher' => $isPegawai ? 'Pegawai' : 'Taruna',
            'student_class' => $identity->prodi,
            'student_grade' => $identity->tingkat,
            'gender' => $identity->gender === 'Perempuan' ? 'P' : 'L',
            'parent_contact' => ! empty($parentParts) ? Str::limit(implode(' / ', $parentParts), 150, '') : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $hasIdentity = $this->filled('identity_id');
        $isTaruna = ! $hasIdentity && $this->input('homeroom_teacher') === 'Taruna';

        return [
            'identity_id' => [$hasIdentity ? 'required' : 'nullable', 'integer', 'exists:identities,id'],
            'student_name' => ['required', 'string', 'max:150'],
            'student_id_number' => ['required', 'string', 'max:50'],
            'homeroom_teacher' => ['required', 'string', Rule::in(['Pegawai', 'Taruna'])],
            'student_class' => [
                Rule::requiredIf($isTaruna),
                'nullable',
                'string',
                Rule::in(ProdiItem::names()),
            ],
            'student_grade' => [
                Rule::requiredIf($isTaruna),
                'nullable',
                'string',
                Rule::in(['Mula/Pratama', 'Muda', 'Madya', 'Utama']),
            ],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'parent_contact' => ['nullable', 'string', 'max:150'],
            'case_category' => ['required', 'string', Rule::in(CaseCategoryItem::allResolved()->pluck('name')->all())],
            'case_title' => ['required', 'string', 'max:255'],
            'problem_description' => ['required', 'string', 'max:10000'],
            'counseling_result' => ['nullable', 'string', 'max:10000'],
            'severity' => ['required', Rule::enum(CaseSeverity::class)],
            'handling_action' => ['required', 'string', 'max:10000'],
            'follow_up' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', 'string', Rule::in(CaseStatusItem::names())],
            'counseling_date' => ['required', 'date'],
            'counseling_summary' => ['required', 'string', 'max:10000'],
            'counselor_name' => ['required', 'string', Rule::in(PsychologistItem::names())],
            'assistant_psychologist_name' => ['nullable', 'string', Rule::in(PsychologistItem::names()), 'different:counselor_name'],
            'documentation_photos' => ['nullable', 'array', 'max:10'],
            'documentation_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'remove_photos' => ['nullable', 'array', 'max:10'],
            'remove_photos.*' => ['string', 'max:255'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'identity_id' => 'identitas',
            'student_name' => 'nama lengkap',
            'student_id_number' => 'NIT',
            'student_class' => 'prodi',
            'student_grade' => 'tingkat',
            'gender' => 'jenis kelamin',
            'homeroom_teacher' => 'jabatan',
            'parent_contact' => 'kontak orang tua/wali',
            'case_category' => 'kategori masalah/case',
            'case_title' => 'judul masalah/case',
            'problem_description' => 'kronologi/deskripsi masalah',
            'counseling_result' => 'hasil konseling',
            'severity' => 'tingkat urgensi',
            'incident_date' => 'tanggal kejadian',
            'handling_action' => 'tindak lanjut',
            'follow_up' => 'rencana',
            'status' => 'status penanganan',
            'counseling_date' => 'tanggal konseling',
            'counseling_summary' => 'rangkuman hasil konseling',
            'counselor_name' => 'psikolog',
            'assistant_psychologist_name' => 'asisten psikolog',
            'documentation_photos' => 'foto dokumentasi',
            'documentation_photos.*' => 'file foto dokumentasi',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'counseling_date.after_or_equal' => 'Tanggal konseling harus sama dengan atau setelah tanggal kejadian.',
            'assistant_psychologist_name.different' => 'Pilihan asisten psikolog tidak boleh sama dengan psikolog yang dipilih.',
        ];
    }
}

