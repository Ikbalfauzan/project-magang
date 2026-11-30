<?php

namespace Database\Seeders;

use App\Models\Reklame;
use Illuminate\Database\Seeder;

class ReklameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Centered around Alun-Alun Karawang, Karawang Barat, Jawa Barat (-6.31030, 107.29317)
        $items = [
            [
                'owner_name' => 'IQBAL',
                'size' => '3 x 4 x 1 muka',
                'latitude' => -6.3100000,
                'longitude' => 107.2933200,
                'address' => 'Jl. Kertabumi, Alun-Alun Karawang (Data Dummy)',
                'notes' => 'Billboard vertikal sisi timur Alun-Alun',
            ],
            [
                'owner_name' => 'ANDI PRATAMA',
                'size' => '5 x 10 x 2 muka',
                'latitude' => -6.3106500,
                'longitude' => 107.2927200,
                'address' => 'Simpang Masjid Agung Karawang (Data Dummy)',
                'notes' => 'Reklame dua muka menghadap utara-selatan',
            ],
            [
                'owner_name' => 'ILHAM',
                'size' => '4 x 4 x 1 muka',
                'latitude' => -6.3111500,
                'longitude' => 107.2934200,
                'address' => 'Jl. Tuparev Awal, Karawang Kulon (Data Dummy)',
                'notes' => 'Sesuai contoh sketsa (± 100 m dari titik pusat)',
            ],
            [
                'owner_name' => 'BAYU',
                'size' => '4 x 6 x 2 muka',
                'latitude' => -6.3095500,
                'longitude' => 107.2939700,
                'address' => 'Sudut Utara Jl. Dewi Sartika, Karawang (Data Dummy)',
                'notes' => 'Neon box tiang tunggal',
            ],
            [
                'owner_name' => 'SITI RAHMA',
                'size' => '2 x 3 x 1 muka',
                'latitude' => -6.3094500,
                'longitude' => 107.2923500,
                'address' => 'Kawasan Pertokoan Karawang Kulon (Data Dummy)',
                'notes' => 'Papan reklame toko',
            ],
            [
                'owner_name' => 'BUDI SANTOSO',
                'size' => '6 x 12 x 2 muka',
                'latitude' => -6.3118000,
                'longitude' => 107.2931700,
                'address' => 'Jl. Tuparev Selatan (Luar Area 200m)',
                'notes' => 'Titik uji di luar kotak 200m × 200m',
            ],
            [
                'owner_name' => 'CV MAJU JAYA',
                'size' => '4 x 8 x 1 muka',
                'latitude' => -6.3088000,
                'longitude' => 107.2948700,
                'address' => 'Jl. Ahmad Yani, Karawang (Luar Area 200m)',
                'notes' => 'Titik uji di luar kotak 200m × 200m',
            ],
            [
                'owner_name' => 'PT SINAR ABADI',
                'size' => '8 x 4 x 2 muka',
                'latitude' => -6.3127000,
                'longitude' => 107.2955700,
                'address' => 'Simpang Jl. Niaga Karawang (Luar Area 200m)',
                'notes' => 'Titik uji di luar kotak 200m × 200m',
            ],
        ];

        Reklame::query()->truncate();

        foreach ($items as $item) {
            Reklame::query()->create($item);
        }
    }
}
