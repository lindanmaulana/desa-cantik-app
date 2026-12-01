<?php

namespace Database\Seeders;

use App\Enums\BpjsStatus;
use App\Enums\BumdesPartnershipStatus;
use App\Enums\BusinessCategory;
use App\Enums\CapitalSource;
use App\Enums\ConditionInfrastructure;
use App\Enums\CookingFuel;
use App\Enums\DigitalPlatformType;
use App\Enums\DisabilityType;
use App\Enums\EconomicStatus;
use App\Enums\EducationLevel;
use App\Enums\ElectricityCapacity;
use App\Enums\ElectricitySource;
use App\Enums\EmploymentStatus;
use App\Enums\FacilityType;
use App\Enums\FamilyRole;
use App\Enums\FloorMaterial;
use App\Enums\Gender;
use App\Enums\HouseCondition;
use App\Enums\HouseOwnership;
use App\Enums\JobSector;
use App\Enums\KbMethod;
use App\Enums\LegalEntityType;
use App\Enums\MaritalStatus;
use App\Enums\MeasurementMethod;
use App\Enums\Religion;
use App\Enums\RoofMaterial;
use App\Enums\SanitationType;
use App\Enums\SchoolParticipation;
use App\Enums\StuntingStatus;
use App\Enums\WallMaterial;
use App\Enums\WaterSource;
use App\Models\ChildGrowthLog;
use App\Models\Citizen;
use App\Models\EducationProfile;
use App\Models\EmploymentProfile;
use App\Models\Family;
use App\Models\HealthProfile;
use App\Models\HousingProfile;
use App\Models\Infrastructure;
use App\Models\Msme;
use App\Models\Territory;
use App\Models\VillageSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RealVillageDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // 1. Bersihkan tabel-tabel data statistik & demografi sebelumnya
            $tables = [
                'child_growth_logs',
                'housing_profiles',
                'health_profiles',
                'employment_profiles',
                'education_profiles',
                'msmes',
                'infrastructures',
                'spatial_data',
                'citizens',
                'families',
                'territories',
            ];

            foreach ($tables as $tbl) {
                DB::table($tbl)->delete();
            }

            // 2. Set Profil Desa Nyata: Desa Bantaragung, Kec. Sindangwangi, Kab. Majalengka
            $existingSetting = VillageSetting::first();
            $villageId = $existingSetting ? $existingSetting->id : (string) Str::uuid();

            VillageSetting::updateOrCreate(
                ['id' => $villageId],
                [
                    'village_name'      => 'Desa Bantaragung',
                    'village_code'      => '3210212001',
                    'subdistrict_name'  => 'Kecamatan Sindangwangi',
                    'regency_name'      => 'Kabupaten Majalengka',
                    'province_name'     => 'Provinsi Jawa Barat',
                    'village_head_name' => 'Samhari',
                    'village_head_nip'  => '197508122008011003',
                    'app_title'         => 'Desa Cantik Bantaragung',
                    'office_address'    => 'Jl. Raya Bantaragung No. 01, Kec. Sindangwangi, Kabupaten Majalengka',
                    'postal_code'       => '45474',
                    'official_email'    => 'pemdes@bantaragung.desa.id',
                    'phone_number'      => '082123456789',
                    'latitude'          => -6.84110000,
                    'longitude'         => 108.39280000,
                    'facebook_url'      => 'https://facebook.com/desawisatabantaragung',
                    'youtube_url'       => 'https://youtube.com/@bantaragungtv',
                    'instagram_url'     => 'https://instagram.com/pesonabantaragung',
                ]
            );

            // 3. Wilayah Nyata (Dusun / Blok di Desa Bantaragung)
            $dusunList = [
                ['sub_village' => 'Dusun Kawungluwuk', 'area_name' => 'Blok Kawungluwuk RT 01', 'rw' => '001', 'rt' => '001'],
                ['sub_village' => 'Dusun Kawungluwuk', 'area_name' => 'Blok Kawungluwuk RT 02', 'rw' => '001', 'rt' => '002'],
                ['sub_village' => 'Dusun Malarhayu',   'area_name' => 'Blok Malarhayu Hilir',    'rw' => '002', 'rt' => '001'],
                ['sub_village' => 'Dusun Malarhayu',   'area_name' => 'Blok Malarhayu Girang',   'rw' => '002', 'rt' => '002'],
                ['sub_village' => 'Dusun Ciboer',      'area_name' => 'Blok Pasir Ciboer',       'rw' => '003', 'rt' => '001'],
                ['sub_village' => 'Dusun Ciboer',      'area_name' => 'Blok Lembur Kolot',       'rw' => '003', 'rt' => '002'],
                ['sub_village' => 'Dusun Awilega',     'area_name' => 'Blok Babakan Awilega',    'rw' => '004', 'rt' => '001'],
                ['sub_village' => 'Dusun Awilega',     'area_name' => 'Blok Sukamaju',           'rw' => '004', 'rt' => '002'],
            ];

            $createdTerritories = [];
            foreach ($dusunList as $dusun) {
                $createdTerritories[] = Territory::create($dusun);
            }

            // 4. Data Keluarga (Families) & Warga (Citizens)
            $familyDataSeeds = [
                [
                    'kk' => '3210210101850001',
                    'addr' => 'Jl. Pariwisata Ciboer No. 12',
                    'territory_idx' => 4, // Ciboer RT 01
                    'members' => [
                        ['name' => 'Samhari', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 49, 'occupation' => 'Kepala Desa', 'job' => JobSector::GOVERMENT, 'emp_status' => EmploymentStatus::EMPLOYEE, 'edu' => EducationLevel::BACHELOR_DEGREE, 'income' => 5500000, 'econ' => EconomicStatus::HIGH_INCOME, 'welfare' => false],
                        ['name' => 'Kustinih', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 45, 'occupation' => 'Pedagang Toko Ciboer', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 3000000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Rangga Pratama', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 20, 'occupation' => 'Pengelola Wisata Curug', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::EMPLOYEE, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 2400000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Nabila Putri', 'role' => FamilyRole::CHILD, 'gender' => Gender::FEMALE, 'age' => 14, 'occupation' => 'Pelajar', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::MIDDLE_SCHOOL, 'income' => 0, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::SPRING_WATER],
                ],
                [
                    'kk' => '3210210202880002',
                    'addr' => 'Blok Malarhayu Girang No. 05',
                    'territory_idx' => 3, // Malarhayu Girang
                    'members' => [
                        ['name' => 'Ahmad Suhendar', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 42, 'occupation' => 'Petani Padi Organik', 'job' => JobSector::AGRICULTURE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 2800000, 'econ' => EconomicStatus::NEAR_POOR, 'welfare' => false],
                        ['name' => 'Siti Nurjanah', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 38, 'occupation' => 'Petani Kebun', 'job' => JobSector::AGRICULTURE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::MIDDLE_SCHOOL, 'income' => 1500000, 'econ' => EconomicStatus::NEAR_POOR, 'welfare' => false],
                        ['name' => 'Dimas Maulana', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 12, 'occupation' => 'Pelajar', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::ELEMENTORY_SCHOOL, 'income' => 0, 'econ' => EconomicStatus::NEAR_POOR, 'welfare' => false],
                        ['name' => 'Alifa Zahra', 'role' => FamilyRole::CHILD, 'gender' => Gender::FEMALE, 'age' => 3, 'occupation' => 'Belum Bekerja', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::NONE, 'income' => 0, 'is_toddler' => true, 'econ' => EconomicStatus::NEAR_POOR, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::SPRING_WATER],
                ],
                [
                    'kk' => '3210210305800003',
                    'addr' => 'Blok Kawungluwuk RT 01 No. 18',
                    'territory_idx' => 0, // Kawungluwuk RT 01
                    'members' => [
                        ['name' => 'Dedi Mulyadi', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 52, 'occupation' => 'Pedagang Hasil Bumi', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 4500000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Enok Suryati', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 48, 'occupation' => 'Pemilik Warung Nasi', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::MIDDLE_SCHOOL, 'income' => 2500000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Faisal Anwar', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 24, 'occupation' => 'Karyawan Swasta', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::EMPLOYEE, 'edu' => EducationLevel::ASSOCIATE_DEGREE, 'income' => 2700000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::PIPED_WATER],
                ],
                [
                    'kk' => '3210211107920004',
                    'addr' => 'Blok Babakan Awilega No. 22',
                    'territory_idx' => 6, // Awilega RT 01
                    'members' => [
                        ['name' => 'Jaja Suharja', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 35, 'occupation' => 'Pemandu Wisata & Fotografer', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 3500000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Rina Marlina', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 31, 'occupation' => 'Perajin Anyaman Bambu', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 2000000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Gilang Ramadhan', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 2, 'occupation' => 'Belum Bekerja', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::NONE, 'income' => 0, 'is_toddler' => true, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::SPRING_WATER],
                ],
                [
                    'kk' => '3210211409750005',
                    'addr' => 'Blok Lembur Kolot No. 08',
                    'territory_idx' => 5, // Ciboer RT 02
                    'members' => [
                        ['name' => 'Mang Udin Sutarman', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 58, 'occupation' => 'Buruh Tani', 'job' => JobSector::AGRICULTURE, 'emp_status' => EmploymentStatus::CASUAL_WORKER, 'edu' => EducationLevel::ELEMENTORY_SCHOOL, 'income' => 1200000, 'econ' => EconomicStatus::POOR, 'welfare' => true, 'assistance' => 'BLT Dana Desa'],
                        ['name' => 'Mak Kokom', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 54, 'occupation' => 'Buruh Tani', 'job' => JobSector::AGRICULTURE, 'emp_status' => EmploymentStatus::CASUAL_WORKER, 'edu' => EducationLevel::ELEMENTORY_SCHOOL, 'income' => 800000, 'econ' => EconomicStatus::POOR, 'welfare' => true, 'assistance' => 'PKH'],
                        ['name' => 'Wawan Hermawan', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 27, 'occupation' => 'Kuli Bangunan', 'job' => JobSector::MANUFACTURING, 'emp_status' => EmploymentStatus::CASUAL_WORKER, 'edu' => EducationLevel::MIDDLE_SCHOOL, 'income' => 1800000, 'econ' => EconomicStatus::POOR, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::UNFIT, 'fuel' => CookingFuel::WOOD_CHARCOAL, 'water' => WaterSource::SPRING_WATER],
                ],
                [
                    'kk' => '3210211512830006',
                    'addr' => 'Blok Malarhayu Hilir No. 14',
                    'territory_idx' => 2, // Malarhayu Hilir
                    'members' => [
                        ['name' => 'Cecep Kurnia', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 44, 'occupation' => 'Guru Honorer', 'job' => JobSector::GOVERMENT, 'emp_status' => EmploymentStatus::EMPLOYEE, 'edu' => EducationLevel::BACHELOR_DEGREE, 'income' => 3800000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Dewi Rosita', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 40, 'occupation' => 'Ibu Rumah Tangga', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 0, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Reza Pahlevi', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 16, 'occupation' => 'Pelajar SMA', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 0, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Annisa Rahmawati', 'role' => FamilyRole::CHILD, 'gender' => Gender::FEMALE, 'age' => 8, 'occupation' => 'Pelajar SD', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::ELEMENTORY_SCHOOL, 'income' => 0, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::PIPED_WATER],
                ],
                [
                    'kk' => '3210212003900007',
                    'addr' => 'Blok Sukamaju RT 02 No. 03',
                    'territory_idx' => 7, // Awilega RT 02
                    'members' => [
                        ['name' => 'Tatang Sukarna', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 36, 'occupation' => 'Buruh Pabrik Tekstil', 'job' => JobSector::MANUFACTURING, 'emp_status' => EmploymentStatus::EMPLOYEE, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 3200000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Iis Ismawati', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 33, 'occupation' => 'Penjual Keripik Pisang', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 1800000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Bintang Pratama', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 4, 'occupation' => 'Belum Bekerja', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::NONE, 'income' => 0, 'is_toddler' => true, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::RENTED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::PROTECTED_WELL],
                ],
                [
                    'kk' => '3210212506840008',
                    'addr' => 'Blok Kawungluwuk RT 02 No. 27',
                    'territory_idx' => 1, // Kawungluwuk RT 02
                    'members' => [
                        ['name' => 'Yayan Ruhian', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 47, 'occupation' => 'Petani Cengkeh & Kopi', 'job' => JobSector::AGRICULTURE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::MIDDLE_SCHOOL, 'income' => 2600000, 'econ' => EconomicStatus::NEAR_POOR, 'welfare' => false],
                        ['name' => 'Hj. Siti Aisyah', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 43, 'occupation' => 'Pedagang Kelontong', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 3100000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Ilham Wahyudi', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 18, 'occupation' => 'Pelajar', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 0, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::SPRING_WATER],
                ],
                [
                    'kk' => '3210212808600009',
                    'addr' => 'Blok Malarhayu Girang No. 31',
                    'territory_idx' => 3, // Malarhayu Girang
                    'members' => [
                        ['name' => 'H. Endang Suhendi', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 64, 'occupation' => 'Pensiunan / Petani', 'job' => JobSector::AGRICULTURE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::HIGH_SCHOOL, 'income' => 4000000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Hj. Rokayah', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 60, 'occupation' => 'Ibu Rumah Tangga', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::ELEMENTORY_SCHOOL, 'income' => 0, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::SPRING_WATER],
                ],
                [
                    'kk' => '3210213009950010',
                    'addr' => 'Blok Pasir Ciboer No. 04',
                    'territory_idx' => 4, // Ciboer RT 01
                    'members' => [
                        ['name' => 'Rian Hidayat', 'role' => FamilyRole::HEAD_OF_FAMILY, 'gender' => Gender::MALE, 'age' => 29, 'occupation' => 'Pengelola Homestay Ciremai', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::SELF_EMPLOYED, 'edu' => EducationLevel::BACHELOR_DEGREE, 'income' => 5000000, 'econ' => EconomicStatus::HIGH_INCOME, 'welfare' => false],
                        ['name' => 'Maya Anggraeni', 'role' => FamilyRole::SPOUSE, 'gender' => Gender::FEMALE, 'age' => 26, 'occupation' => 'Admin Keuangan Bumdes', 'job' => JobSector::TRADE_SERVICE, 'emp_status' => EmploymentStatus::EMPLOYEE, 'edu' => EducationLevel::ASSOCIATE_DEGREE, 'income' => 3200000, 'econ' => EconomicStatus::MIDDLE_INCOME, 'welfare' => false],
                        ['name' => 'Arkan Khalif', 'role' => FamilyRole::CHILD, 'gender' => Gender::MALE, 'age' => 1, 'occupation' => 'Belum Bekerja', 'job' => JobSector::OTHER, 'emp_status' => EmploymentStatus::UNPAID_WORKER, 'edu' => EducationLevel::NONE, 'income' => 0, 'is_toddler' => true, 'econ' => EconomicStatus::HIGH_INCOME, 'welfare' => false],
                    ],
                    'house' => ['ownership' => HouseOwnership::OWNED, 'condition' => HouseCondition::PROPER, 'fuel' => CookingFuel::LPG_GAS, 'water' => WaterSource::PIPED_WATER],
                ],
            ];

            $createdCitizens = [];
            $toddlers = [];

            foreach ($familyDataSeeds as $fIndex => $fSeed) {
                $family = Family::create([
                    'territory_id'       => $createdTerritories[$fSeed['territory_idx']]->id,
                    'family_card_number' => $fSeed['kk'],
                    'address_detail'     => $fSeed['addr'],
                ]);

                // Profil Rumah Keluarga
                HousingProfile::create([
                    'family_id'            => $family->id,
                    'house_ownership'      => $fSeed['house']['ownership']->value,
                    'house_condition'      => $fSeed['house']['condition']->value,
                    'floor_material'       => FloorMaterial::CERAMIC_TILE->value,
                    'wall_material'        => WallMaterial::MASONRY_BRICK->value,
                    'roof_material'        => RoofMaterial::CLAY_TILE->value,
                    'water_source'         => $fSeed['house']['water']->value,
                    'sanitation_type'      => SanitationType::PRIVATE_FLUSH_TOILET->value,
                    'cooking_fuel'         => $fSeed['house']['fuel']->value,
                    'electricity_source'   => ElectricitySource::PLN_METERED->value,
                    'electricity_capacity' => ElectricityCapacity::VA_900->value,
                ]);

                // Anggota Keluarga
                foreach ($fSeed['members'] as $mIndex => $m) {
                    $nik = '321021' . str_pad((string)($fIndex + 1), 2, '0', STR_PAD_LEFT) . str_pad((string)($mIndex + 1), 2, '0', STR_PAD_LEFT) . str_pad((string)rand(100000, 999999), 6, '0', STR_PAD_LEFT);

                    $citizen = Citizen::create([
                        'family_id'      => $family->id,
                        'id_number'      => $nik,
                        'full_name'      => $m['name'],
                        'family_role'    => $m['role']->value,
                        'gender'         => $m['gender']->value,
                        'birth_place'    => 'Majalengka',
                        'birth_date'     => Carbon::now()->subYears($m['age'])->subMonths(rand(1, 11)),
                        'religion'       => Religion::ISLAM->value,
                        'marital_status' => $m['role'] === FamilyRole::CHILD ? MaritalStatus::SINGLE->value : MaritalStatus::MARRIED->value,
                    ]);

                    $createdCitizens[] = $citizen;

                    // Education Profile
                    EducationProfile::create([
                        'citizen_id'           => $citizen->id,
                        'education_level'      => $m['edu']->value,
                        'highest_diploma'      => $m['edu']->value,
                        'school_participation' => $m['age'] < 6 ? SchoolParticipation::NOT_YET_IN_SCHOOL->value : ($m['age'] <= 18 ? SchoolParticipation::CURRENTLY_IN_SCHOOL->value : SchoolParticipation::NOT_ATTENDING_ANYMORE->value),
                    ]);

                    // Employment Profile
                    EmploymentProfile::create([
                        'citizen_id'           => $citizen->id,
                        'occupation'           => $m['occupation'],
                        'job_sector'           => $m['job']->value,
                        'employment_status'    => $m['emp_status']->value,
                        'monthly_income'       => $m['income'],
                        'economic_status'      => $m['econ']->value,
                        'is_welfare_recipient' => $m['welfare'],
                        'assistance_type'      => $m['assistance'] ?? null,
                    ]);

                    // Health Profile
                    HealthProfile::create([
                        'citizen_id'           => $citizen->id,
                        'disability_type'      => DisabilityType::NONE->value,
                        'is_pregnant'          => false,
                        'kb_method'            => ($m['role'] === FamilyRole::SPOUSE ? KbMethod::INJECTION->value : KbMethod::NONE->value),
                        'bpjs_status'          => BpjsStatus::GOVERMENT_SUBSIDIZED->value,
                    ]);

                    if (!empty($m['is_toddler'])) {
                        $toddlers[] = ['citizen' => $citizen, 'age' => $m['age']];
                    }
                }
            }

            // 5. Data Tumbuh Kembang Balita (Child Growth Logs / Stunting Monitor)
            foreach ($toddlers as $t) {
                ChildGrowthLog::create([
                    'citizen_id'         => $t['citizen']->id,
                    'measured_at'        => Carbon::now()->subMonths(1)->format('Y-m-d'),
                    'weight'             => 10.5 + ($t['age'] * 2.2),
                    'height'             => 74.0 + ($t['age'] * 8.5),
                    'measurement_method' => MeasurementMethod::RECUMBENT->value,
                    'vit_a_received'     => true,
                    'stunting_status'    => StuntingStatus::NORMAL->value,
                    'notes'              => 'Tumbuh kembang anak baik dan aktif di Posyandu Melati',
                ]);

                ChildGrowthLog::create([
                    'citizen_id'         => $t['citizen']->id,
                    'measured_at'        => Carbon::now()->format('Y-m-d'),
                    'weight'             => 10.8 + ($t['age'] * 2.2),
                    'height'             => 75.2 + ($t['age'] * 8.5),
                    'measurement_method' => MeasurementMethod::RECUMBENT->value,
                    'vit_a_received'     => true,
                    'stunting_status'    => StuntingStatus::NORMAL->value,
                    'notes'              => 'Pemantauan berkala bulanan di Posyandu Melati',
                ]);
            }

            // 6. Data Nyata UMKM Desa Bantaragung (Pariwisata, Kuliner, Pertanian Khas)
            $msmeSeeds = [
                [
                    'business_name' => 'Kedai Kopi & Teras Ciboer Pass',
                    'category' => BusinessCategory::CULINARY,
                    'revenue' => 18000000,
                    'employee' => 6,
                    'platform' => DigitalPlatformType::SOCIAL_MEDIA,
                    'capital' => CapitalSource::PERSONAL,
                    'bumdes' => BumdesPartnershipStatus::MARKETING_COOPERATION,
                ],
                [
                    'business_name' => 'Homestay Asri Bantaragung Ciremai',
                    'category' => BusinessCategory::SERVICES,
                    'revenue' => 8500000,
                    'employee' => 2,
                    'platform' => DigitalPlatformType::ECOMMERCE,
                    'capital' => CapitalSource::PERSONAL,
                    'bumdes' => BumdesPartnershipStatus::MARKETING_COOPERATION,
                ],
                [
                    'business_name' => 'Keripik Pisang & Olahan Singkong Malarhayu',
                    'category' => BusinessCategory::CULINARY,
                    'revenue' => 4500000,
                    'employee' => 3,
                    'platform' => DigitalPlatformType::SOCIAL_MEDIA,
                    'capital' => CapitalSource::PERSONAL,
                    'bumdes' => BumdesPartnershipStatus::CONSIGNMENT_PRODUCT,
                ],
                [
                    'business_name' => 'Kelompok Tani Padi Organik Bantaragung Mandiri',
                    'category' => BusinessCategory::AGRICULTURE,
                    'revenue' => 22000000,
                    'employee' => 12,
                    'platform' => DigitalPlatformType::NONE,
                    'capital' => CapitalSource::GOVERNMENT_CREDIT,
                    'bumdes' => BumdesPartnershipStatus::RAW_MATERIAL_SUPPLY,
                ],
                [
                    'business_name' => 'Bumdes Bantaragung Sejahtera (Pengelola Wisata)',
                    'category' => BusinessCategory::SERVICES,
                    'revenue' => 35000000,
                    'employee' => 15,
                    'platform' => DigitalPlatformType::SOCIAL_MEDIA,
                    'capital' => CapitalSource::GOVERNMENT_GRANT,
                    'bumdes' => BumdesPartnershipStatus::CAPITAL_INVESTMENT,
                ],
                [
                    'business_name' => 'Pusat Suvenir & Cinderamata Bambu Awilega',
                    'category' => BusinessCategory::CRAFT,
                    'revenue' => 5200000,
                    'employee' => 4,
                    'platform' => DigitalPlatformType::ECOMMERCE,
                    'capital' => CapitalSource::PERSONAL,
                    'bumdes' => BumdesPartnershipStatus::CONSIGNMENT_PRODUCT,
                ],
                [
                    'business_name' => 'Warung Nasi Liwet Sunda Teh Enok',
                    'category' => BusinessCategory::CULINARY,
                    'revenue' => 9000000,
                    'employee' => 3,
                    'platform' => DigitalPlatformType::NONE,
                    'capital' => CapitalSource::PERSONAL,
                    'bumdes' => BumdesPartnershipStatus::NONE,
                ],
                [
                    'business_name' => 'Bengkel Motor Sahabat Sindangwangi',
                    'category' => BusinessCategory::SERVICES,
                    'revenue' => 3800000,
                    'employee' => 2,
                    'platform' => DigitalPlatformType::NONE,
                    'capital' => CapitalSource::BANK_LOAN,
                    'bumdes' => BumdesPartnershipStatus::NONE,
                ],
            ];

            foreach ($msmeSeeds as $mIdx => $mSeed) {
                Msme::create([
                    'citizen_id'                 => $createdCitizens[$mIdx % count($createdCitizens)]->id,
                    'business_name'              => $mSeed['business_name'],
                    'business_category'          => $mSeed['category']->value,
                    'license_number'             => 'NIB-321021' . rand(10000000, 99999999),
                    'employee_count'             => $mSeed['employee'],
                    'monthly_revenue'            => $mSeed['revenue'],
                    'legal_entity_type'          => LegalEntityType::LIMITED_PARTNERSHIP->value,
                    'uses_digital_payment'       => true,
                    'digital_platform_type'      => $mSeed['platform']->value,
                    'capital_source'             => $mSeed['capital']->value,
                    'is_environmentally_friendly'=> true,
                    'bumdes_partnership_status'  => $mSeed['bumdes']->value,
                ]);
            }

            // 7. Data Infrastruktur & Fasilitas Nyata di Desa Bantaragung
            $infraSeeds = [
                ['name' => 'Kantor Balai Desa Bantaragung', 'type' => FacilityType::GOVERMENT, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2018, 'fund' => 'Alokasi Dana Desa (ADD)'],
                ['name' => 'Puskesmas Pembantu (Pustu) Bantaragung', 'type' => FacilityType::HEALTH, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2019, 'fund' => 'APBD Kabupaten Majalengka'],
                ['name' => 'Posyandu Melati Dusun Kawungluwuk', 'type' => FacilityType::HEALTH, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2021, 'fund' => 'Dana Desa'],
                ['name' => 'SD Negeri Bantaragung 1', 'type' => FacilityType::EDUCATION, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2012, 'fund' => 'Dinas Pendidikan'],
                ['name' => 'Masjid Jami Al-Hidayah Bantaragung', 'type' => FacilityType::WORSHIP, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2017, 'fund' => 'Swadaya Masyarakat & APBD'],
                ['name' => 'Jalur Wisata Aspal Ciboer Pass - Cipeuteuy', 'type' => FacilityType::ROAD, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2022, 'fund' => 'Bantuan Provinsi Jawa Barat'],
                ['name' => 'Jalan Usaha Tani Blok Malarhayu', 'type' => FacilityType::ROAD, 'cond' => ConditionInfrastructure::DAMAGED_LIGHT, 'year' => 2020, 'fund' => 'Dana Desa'],
                ['name' => 'Saluran Irigasi Sawah Terasering Ciboer', 'type' => FacilityType::IRRIGATION, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2021, 'fund' => 'Kementerian PUPR'],
                ['name' => 'Bale Sawala Dusun Awilega', 'type' => FacilityType::GOVERMENT, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2020, 'fund' => 'Dana Desa'],
                ['name' => 'Jembatan Penghubung Sindangwangi - Bantaragung', 'type' => FacilityType::BRIDGE, 'cond' => ConditionInfrastructure::GOOD, 'year' => 2019, 'fund' => 'APBD Provinsi'],
            ];

            foreach ($infraSeeds as $infra) {
                Infrastructure::create([
                    'facility_name'     => $infra['name'],
                    'facility_type'     => $infra['type']->value,
                    'condition'         => $infra['cond']->value,
                    'construction_year' => $infra['year'],
                    'funding_source'    => $infra['fund'],
                ]);
            }
        });
    }
}
