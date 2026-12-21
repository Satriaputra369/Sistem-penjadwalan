<?php

namespace Database\Seeders;

use App\Models\Mitra;
use Illuminate\Database\Seeder;

class MitraSeeder extends Seeder
{
    public function run(): void
    {
        $mitras = [

            // =====================================
            // BANDUNG (5 MITRA)
            // =====================================

            [
                'nama' => 'Institut Teknologi Bandung',
                'jenis' => 'Sekolah',
                'pic' => 'Andika Firmansyah',
                'whatsapp' => '081290004101',
                'alamat' => 'Jl. Ganesha No. 10, Lb. Siliwangi, Coblong, Kota Bandung, Jawa Barat 40132',
            ],
            [
                'nama' => 'CyberLabs',
                'jenis' => 'Perusahaan',
                'pic' => 'Putri Amelia',
                'whatsapp' => '082190004102',
                'alamat' => 'Jl. Terusan Mars Utara III No. 8D, Manjahlega, Bandung Kidul, Kota Bandung, Jawa Barat 40267',
            ],
            [
                'nama' => 'Sagara Technology',
                'jenis' => 'Perusahaan',
                'pic' => 'Rizky Ramadhan',
                'whatsapp' => '085790004103',
                'alamat' => 'Jl. Telekomunikasi No. 1, Sukapura, Dayeuhkolot, Kabupaten Bandung, Jawa Barat 40257',
            ],
            [
                'nama' => 'Telkom University',
                'jenis' => 'Sekolah',
                'pic' => 'Maya Safitri',
                'whatsapp' => '087890004104',
                'alamat' => 'Jl. Telekomunikasi No. 1, Sukapura, Dayeuhkolot, Kabupaten Bandung, Jawa Barat 40257',
            ],
            [
                'nama' => 'Jabar Digital Service',
                'jenis' => 'Instansi',
                'pic' => 'Reza Maulana',
                'whatsapp' => '081390004105',
                'alamat' => 'Jl. Diponegoro No. 22, Citarum, Bandung Wetan, Kota Bandung, Jawa Barat 40115',
            ],

            // =====================================
            // SUKABUMI (5 MITRA)
            // =====================================

            [
                'nama' => 'Dinas Komunikasi dan Informatika Kota Sukabumi',
                'jenis' => 'Instansi',
                'pic' => 'Dewi Lestari',
                'whatsapp' => '083890004106',
                'alamat' => 'Jl. Syamsudin SH No. 25, Cikole, Kota Sukabumi, Jawa Barat 43113',
            ],
            [
                'nama' => 'PT QADR Tech Solutions',
                'jenis' => 'Perusahaan',
                'pic' => 'Farhan Akbar',
                'whatsapp' => '081290004107',
                'alamat' => 'Jl. Ciaul Pasir No. 10, Cisarua, Cikole, Kota Sukabumi, Jawa Barat 43115',
            ],
            [
                'nama' => 'Universitas Bina Sarana Informatika Kampus Sukabumi',
                'jenis' => 'Sekolah',
                'pic' => 'Anisa Rahmawati',
                'whatsapp' => '082190004108',
                'alamat' => 'Jl. Raya Cemerlang No. 8, Sukakarya, Warudoyong, Kota Sukabumi, Jawa Barat 43135',
            ],
            [
                'nama' => 'Universitas Muhammadiyah Sukabumi',
                'jenis' => 'Sekolah',
                'pic' => 'Bagas Setiawan',
                'whatsapp' => '085790004109',
                'alamat' => 'Jl. Syamsudin SH No. 50, Cikole, Kota Sukabumi, Jawa Barat 43113',
            ],
            [
                'nama' => 'STMIK Pasim Al-Fath',
                'jenis' => 'Sekolah',
                'pic' => 'Nabila Putri',
                'whatsapp' => '087890004110',
                'alamat' => 'Jl. Otto Iskandardinata No. 23, Kebonjati, Cikole, Kota Sukabumi, Jawa Barat 43112',
            ],

            // =====================================
            // TASIKMALAYA (5 MITRA)
            // =====================================

            [
                'nama' => 'Universitas Siliwangi',
                'jenis' => 'Sekolah',
                'pic' => 'Ardiansyah Putra',
                'whatsapp' => '081390004111',
                'alamat' => 'Jl. Siliwangi No. 24, Kahuripan, Tawang, Kota Tasikmalaya, Jawa Barat 46115',
            ],
            [
                'nama' => 'SMK Negeri 1 Tasikmalaya',
                'jenis' => 'Sekolah',
                'pic' => 'Siti Nurhaliza',
                'whatsapp' => '083890004112',
                'alamat' => 'Jl. Mancogeh No. 26, Nagarasari, Cipedes, Kota Tasikmalaya, Jawa Barat 46132',
            ],
            [
                'nama' => 'Universitas Muhammadiyah Tasikmalaya',
                'jenis' => 'Sekolah',
                'pic' => 'Deni Kurniawan',
                'whatsapp' => '081290004113',
                'alamat' => 'Jl. Tamansari KM 2, Mulyasari, Tamansari, Kota Tasikmalaya, Jawa Barat 46196',
            ],
            [
                'nama' => 'SMK Negeri 4 Tasikmalaya',
                'jenis' => 'Sekolah',
                'pic' => 'Fitri Handayani',
                'whatsapp' => '082190004114',
                'alamat' => 'Jl. Depok, Sukamenak, Purbaratu, Kota Tasikmalaya, Jawa Barat 46196',
            ],
            [
                'nama' => 'STMIK Tasikmalaya',
                'jenis' => 'Sekolah',
                'pic' => 'Yoga Pratama',
                'whatsapp' => '085790004115',
                'alamat' => 'Panyingkiran, Indihiang, Kota Tasikmalaya, Jawa Barat 46151',
            ],

            // =====================================
            // BOGOR (5 MITRA)
            // =====================================

            [
                'nama' => 'IPB University',
                'jenis' => 'Sekolah',
                'pic' => 'Rani Oktaviani',
                'whatsapp' => '087890004116',
                'alamat' => 'Jl. Raya Dramaga, Babakan, Dramaga, Kabupaten Bogor, Jawa Barat 16680',
            ],
            [
                'nama' => 'PT Bonet Utama',
                'jenis' => 'Perusahaan',
                'pic' => 'Fajar Ramadhan',
                'whatsapp' => '081390004117',
                'alamat' => 'Plaza Indah Bogor Blok B2, Jl. Sholeh Iskandar, Kedungbadak, Tanah Sareal, Kota Bogor, Jawa Barat 16164',
            ],
            [
                'nama' => 'Universitas Pakuan',
                'jenis' => 'Sekolah',
                'pic' => 'Nanda Saputra',
                'whatsapp' => '083890004118',
                'alamat' => 'Jl. Pakuan, Tegallega, Bogor Tengah, Kota Bogor, Jawa Barat 16129',
            ],
            [
                'nama' => 'Sekolah Vokasi IPB',
                'jenis' => 'Sekolah',
                'pic' => 'Vina Maharani',
                'whatsapp' => '081290004119',
                'alamat' => 'Jl. Kumbang No. 14, Babakan, Bogor Tengah, Kota Bogor, Jawa Barat 16128',
            ],
            [
                'nama' => 'Universitas Ibn Khaldun Bogor',
                'jenis' => 'Sekolah',
                'pic' => 'Ilham Maulana',
                'whatsapp' => '082190004120',
                'alamat' => 'Jl. KH. Sholeh Iskandar KM. 2, Kedungbadak, Tanah Sareal, Kota Bogor, Jawa Barat 16164',
            ],

        ];

        foreach ($mitras as $mitra) {
            Mitra::updateOrCreate(
                ['nama' => $mitra['nama']],
                $mitra
            );
        }
    }
}
