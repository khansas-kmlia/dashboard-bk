<?php

namespace App\Http\Requests;

use App\Models\Identity;
use App\Models\ProdiItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIdentityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->canAccessIdentitas() ?? false;
    }

    /**
     * Prepare inputs by dropping completely blank dynamic rows.
     */
    protected function prepareForValidation(): void
    {
        $rawSiblings = $this->input('siblings', []);
        $cleanSiblings = [];
        if (is_array($rawSiblings)) {
            foreach ($rawSiblings as $sibling) {
                if (! is_array($sibling)) {
                    continue;
                }
                $hasValue = collect($sibling)->contains(
                    fn ($value): bool => $value !== null && trim((string) $value) !== ''
                );
                if ($hasValue) {
                    $cleanSiblings[] = $sibling;
                }
            }
        }

        $rawEducations = $this->input('educations', []);
        $cleanEducations = [];
        if (is_array($rawEducations)) {
            foreach ($rawEducations as $education) {
                if (! is_array($education)) {
                    continue;
                }
                $hasValue = collect($education)->contains(
                    fn ($value): bool => $value !== null && trim((string) $value) !== ''
                );
                if ($hasValue) {
                    $cleanEducations[] = $education;
                }
            }
        }

        $this->merge([
            'siblings' => $cleanSiblings,
            'educations' => $cleanEducations,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Segmen 1: Data Diri
            'full_name' => ['required', 'string', 'max:150'],
            'cover_name' => ['nullable', 'string', 'max:150'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['required', Rule::in(Identity::GENDER_OPTIONS)],
            'religion' => ['nullable', 'string', Rule::in(Identity::RELIGION_OPTIONS)],
            'ethnicity' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'prodi' => ['nullable', 'string', Rule::in(ProdiItem::names())],
            'tingkat' => ['nullable', 'string', Rule::in(Identity::TINGKAT_OPTIONS)],

            // Segmen 2: Identitas Keluarga (Ayah)
            'father_name' => ['nullable', 'string', 'max:150'],
            'father_age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'father_education' => ['nullable', 'string', Rule::in(Identity::EDUCATION_LEVEL_OPTIONS)],
            'father_religion' => ['nullable', 'string', Rule::in(Identity::RELIGION_OPTIONS)],
            'father_ethnicity' => ['nullable', 'string', 'max:100'],
            'father_occupation' => ['nullable', 'string', 'max:150'],
            'father_marriage_order' => ['nullable', 'integer', 'min:1', 'max:20'],
            'father_children_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'father_address' => ['nullable', 'string', 'max:500'],

            // Segmen 2: Identitas Keluarga (Ibu)
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mother_age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'mother_education' => ['nullable', 'string', Rule::in(Identity::EDUCATION_LEVEL_OPTIONS)],
            'mother_religion' => ['nullable', 'string', Rule::in(Identity::RELIGION_OPTIONS)],
            'mother_ethnicity' => ['nullable', 'string', 'max:100'],
            'mother_occupation' => ['nullable', 'string', 'max:150'],
            'mother_marriage_order' => ['nullable', 'integer', 'min:1', 'max:20'],
            'mother_children_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'mother_address' => ['nullable', 'string', 'max:500'],

            // Segmen 3: Urutan Anak & Saudara
            'child_order' => [
                'nullable',
                'integer',
                'min:1',
                'max:20',
                Rule::when($this->filled('total_siblings'), ['lte:total_siblings']),
            ],
            'total_siblings' => ['nullable', 'integer', 'min:1', 'max:20'],
            'siblings' => ['nullable', 'array', 'max:30'],
            'siblings.*.name' => ['required', 'string', 'max:150'],
            'siblings.*.gender' => ['nullable', 'string', Rule::in(Identity::GENDER_OPTIONS)],
            'siblings.*.age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'siblings.*.education' => ['nullable', 'string', Rule::in(Identity::EDUCATION_LEVEL_OPTIONS)],
            'siblings.*.religion' => ['nullable', 'string', Rule::in(Identity::RELIGION_OPTIONS)],
            'siblings.*.ethnicity' => ['nullable', 'string', 'max:100'],
            'siblings.*.occupation' => ['nullable', 'string', 'max:150'],
            'siblings.*.sibling_status' => ['nullable', 'string', Rule::in(Identity::SIBLING_STATUS_OPTIONS)],
            'siblings.*.address' => ['nullable', 'string', 'max:500'],
            'siblings.*.notes' => ['nullable', 'string', 'max:255'],

            // Segmen 4: Riwayat Pendidikan
            'educations' => ['nullable', 'array', 'max:30'],
            'educations.*.level' => ['required', 'string', Rule::in(Identity::EDUCATION_HISTORY_LEVELS)],
            'educations.*.institution_name' => ['required', 'string', 'max:150'],
            'educations.*.entry_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'educations.*.graduation_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],

            // Segmen 5: Riwayat Kesehatan Fisik dan Psikologis
            'health_history' => ['nullable', 'array'],
            'health_history.*' => ['nullable', 'array'],
            'health_history.*.answer' => ['nullable', 'string', Rule::in(['Tidak', 'Ya'])],
            'health_history.*.notes' => ['nullable', 'string', 'max:500'],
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
            'full_name' => 'nama lengkap',
            'cover_name' => 'nama cover',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'gender' => 'jenis kelamin',
            'religion' => 'agama',
            'ethnicity' => 'suku bangsa',
            'address' => 'alamat',
            'whatsapp_number' => 'nomor WA',
            'email' => 'email',
            'prodi' => 'prodi',
            'tingkat' => 'tingkat',
            'child_order' => 'anak ke',
            'total_siblings' => 'jumlah bersaudara',
            'siblings.*.name' => 'nama saudara',
            'educations.*.level' => 'jenjang pendidikan',
            'educations.*.institution_name' => 'nama lembaga pendidikan',
            'health_history.*.answer' => 'jawaban riwayat kesehatan',
            'health_history.*.notes' => 'keterangan riwayat kesehatan',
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
            'child_order.lte' => 'Urutan anak ke tidak boleh lebih besar dari jumlah bersaudara.',
        ];
    }
}

