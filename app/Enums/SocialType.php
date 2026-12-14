<?php

namespace App\Enums;

enum SocialType: string
{
    case RELIGION = 'religion';
    case SCHOOL_PARTICIPATION = 'school_participation';
    case EDUCATION_LEVEL = 'education_level';
    case HIGHEST_DIPLOMA = 'highest_diploma';
    case WELFARE_ASSISTANCE = 'welfare_assistance';
    case SANITATION = 'sanitation_type';
    case WATER_SOURCE = 'water_source';
    case ELECTRICITY_SOURCE = 'electricity_source';
    case ELECTRICITY_CAPACITY = 'electricity_capacity';

    public function chartType(): string
    {
        return match ($this) {
            self::RELIGION,
            self::EDUCATION_LEVEL,
            self::HIGHEST_DIPLOMA,
            self::WELFARE_ASSISTANCE,
            self::SANITATION,
            self::WATER_SOURCE,
            self::ELECTRICITY_SOURCE,
            self::ELECTRICITY_CAPACITY => 'bar',

            self::SCHOOL_PARTICIPATION => 'donut',
        };
    }

    public function labels(): array
    {
        return match ($this) {
            self::RELIGION => [
                'Islam',
                'Kristen (Protestan)',
                'Katolik',
                'Hindu',
                'Buddha',
                'Khonghucu',
                'Lainnya'
            ],
            self::SCHOOL_PARTICIPATION => [
                'Belum / Tidak Sekolah',
                'Sedang Sekolah',
                'Tidak Sekolah Lagi',
                'Data Belum Tersedia',
            ],
            self::EDUCATION_LEVEL => [
                'Tidak Sekolah',
                'SD / Sederajat',
                'SMP / Sederajat',
                'SMA / Sederajat',
                'Diploma (D1/D2/D3)',
                'Sarjana (S1/D4)',
                'Pascasarjana (S2/S3)',
                'Data Belum Tersedia',
            ],
            self::HIGHEST_DIPLOMA => [
                'Tanpa Ijazah',
                'Ijazah SD',
                'Ijazah SMP',
                'Ijazah SMA',
                'Ijazah PT / Diploma'
            ],
            self::WELFARE_ASSISTANCE => [
                'PKH',
                'BLT Dana Desa',
                'Bansos Pangan',
                'KIP / Beasiswa',
                'Lainnya'
            ],
            self::WATER_SOURCE => [
                'Air Leding (PAM/PDAM)',
                'Sumur Terlindungi',
                'Sumur Bor/Pompa',
                'Mata Air',
                'Air Sungai/Hujan'
            ],
            self::ELECTRICITY_SOURCE => [
                'PLN Meteran (Pasca/Prabayar)',
                'PLN Non-Meteran',
                'Non-PLN (Mandiri/Solar)',
                'Tidak Ada Penerangan/Listrik'
            ],
            self::ELECTRICITY_CAPACITY => [
                'Listrik PLN 450 VA',
                'Listrik PLN 900 VA',
                'Listrik PLN >= 1300 VA',
                'Non-PLN',
                'Tidak Ada Listrik'
            ],
            self::SANITATION => [
                'Jamban Sendiri',
                'Jamban Bersama',
                'Jamban Cemplung/Cubluk',
                'Tidak Ada Toilet'
            ],
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::RELIGION             => 'Agama',
            self::SCHOOL_PARTICIPATION  => 'Partisipasi Sekolah',
            self::EDUCATION_LEVEL      => 'Jenjang Pendidikan',
            self::HIGHEST_DIPLOMA      => 'Ijazah Terakhir',
            self::WELFARE_ASSISTANCE    => 'Bantuan Sosial',
            self::WATER_SOURCE          => 'Sumber Air',
            self::ELECTRICITY_SOURCE    => 'Sumber Energi Penerangan',
            self::ELECTRICITY_CAPACITY  => 'Kapasitas Daya Listrik',
            self::SANITATION           => 'Fasilitas BAB',
        };
    }
}
