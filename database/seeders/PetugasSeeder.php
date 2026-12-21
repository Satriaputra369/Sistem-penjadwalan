<?php

namespace Database\Seeders;

use App\Models\Petugas;
use Illuminate\Database\Seeder;

class PetugasSeeder extends Seeder
{
    public function run(): void
    {
        $petugas = [
            // 6 PETUGAS LAMA
            [
                'nama' => 'Rafi Nugraha',
                'peran' => 'instruktur',
                'peran_kedua' => 'asesor',
                'kontak' => '6281290004201',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Nadia Kartika',
                'peran' => 'instruktur',
                'peran_kedua' => 'asesor',
                'kontak' => '6282190004202',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Bima Setiawan',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6285790004203',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Nisa Rahmawati',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6287890004204',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Fikri Ramadhan',
                'peran' => 'asesor',
                'peran_kedua' => null,
                'kontak' => '6281390004205',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Maya Lestari',
                'peran' => 'asesor',
                'peran_kedua' => null,
                'kontak' => '6283890004206',
                'user_id' => null,
                'foto_profil' => null,
            ],

            // 15 PETUGAS BARU
            [
                'nama' => 'Andika Firmansyah',
                'peran' => 'instruktur',
                'peran_kedua' => 'asesor',
                'kontak' => '6281290004207',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Putri Amelia',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6282190004208',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Rizky Ramadhan',
                'peran' => 'instruktur',
                'peran_kedua' => 'asesor',
                'kontak' => '6285790004209',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Maya Safitri',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6287890004210',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Reza Maulana',
                'peran' => 'instruktur',
                'peran_kedua' => 'asesor',
                'kontak' => '6281390004211',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Dewi Anggraini',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6283890004212',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Farhan Akbar',
                'peran' => 'instruktur',
                'peran_kedua' => 'asesor',
                'kontak' => '6281290004213',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Anisa Rahmawati',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6282190004214',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Bagas Setiawan',
                'peran' => 'asesor',
                'peran_kedua' => null,
                'kontak' => '6285790004215',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Nabila Putri',
                'peran' => 'asesor',
                'peran_kedua' => null,
                'kontak' => '6287890004216',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Dimas Prakoso',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6281390004217',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Salsa Maharani',
                'peran' => 'instruktur',
                'peran_kedua' => 'asesor',
                'kontak' => '6283890004218',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Fajar Hidayat',
                'peran' => 'asesor',
                'peran_kedua' => null,
                'kontak' => '6281290004219',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Intan Permatasari',
                'peran' => 'instruktur',
                'peran_kedua' => null,
                'kontak' => '6282190004220',
                'user_id' => null,
                'foto_profil' => null,
            ],
            [
                'nama' => 'Yoga Pratama',
                'peran' => 'asesor',
                'peran_kedua' => null,
                'kontak' => '6285790004221',
                'user_id' => null,
                'foto_profil' => null,
            ],
        ];

        foreach ($petugas as $dataPetugas) {
            Petugas::updateOrCreate(
                ['nama' => $dataPetugas['nama']],
                $dataPetugas
            );
        }
    }
}
