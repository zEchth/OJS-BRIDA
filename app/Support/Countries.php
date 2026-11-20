<?php

namespace App\Support;

class Countries
{
    /** @return array<string, string> kode ISO 3166-1 alpha-2 => nama */
    public static function all(): array
    {
        return [
            'ID' => 'Indonesia',
            'MY' => 'Malaysia',
            'SG' => 'Singapura',
            'BN' => 'Brunei Darussalam',
            'TH' => 'Thailand',
            'PH' => 'Filipina',
            'VN' => 'Vietnam',
            'TL' => 'Timor Leste',
            'AU' => 'Australia',
            'NZ' => 'Selandia Baru',
            'JP' => 'Jepang',
            'KR' => 'Korea Selatan',
            'CN' => 'Tiongkok',
            'IN' => 'India',
            'PK' => 'Pakistan',
            'BD' => 'Bangladesh',
            'SA' => 'Arab Saudi',
            'AE' => 'Uni Emirat Arab',
            'EG' => 'Mesir',
            'TR' => 'Turki',
            'NL' => 'Belanda',
            'DE' => 'Jerman',
            'FR' => 'Prancis',
            'GB' => 'Britania Raya',
            'US' => 'Amerika Serikat',
            'CA' => 'Kanada',
        ];
    }
}
