<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Lotus
{
    public const FANDOMS = ['LADS', 'Genshin', 'HSR', 'Anime'];
    public const CATALOG_LOCATIONS = ['PO' => 'Pre-order', 'CN' => 'Ready CN', 'INA' => 'Ready INA'];
    public const MERCH = ['fanmerch' => 'Fanmerch', 'official' => 'Official merch'];
    public const PROOF_STAGES = ['co' => 'Proof CO', 'cn' => 'Arrived CN', 'ina' => 'Arrived INA'];
    public const PROOF_UPLOAD_LIMIT = 10;
    public const SIZES = ['small', 'medium', 'big'];

    public static function setting(string $key): ?string
    {
        return DB::table('lotus_settings')->where('key', $key)->value('value');
    }

    public static function qrisFee(int $amount, bool $split = false): int
    {
        return $amount > 500000 && !$split ? intdiv($amount * 3 + 500, 1000) : 0;
    }
}
