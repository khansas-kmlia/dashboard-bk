<?php

namespace Database\Factories;

use App\Models\Identity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Identity>
 */
class IdentityFactory extends Factory
{
    protected $model = Identity::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $childOrder = $this->faker->numberBetween(1, 3);
        $totalSiblings = $this->faker->numberBetween($childOrder, 4);

        return [
            'full_name' => $this->faker->name(),
            'cover_name' => $this->faker->firstName().' '.$this->faker->lastName(),
            'birth_place' => $this->faker->city(),
            'birth_date' => $this->faker->dateTimeBetween('-25 years', '-18 years')->format('Y-m-d'),
            'gender' => $this->faker->randomElement(Identity::GENDER_OPTIONS),
            'religion' => $this->faker->randomElement(Identity::RELIGION_OPTIONS),
            'ethnicity' => $this->faker->randomElement(['Jawa', 'Sunda', 'Minangkabau', 'Batak', 'Bugis']),
            'address' => $this->faker->address(),
            'whatsapp_number' => '0812'.$this->faker->numerify('########'),
            'email' => $this->faker->unique()->safeEmail(),
            'prodi' => $this->faker->randomElement(Identity::PRODI_OPTIONS),
            'tingkat' => $this->faker->randomElement(Identity::TINGKAT_OPTIONS),
            'father_name' => $this->faker->name('male'),
            'father_age' => $this->faker->numberBetween(45, 65),
            'father_education' => $this->faker->randomElement(Identity::EDUCATION_LEVEL_OPTIONS),
            'father_religion' => 'Islam',
            'father_ethnicity' => 'Jawa',
            'father_occupation' => 'ASN / Pegawai Negeri',
            'father_marriage_order' => 1,
            'father_children_count' => $totalSiblings,
            'father_address' => $this->faker->address(),
            'mother_name' => $this->faker->name('female'),
            'mother_age' => $this->faker->numberBetween(42, 60),
            'mother_education' => $this->faker->randomElement(Identity::EDUCATION_LEVEL_OPTIONS),
            'mother_religion' => 'Islam',
            'mother_ethnicity' => 'Jawa',
            'mother_occupation' => 'Ibu Rumah Tangga',
            'mother_marriage_order' => 1,
            'mother_children_count' => $totalSiblings,
            'mother_address' => $this->faker->address(),
            'child_order' => $childOrder,
            'total_siblings' => $totalSiblings,
            'siblings' => [
                [
                    'name' => $this->faker->name(),
                    'gender' => 'Laki-laki',
                    'age' => 24,
                    'education' => 'D4 / S1',
                    'religion' => 'Islam',
                    'ethnicity' => 'Jawa',
                    'occupation' => 'Karyawan Swasta',
                    'sibling_status' => 'Kandung',
                    'address' => $this->faker->address(),
                    'notes' => 'Sudah bekerja',
                ],
            ],
            'educations' => [
                [
                    'level' => 'SD / MI / Sederajat',
                    'institution_name' => 'SD Negeri 01',
                    'entry_year' => 2010,
                    'graduation_year' => 2016,
                ],
                [
                    'level' => 'SMP / MTs / Sederajat',
                    'institution_name' => 'SMP Negeri 01',
                    'entry_year' => 2016,
                    'graduation_year' => 2019,
                ],
                [
                    'level' => 'SMA / SMK / MA / Sederajat',
                    'institution_name' => 'SMA Negeri 01',
                    'entry_year' => 2019,
                    'graduation_year' => 2022,
                ],
            ],
        ];
    }
}

