<?php

namespace Database\Seeders;

use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\Petugas;
use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | DATA PROGRAM
        |--------------------------------------------------------------------------
        | Format:
        | Nama, Mitra, Jenis, Tanggal Mulai, Durasi,
        | Nilai Kontrak, DP (%), Pelunasan, Petugas, Honor, Warna, Koordinat
        |
        | Warna hanya digunakan untuk program Desember.
        */

        $programs = [

            // JANUARI
            ['Fundamental Computer Networking', 'Institut Teknologi Bandung', 'pelatihan', '2026-01-06', 2, 12500000, 30, true, 'Rafi Nugraha', 650000, null, ['latitude' => -6.8879172, 'longitude' => 107.6117594]],
            ['IT Support and Troubleshooting', 'CyberLabs', 'ujk', '2026-01-15', 1, 8500000, 25, true, 'Fikri Ramadhan', 450000, null, ['latitude' => -6.9536, 'longitude' => 107.6645]],
            ['Introduction to Database Systems', 'Sagara Technology', 'pelatihan', '2026-01-26', 3, 18000000, 40, true, 'Nadia Kartika', 850000, null, ['latitude' => -6.9746, 'longitude' => 107.6301]],

            // FEBRUARI
            ['Web Development Fundamentals', 'Telkom University', 'pelatihan', '2026-02-04', 2, 15000000, 20, true, 'Maya Lestari', 700000, null, ['latitude' => -6.9746, 'longitude' => 107.6301]],
            ['Computer Hardware Certification', 'Jabar Digital Service', 'ujk', '2026-02-13', 1, 9500000, 35, true, 'Bima Setiawan', 500000, null, ['latitude' => -6.90265, 'longitude' => 107.61878]],
            ['Digital Data Management', 'Dinas Komunikasi dan Informatika Kota Sukabumi', 'pelatihan', '2026-02-25', 3, 21000000, 30, true, 'Rafi Nugraha', 950000, null, ['latitude' => -6.9225, 'longitude' => 106.929]],

            // MARET
            ['Python Programming Fundamentals', 'PT QADR Tech Solutions', 'pelatihan', '2026-03-05', 2, 16500000, 25, true, 'Fikri Ramadhan', 800000, null, ['latitude' => -6.906, 'longitude' => 106.923]],
            ['Network Infrastructure Administration', 'Universitas Bina Sarana Informatika Kampus Sukabumi', 'ujk', '2026-03-16', 1, 11000000, 40, true, 'Maya Lestari', 550000, null, ['latitude' => -6.9153433805, 'longitude' => 106.9051772216]],
            ['Cloud Computing Essentials', 'Universitas Muhammadiyah Sukabumi', 'pelatihan', '2026-03-26', 3, 23500000, 30, true, 'Nadia Kartika', 1100000, null, ['latitude' => -6.9189488, 'longitude' => 106.9341722]],

            // APRIL
            ['UI/UX Design Fundamentals', 'STMIK Pasim Al-Fath', 'pelatihan', '2026-04-06', 2, 14000000, 20, true, 'Bima Setiawan', 600000, null, ['latitude' => -6.919, 'longitude' => 106.927]],
            ['Linux System Administration', 'Universitas Siliwangi', 'ujk', '2026-04-16', 1, 12000000, 35, true, 'Fikri Ramadhan', 750000, null, ['latitude' => -7.350022, 'longitude' => 108.222709]],
            ['Cybersecurity Awareness Training', 'SMK Negeri 1 Tasikmalaya', 'pelatihan', '2026-04-27', 3, 22000000, 30, true, 'Rafi Nugraha', 900000, null, ['latitude' => -7.3078, 'longitude' => 108.217]],

            // MEI
            ['Microsoft Excel for Business Analytics', 'Universitas Muhammadiyah Tasikmalaya', 'pelatihan', '2026-05-05', 1, 7500000, 25, true, 'Nadia Kartika', 400000, null, ['latitude' => -7.3702981, 'longitude' => 108.2311678]],
            ['Junior Web Programmer Certification', 'SMK Negeri 4 Tasikmalaya', 'ujk', '2026-05-14', 2, 17500000, 40, true, 'Maya Lestari', 850000, null, ['latitude' => -7.33, 'longitude' => 108.2541]],
            ['Artificial Intelligence Fundamentals', 'STMIK Tasikmalaya', 'pelatihan', '2026-05-26', 3, 24000000, 30, true, 'Bima Setiawan', 1200000, null, ['latitude' => -7.3076873, 'longitude' => 108.2064164]],

            // JUNI
            ['Digital Marketing Technology', 'IPB University', 'pelatihan', '2026-06-04', 2, 13500000, 20, true, 'Fikri Ramadhan', 600000, null, ['latitude' => -6.5586, 'longitude' => 106.7251]],
            ['Database Management Certification', 'PT Bonet Utama', 'ujk', '2026-06-15', 1, 10500000, 35, true, 'Rafi Nugraha', 500000, null, ['latitude' => -6.558, 'longitude' => 106.806]],
            ['Advanced Power BI Analytics', 'Universitas Pakuan', 'pelatihan', '2026-06-25', 3, 19500000, 30, true, 'Nadia Kartika', 950000, null, ['latitude' => -6.599264, 'longitude' => 106.812095]],

            // JULI
            ['Full Stack Development', 'Sekolah Vokasi IPB', 'pelatihan', '2026-07-06', 2, 22500000, 40, true, 'Bima Setiawan', 1100000, null, ['latitude' => -6.601, 'longitude' => 106.801]],
            ['Fiber Optic Network Installation', 'Universitas Ibn Khaldun Bogor', 'ujk', '2026-07-15', 1, 13000000, 25, true, 'Maya Lestari', 700000, null, ['latitude' => -6.5612502, 'longitude' => 106.7920612]],
            ['Information System Management', 'Institut Teknologi Bandung', 'pelatihan', '2026-07-27', 3, 18500000, 30, true, 'Rafi Nugraha', 850000, null, ['latitude' => -6.8879172, 'longitude' => 107.6117594]],

            // AGUSTUS
            ['Mobile Application Development', 'CyberLabs', 'pelatihan', '2026-08-05', 2, 20000000, 35, true, 'Fikri Ramadhan', 1000000, null, ['latitude' => -6.9536, 'longitude' => 107.6645]],
            ['Computer Network Security', 'Sagara Technology', 'ujk', '2026-08-14', 1, 14500000, 20, true, 'Nadia Kartika', 750000, null, ['latitude' => -6.9746, 'longitude' => 107.6301]],
            ['Data Science and Visualization', 'Telkom University', 'pelatihan', '2026-08-25', 3, 25000000, 40, true, 'Bima Setiawan', 1250000, null, ['latitude' => -6.9746, 'longitude' => 107.6301]],

            // SEPTEMBER
            ['Internet of Things Development', 'Jabar Digital Service', 'pelatihan', '2026-09-04', 2, 17000000, 25, true, 'Maya Lestari', 800000, null, ['latitude' => -6.90265, 'longitude' => 107.61878]],
            ['IT Infrastructure Management', 'Dinas Komunikasi dan Informatika Kota Sukabumi', 'ujk', '2026-09-15', 1, 11500000, 30, true, 'Rafi Nugraha', 550000, null, ['latitude' => -6.9225, 'longitude' => 106.929]],
            ['Advanced Laravel Development', 'PT QADR Tech Solutions', 'pelatihan', '2026-09-25', 3, 23000000, 35, true, 'Fikri Ramadhan', 1150000, null, ['latitude' => -6.906, 'longitude' => 106.923]],

            // OKTOBER
            ['Machine Learning Fundamentals', 'Universitas Bina Sarana Informatika Kampus Sukabumi', 'pelatihan', '2026-10-05', 2, 21500000, 30, true, 'Nadia Kartika', 1050000, null, ['latitude' => -6.9153433805, 'longitude' => 106.9051772216]],
            ['Computer Operating System Certification', 'Universitas Muhammadiyah Sukabumi', 'ujk', '2026-10-15', 1, 9000000, 20, true, 'Maya Lestari', 450000, null, ['latitude' => -6.9189488, 'longitude' => 106.9341722]],
            ['Enterprise Database Administration', 'STMIK Pasim Al-Fath', 'pelatihan', '2026-10-26', 3, 24000000, 40, true, 'Bima Setiawan', 1200000, null, ['latitude' => -6.919, 'longitude' => 106.927]],

            // NOVEMBER
            ['DevOps and CI/CD Fundamentals', 'Universitas Siliwangi', 'pelatihan', '2026-11-04', 2, 19000000, 25, true, 'Fikri Ramadhan', 900000, null, ['latitude' => -7.350022, 'longitude' => 108.222709]],
            ['Cloud Security Administration', 'SMK Negeri 1 Tasikmalaya', 'ujk', '2026-11-13', 1, 15500000, 35, true, 'Rafi Nugraha', 750000, null, ['latitude' => -7.3078, 'longitude' => 108.217]],
            ['Advanced Network Engineering', 'Universitas Muhammadiyah Tasikmalaya', 'pelatihan', '2026-11-20', 3, 22500000, 30, true, 'Maya Lestari', 1100000, null, ['latitude' => -7.3702981, 'longitude' => 108.2311678]],
            ['Business Intelligence Development', 'SMK Negeri 4 Tasikmalaya', 'ujk', '2026-11-27', 1, 12500000, 20, false, 'Nadia Kartika', 650000, null, ['latitude' => -7.33, 'longitude' => 108.2541]],

            // DESEMBER - WARNA KALENDER AKTIF
            ['Data Science and Analytics', 'STMIK Tasikmalaya', 'pelatihan', '2026-12-01', 2, 14500000, 30, true, 'Rafi Nugraha', 750000, 13, ['latitude' => -7.3076873, 'longitude' => 108.2064164]],
            ['Advanced Spreadsheet Management', 'IPB University', 'ujk', '2026-12-03', 1, 8500000, 25, true, 'Fikri Ramadhan', 450000, 4, ['latitude' => -6.5586, 'longitude' => 106.7251]],
            ['Artificial Intelligence for Business', 'PT Bonet Utama', 'pelatihan', '2026-12-05', 2, 18500000, 40, true, 'Nadia Kartika', 950000, 14, ['latitude' => -6.558, 'longitude' => 106.806]],
            ['Computer Hardware Engineering', 'Universitas Pakuan', 'ujk', '2026-12-07', 1, 11000000, 20, true, 'Maya Lestari', 550000, 6, ['latitude' => -6.599264, 'longitude' => 106.812095]],
            ['Laravel Web Application Development', 'Sekolah Vokasi IPB', 'pelatihan', '2026-12-09', 2, 22000000, 35, true, 'Bima Setiawan', 1100000, 2, ['latitude' => -6.601, 'longitude' => 106.801]],
            ['Digital Marketing Analytics', 'Universitas Ibn Khaldun Bogor', 'ujk', '2026-12-11', 1, 12500000, 30, true, 'Fikri Ramadhan', 650000, 0, ['latitude' => -6.5612502, 'longitude' => 106.7920612]],
            ['IT Professional Communication', 'Institut Teknologi Bandung', 'pelatihan', '2026-12-13', 2, 9500000, 25, true, 'Rafi Nugraha', 500000, 8, ['latitude' => -6.8879172, 'longitude' => 107.6117594]],
            ['Linux Server Administration', 'CyberLabs', 'ujk', '2026-12-15', 1, 16000000, 40, true, 'Fikri Ramadhan', 850000, 13, ['latitude' => -6.9536, 'longitude' => 107.6645]],
            ['UI/UX Design and Prototyping', 'Sagara Technology', 'pelatihan', '2026-12-17', 2, 17500000, 30, false, 'Nadia Kartika', 900000, 4, ['latitude' => -6.9746, 'longitude' => 107.6301]],
            ['Computer Network Infrastructure', 'Telkom University', 'ujk', '2026-12-19', 1, 13500000, 20, false, 'Maya Lestari', 700000, 14, ['latitude' => -6.9746, 'longitude' => 107.6301]],
            ['Artificial Intelligence Fundamentals', 'Jabar Digital Service', 'pelatihan', '2026-12-21', 2, 19500000, 35, false, 'Bima Setiawan', 1000000, 6, ['latitude' => -6.90265, 'longitude' => 107.61878]],
            ['Database Management Systems', 'Dinas Komunikasi dan Informatika Kota Sukabumi', 'ujk', '2026-12-23', 1, 11500000, 25, false, 'Maya Lestari', 600000, 2, ['latitude' => -6.9225, 'longitude' => 106.929]],
            ['Cloud Computing Infrastructure', 'PT QADR Tech Solutions', 'pelatihan', '2026-12-25', 2, 20500000, 40, false, 'Rafi Nugraha', 1050000, 0, ['latitude' => -6.906, 'longitude' => 106.923]],
            ['Full Stack Web Development', 'Universitas Bina Sarana Informatika Kampus Sukabumi', 'ujk', '2026-12-27', 1, 18000000, 30, false, 'Fikri Ramadhan', 950000, 8, ['latitude' => -6.9153433805, 'longitude' => 106.9051772216]],
            ['Cybersecurity and Ethical Hacking', 'Universitas Muhammadiyah Sukabumi', 'pelatihan', '2026-12-29', 2, 24000000, 35, false, 'Nadia Kartika', 1200000, 13, ['latitude' => -6.9189488, 'longitude' => 106.9341722]],
            ['Fiber Optic Network Engineering', 'STMIK Pasim Al-Fath', 'ujk', '2026-12-31', 1, 14000000, 25, false, 'Fikri Ramadhan', 700000, 4, ['latitude' => -6.919, 'longitude' => 106.927]],
        ];

        foreach ($programs as $data) {

            [
                $nama,
                $namaMitra,
                $jenis,
                $tanggalMulai,
                $durasi,
                $nilaiKontrak,
                $dpPersen,
                $pelunasanLunas,
                $namaPetugas,
                $honor,
                $warna
            ] = $data;

            $koordinat = $data[11] ?? null;

            if ($koordinat === null) {
                throw new \RuntimeException("Koordinat belum diisi untuk program: {$nama}");
            }

            $mitra = Mitra::query()
                ->where('nama', $namaMitra)
                ->firstOrFail();

            $petugas = Petugas::query()
                ->where('nama', $namaPetugas)
                ->firstOrFail();

            $tanggalMulai = Carbon::parse($tanggalMulai);

            // Durasi dihitung termasuk tanggal mulai.
            $tanggalSelesai = $tanggalMulai->copy()
                ->addDays($durasi - 1);

            $jatuhTempoDp = $tanggalMulai->copy()->subDays(7);

            $jatuhTempoPelunasan = $tanggalSelesai->copy()
                ->addDays(14);

            $nominalDp = (int) round(
                $nilaiKontrak * $dpPersen / 100
            );

            $programSelesai = $tanggalSelesai->lt(today());

            $status = $programSelesai
                ? 'selesai'
                : (
                    $tanggalMulai->lte(today())
                        ? 'berjalan'
                        : 'direncanakan'
                );

            $programAttributes = [
                'mitra_id' => $mitra->id,
                'jenis' => $jenis,
                'tanggal_mulai' => $tanggalMulai->toDateString(),
                'tanggal_selesai' => $tanggalSelesai->toDateString(),
                'jam' => '08:00-16:00',
                'lokasi' => $mitra->alamat,
                'status' => $status,
                'sertifikat_tanggal' => $programSelesai
                    ? $tanggalSelesai->copy()->addDays(7)->toDateString()
                    : null,
                'highlight_color' => $warna,
            ];

            $programAttributes['latitude'] = $koordinat['latitude'];
            $programAttributes['longitude'] = $koordinat['longitude'];

            $program = Program::updateOrCreate(
                ['nama' => $nama],
                $programAttributes,
            );

            // HONOR PETUGAS
            $program->petugas()->sync([
                $petugas->id => [
                    'honor' => $honor,
                    'status_honor' => $programSelesai
                        ? 'terbayar'
                        : 'belum',
                    'honor_tanggal_dibayar' => $programSelesai
                        ? $tanggalSelesai->toDateString()
                        : null,
                    'highlight_color' => null,
                ],
            ]);

            // PEMBAYARAN
            $pembayaran = Pembayaran::updateOrCreate(
                ['program_id' => $program->id],
                [
                    'skema' => 1,
                    'nilai_kontrak' => $nilaiKontrak,
                    'nominal_dp' => $nominalDp,
                ],
            );

            // TERMIN UANG MUKA
            $pembayaran->termin()->updateOrCreate(
                ['nama' => 'Uang Muka'],
                [
                    'jatuh_tempo' => $jatuhTempoDp->toDateString(),
                    'tanggal_dibayar' => $jatuhTempoDp->toDateString(),
                    'nominal' => $nominalDp,
                    'status' => 'lunas',
                ],
            );

            // TERMIN PELUNASAN
            $nominalPelunasan = $nilaiKontrak - $nominalDp;

            $pembayaran->termin()->updateOrCreate(
                ['nama' => 'Pelunasan'],
                [
                    'jatuh_tempo' => $jatuhTempoPelunasan->toDateString(),
                    'tanggal_dibayar' => $pelunasanLunas
                        ? $jatuhTempoPelunasan->copy()->addDays(2)->toDateString()
                        : null,
                    'nominal' => $nominalPelunasan,
                    'status' => $pelunasanLunas
                        ? 'lunas'
                        : 'belum',
                ],
            );
        }
    }
}
