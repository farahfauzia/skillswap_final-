<?php

namespace Database\Seeders;

use App\Models\ReportType;
use Illuminate\Database\Seeder;

class ReportTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'Spam',
            'Penipuan',
            'Konten Tidak Pantas',
            'Perilaku Tidak Sopan',
            'Akun Palsu',
            'Lainnya',
        ];

        foreach ($types as $name) {
            ReportType::create(compact('name'));
        }
    }
}
