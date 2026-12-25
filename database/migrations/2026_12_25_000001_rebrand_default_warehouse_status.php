<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->rename('Tiba di warehouse ENCOER', 'Tiba di warehouse Jajanan Lotus');
    }

    public function down(): void
    {
        $this->rename('Tiba di warehouse Jajanan Lotus', 'Tiba di warehouse ENCOER');
    }

    private function rename(string $previous, string $next): void
    {
        DB::table('status_definitions')->where('code', 'arrived_gbu')->where('label', $previous)->update(['label' => $next]);
    }
};
