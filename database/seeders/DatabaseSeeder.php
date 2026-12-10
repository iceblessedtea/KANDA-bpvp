<?php

namespace Database\Seeders;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@bpvpkendari.go.id'],
            [
                'name' => 'Admin BPVP Kendari',
                'nip' => '198501012010011001',
                'position' => 'Pengelola Sistem',
                'role' => 'admin',
                'is_active' => true,
                'password' => Hash::make('admin12345'),
            ]
        );

        $rapatCategory = Category::firstOrCreate(
            ['slug' => 'rapat'],
            [
                'name' => 'Rapat',
                'form_type' => 'rapat',
                'color' => 'blue',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $tamuCategory = Category::firstOrCreate(
            ['slug' => 'tamu-perusahaan'],
            [
                'name' => 'Tamu Perusahaan',
                'form_type' => 'tamu',
                'color' => 'amber',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $lainnyaCategory = Category::firstOrCreate(
            ['slug' => 'kegiatan-lainnya'],
            [
                'name' => 'Kegiatan Lainnya',
                'form_type' => 'lainnya',
                'color' => 'emerald',
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        // Contoh data operasional khusus environment local (AC-06)
        if (app()->isLocal() && Agenda::count() === 0) {
            $staff1 = User::firstOrCreate(
                ['email' => 'staff@bpvpkendari.go.id'],
                [
                    'name' => 'Staf Pelatihan (Contoh)',
                    'nip' => '199204152019031004',
                    'position' => 'Staf Penyelenggaraan Pelatihan',
                    'role' => 'staff',
                    'is_active' => true,
                    'password' => Hash::make('staff12345'),
                ]
            );

            $staff2 = User::firstOrCreate(
                ['email' => 'pemberdayaan@bpvpkendari.go.id'],
                [
                    'name' => 'Staf Pemberdayaan (Contoh)',
                    'nip' => '199408212020122007',
                    'position' => 'Staf Pemberdayaan dan Penempatan',
                    'role' => 'staff',
                    'is_active' => true,
                    'password' => Hash::make('staff12345'),
                ]
            );

            $today = Carbon::now('Asia/Makassar');

            $meetingAgenda = Agenda::create([
                'user_id' => $staff1->id,
                'category_id' => $rapatCategory->id,
                'title' => 'Rapat Koordinasi Persiapan Pelatihan Berbasis Kompetensi Batch II',
                'location' => 'Ruang Rapat Utama Lt. 2 BPVP Kendari',
                'started_at' => $today->copy()->setTime(9, 0),
                'ended_at' => $today->copy()->setTime(11, 0),
            ]);

            $meetingAgenda->meeting()->create([
                'chairperson' => 'Kepala BPVP Kendari',
                'participants' => "Koordinator Penyelenggaraan Pelatihan\nSubkoordinator Pemberdayaan\nInstruktur Kejuruan Las\nInstruktur Kejuruan Listrik",
                'discussion' => "Pembahasan jadwal seleksi peserta pelatihan Batch II, kesiapan bahan praktik bengkel, serta jadwal pembukaan kelas baru di awal bulan depan.",
                'decisions' => "1. Seleksi wawancara dilaksanakan minggu depan selama dua hari.\n2. Pengadaan bahan praktik las diselesaikan maksimal Jumat.",
                'follow_ups' => "Tim penyelenggaraan menyusun daftar penguji wawancara dan mengirim surat undangan ke instruktur.",
            ]);

            $guestAgenda = Agenda::create([
                'user_id' => $staff2->id,
                'category_id' => $tamuCategory->id,
                'title' => 'Kunjungan Tim Rekrutmen Mitra Industri Nikel Sulawesi Tenggara',
                'location' => 'Ruang Layanan Kemitraan BPVP Kendari',
                'started_at' => $today->copy()->setTime(13, 30),
                'ended_at' => $today->copy()->setTime(15, 0),
            ]);

            $guestAgenda->guestVisit()->create([
                'company_name' => 'PT Mitra Smelter Sultra (Data Contoh)',
                'representative_name' => 'Perwakilan HRD Mitra',
                'representative_contact' => '0811-0000-0000 / rekrutmen@contoh.invalid',
                'representative_position' => 'HR Recruitment Lead',
                'purpose' => 'Penjajakan kerja sama penyerapan alumni kejuruan pengelasan dan teknik listrik industri untuk penempatan kawasan industri Morosi.',
                'has_job_vacancy' => true,
            ]);

            $guestAgenda->jobVacancies()->createMany([
                [
                    'position' => 'Welder SMAW 3G/4G',
                    'quota' => 15,
                    'qualifications' => 'Alumni BPVP Kendari kejuruan Las, memiliki sertifikat kompetensi BNSP, bersedia bekerja sistem shift.',
                    'work_location' => 'Kawasan Industri Morosi, Konawe',
                    'deadline' => $today->copy()->addDays(21)->toDateString(),
                ],
                [
                    'position' => 'Teknisi Instalasi Listrik Industri',
                    'quota' => 8,
                    'qualifications' => 'Lulusan pelatihan Listrik Industri, memahami panel kontrol motor 3 fasa, sehat jasmani.',
                    'work_location' => 'Konawe, Sulawesi Tenggara',
                    'deadline' => $today->copy()->addDays(21)->toDateString(),
                ],
            ]);

            $otherAgenda = Agenda::create([
                'user_id' => $admin->id,
                'category_id' => $lainnyaCategory->id,
                'title' => 'Pengecekan Kesiapan Peralatan Workshop Otomotif',
                'location' => 'Workshop Teknik Otomotif BPVP Kendari',
                'started_at' => $today->copy()->setTime(15, 30),
                'ended_at' => $today->copy()->setTime(16, 30),
            ]);

            $otherAgenda->otherActivity()->create([
                'description' => 'Inventarisasi berkala alat ukur dan kelengkapan K3 pada ruang praktik otomotif sebelum sesi praktik dimulai.',
                'result' => 'Seluruh alat ukur utama berfungsi baik; 2 unit helm pelindung dijadwalkan penggantian.',
            ]);

            // Contoh agenda kemarin (untuk memudahkan uji tampilan kalender tanggal sebelumnya)
            $yesterdayAgenda = Agenda::create([
                'user_id' => $staff1->id,
                'category_id' => $rapatCategory->id,
                'title' => 'Evaluasi Kehadiran Peserta Pelatihan Pekan Pertama',
                'location' => 'Ruang Rapat Bidang Pelatihan BPVP Kendari',
                'started_at' => $today->copy()->subDay()->setTime(10, 0),
                'ended_at' => $today->copy()->subDay()->setTime(11, 30),
            ]);

            $yesterdayAgenda->meeting()->create([
                'chairperson' => 'Koordinator Penyelenggaraan Pelatihan',
                'participants' => "Staf Penyelenggaraan Pelatihan\nInstruktur Kejuruan Las\nInstruktur Kejuruan Otomotif",
                'discussion' => 'Rekapitulasi kehadiran peserta pelatihan pekan pertama dan penjadwalan pendampingan bagi peserta yang izin.',
                'decisions' => 'Daftar hadir harian diverifikasi setiap pukul 16.00 WITA.',
                'follow_ups' => 'Koordinasi wali kelas untuk peserta yang absen dua hari berturut-turut.',
            ]);
        }
    }
}
