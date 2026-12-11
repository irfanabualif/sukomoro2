<?php

namespace Database\Seeders;

use App\Models\OrgPosition;
use App\Models\Setting;
use App\Models\StaffMember;
use Illuminate\Database\Seeder;

/**
 * Data awal SMP Negeri 2 Sukomoro, disalin dari Bahan_Profil_Sekolah.pdf
 * (papan Profil Sekolah, Visi Misi, Struktur Organisasi, Data Guru dan Pegawai Agustus 2026,
 * dan Jadwal Pelajaran Semester Ganjil 2026/2027).
 *
 * Sengaja TIDAK disalin: tempat/tanggal lahir, nomor Karpeg, NPWP, golongan, dan TMT
 * (data pribadi kepegawaian). NIP disimpan tetapi tidak tampil sampai diverifikasi sekolah.
 */
class SchoolProfileSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $staff = $this->staff();
        $this->structure($staff);
    }

    private function settings(): void
    {
        $values = [
            'identity' => [
                'name' => 'SMP Negeri 2 Sukomoro',
                'short_name' => 'SMPN 2 Sukomoro',
                'monogram' => 'S2',
                'status' => 'Negeri',
                'level' => 'Sekolah Menengah Pertama',
                'nss' => '201 251 001 052',
                'npsn' => null,
                'accreditation' => null,
                'founded_year' => 1982,
                'sk_number' => '0299/O/1982',
                'sk_date' => '1982-10-09',
                'study_time' => 'Pagi',
                'building' => 'Milik sendiri',
                'logo_path' => null,
            ],
            'contact' => [
                'street' => null,
                'village' => 'Tambakmas',
                'district' => 'Sukomoro',
                'regency' => 'Kabupaten Magetan',
                'province' => 'Jawa Timur',
                'postal_code' => '63391',
                'phone' => '(0351) 892893',
                'whatsapp' => null,
                'email' => null,
                'hours' => 'Senin–Jumat, 07.00–15.00',
                'maps_query' => 'SMP Negeri 2 Sukomoro, Tambakmas, Sukomoro, Magetan',
            ],
            'social' => [
                'instagram' => null,
                'tiktok' => null,
                'facebook' => null,
                'youtube' => null,
            ],
            'hero' => [
                'eyebrow' => 'Sekolah negeri sejak 1982',
                'title' => 'Berbudi pekerti luhur,',
                'highlight' => 'unggul dalam prestasi',
                'subtitle' => 'Berteknologi kreatif dan berbudaya lingkungan, di Desa Tambakmas, Kecamatan Sukomoro, Kabupaten Magetan.',
            ],
            'vision' => 'Mewujudkan Sekolah yang Berbudi Pekerti Luhur, Unggul dalam Prestasi, Berteknologi Kreatif dan Berbudaya Lingkungan.',
            'vision_indicators' => [
                'Terwujudnya murid yang memiliki perilaku santun, berakhlak mulia, dan berpegang teguh pada nilai-nilai agama serta norma sosial.',
                'Terwujudnya murid yang berprestasi baik akademik maupun non akademik.',
                'Terwujudnya pembelajaran berbasis ilmu pengetahuan dan teknologi.',
                'Terwujudnya pendidikan yang mengembangkan keterampilan abad 21.',
                'Terwujudnya sekolah ramah anak dan anti perundungan.',
                'Terwujudnya generasi emas, sehat tanpa narkoba.',
                'Terwujudnya lingkungan sekolah yang bersih, asri, dan nyaman untuk pembelajaran.',
            ],
            'missions' => [
                'Menciptakan individu yang memiliki nilai-nilai moral dan etika luhur, serta berperilaku baik dalam kehidupan sehari-hari.',
                'Meningkatkan prestasi akademik maupun non akademik.',
                'Menciptakan individu yang terampil dalam teknologi, mampu memanfaatkan teknologi digital untuk pembelajaran.',
                'Menciptakan murid dengan keterampilan, pengetahuan, dan nilai-nilai yang relevan untuk menghadapi tantangan dan memanfaatkan peluang di era digital dan globalisasi.',
                'Menciptakan lingkungan belajar yang aman, nyaman, dan bebas dari segala bentuk perundungan.',
                'Menciptakan individu yang sadar akan bahaya narkoba dan mampu mengambil keputusan dengan bijak.',
                'Menciptakan lingkungan sekolah yang kondusif, sehat, dan menyenangkan bagi seluruh warga sekolah.',
            ],
            'goals' => [
                'Terbentuknya individu yang berbudi pekerti luhur, bertanggung jawab, jujur, adil, dan berakhlak mulia.',
                'Tercapainya prestasi dalam kompetisi akademik dan non akademik tingkat kabupaten maupun provinsi.',
                'Terlaksananya pembelajaran yang aktif, inovatif, kreatif, efektif, dan menyenangkan dengan pendekatan saintifik.',
                'Terciptanya insan yang produktif, inovatif, dan berdaya saing tinggi dalam menghadapi tantangan global.',
                'Terciptanya lingkungan sekolah yang aman, nyaman, dan bebas dari segala bentuk perundungan.',
                'Terlaksananya pembelajaran dan pengembangan diri yang terintegrasi dengan Pendidikan Lingkungan Hidup dan P4GN (Pencegahan, Pemberantasan, Penyalahgunaan, dan Peredaran Gelap Narkoba).',
                'Terwujudnya karakter warga sekolah yang berbudi pekerti luhur, bersih dari narkoba melalui program pembiasaan dan program 7K.',
            ],
            'programs' => [
                ['icon' => 'flag', 'title' => 'Upacara & pembiasaan pagi', 'description' => 'Upacara bendera setiap Senin dan kegiatan pembiasaan pukul 07.00–07.15 di hari lainnya.'],
                ['icon' => 'book', 'title' => 'Tahfidz', 'description' => 'Kegiatan kokurikuler menghafal Al-Qur\'an yang terjadwal setiap pekan.'],
                ['icon' => 'sparkle', 'title' => 'Jumat Bermakna', 'description' => 'Bergilir tiap pekan: literasi, bersih lingkungan, sehat, aksi bergizi, dan religi.'],
                ['icon' => 'users', 'title' => 'Pembinaan guru wali', 'description' => 'Pendampingan rutin setiap murid oleh guru wali untuk karakter dan belajar.'],
                ['icon' => 'puzzle', 'title' => 'Projek lintas disiplin', 'description' => 'Belajar melalui projek yang memadukan beberapa mata pelajaran sekaligus.'],
                ['icon' => 'tent', 'title' => 'Pramuka & ekstrakurikuler', 'description' => 'Pramuka setiap Jumat dan ekstrakurikuler pukul 14.20–15.00 untuk mengembangkan minat bakat.'],
            ],
            'jumat_bermakna' => ['Literasi', 'Berling', 'Sehat', 'Aksi Bergizi', 'Religi'],
            'display' => [
                'show_nip' => false,
            ],
        ];

        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** @return array<string, StaffMember> */
    private function staff(): array
    {
        $rows = [
            // key, nama, jenis, status, NIP, mapel (guru) / jabatan (tendik), pendidikan
            ['siti', 'Siti Nurhasanah, M.Pd.', 'teacher', 'PNS', '197105072008012017', 'Kepala Sekolah', 'S2 Bahasa Inggris'],
            ['wahid', 'Wahid Ansori, S.Pd.', 'teacher', 'PNS', '196902021996011001', 'Bahasa Inggris', 'S1 Bahasa Inggris'],
            ['anik', 'Anik Nurhayati, S.Pd.', 'teacher', 'PNS', '196708032008012013', 'Matematika', 'S1 Matematika'],
            ['purwantini', 'Purwantini, S.Pd.', 'teacher', 'PNS', '197007292009012001', 'Bahasa Jawa', 'S1 Bahasa Jawa'],
            ['rina', 'Rina Juni Rahaju, S.E.', 'teacher', 'PNS', '197206132008012004', 'Ilmu Pengetahuan Sosial', 'S1 IPS'],
            ['nina', 'Nina Desy Kartikasari, S.Pd.', 'teacher', 'PNS', '199012012020122008', 'Bimbingan Konseling, Bahasa Indonesia', 'S1 Bimbingan Konseling'],
            ['wawan', 'Wawan Yudianto, S.Pd.', 'teacher', 'PNS', '199611112020121005', 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'S1 Pendidikan Jasmani'],
            ['dessy', 'Dessy Herawati, S.Pd.', 'teacher', 'PPPK', '199712182024212033', 'Pendidikan Pancasila', 'S1 PKn'],
            ['amalia', 'Amalia Nur Latifah, S.Pd.', 'teacher', 'PPPK', '199804032024212013', 'Informatika, Koding dan Kecerdasan Artifisial', 'S1 Pendidikan Biologi'],
            ['anggun', 'Anggun Frista Utami, S.Pd.', 'teacher', 'PPPK', '200001192024212007', 'Prakarya', 'S1 Pendidikan Kimia'],
            ['siswiyati', 'Siswiyati, S.Pd.I.', 'teacher', 'PPPK', '198512062025212013', 'Pendidikan Agama Islam, Bahasa Indonesia', 'S1 Pendidikan Agama Islam'],
            ['rachma', 'Rachma Setya Ardhina, S.Pd.', 'teacher', 'PPPK', '199102262025212019', 'Ilmu Pengetahuan Alam', 'S1 Pendidikan Biologi'],
            ['sulistiya', 'Sulistiya Hadi', 'staff', 'PPPK', '197107162025211001', 'Pustakawan', 'SMA IPA'],
            ['suwito', 'Suwito', 'staff', 'PPPK', null, 'Koordinator Tata Usaha', 'SMK Perkantoran'],
            ['bibit', 'Bibit Mulyani', 'staff', 'PPPK', '198610112025212039', 'Operator Dapodik', 'SMK Perkantoran'],
            ['susanti', 'Susanti', 'staff', 'PPPK', '198102142025212012', 'Pengadministrasi Umum', 'SMK Manajemen Bisnis'],
            ['ageng', 'Ageng Setiawan', 'staff', 'PTT', null, 'Tenaga Pelaksana', 'SMK Listrik'],
        ];

        $models = [];
        foreach ($rows as $i => [$key, $name, $type, $status, $nip, $headline, $education]) {
            $models[$key] = StaffMember::create([
                'name' => $name,
                'type' => $type,
                'employment_status' => $status,
                'nip' => $nip,
                'show_nip' => false,
                'subjects' => $type === 'teacher' ? $headline : null,
                'position' => $type === 'staff' ? $headline : null,
                'education' => $education,
                'sort_order' => ($i + 1) * 10,
                'is_visible' => true,
            ]);
        }

        return $models;
    }

    /** @param array<string, StaffMember> $s */
    private function structure(array $s): void
    {
        $positions = [
            ['leadership', 'Kepala Sekolah', 'siti'],
            ['committee', 'Ketua Komite', null, 'Muhamad Rifai H'],
            ['vice', 'Kaur Kurikulum', 'dessy'],
            ['vice', 'Kaur Kesiswaan', 'rina'],
            ['vice', 'Kaur Humas', 'purwantini'],
            ['vice', 'Kaur Sarana Prasarana', 'wahid'],
            ['administration', 'Koordinator Tata Usaha', 'suwito'],
            ['administration', 'Operator Dapodik', 'bibit'],
            ['administration', 'Pengadministrasi Umum', 'susanti'],
            ['administration', 'Administrasi Kesiswaan', 'suwito'],
            ['administration', 'Pustakawan', 'sulistiya'],
            ['administration', 'Tenaga Pelaksana', 'ageng'],
            ['homeroom', 'Wali Kelas VII', 'nina'],
            ['homeroom', 'Wali Kelas VIII', 'anik'],
            ['homeroom', 'Wali Kelas IX A', 'anggun'],
            ['counselor', 'Bimbingan Konseling', 'nina'],
            ['counselor', 'TIK', 'amalia'],
        ];

        foreach ($positions as $i => $p) {
            OrgPosition::create([
                'group' => $p[0],
                'title' => $p[1],
                'staff_member_id' => $p[2] ? $s[$p[2]]->id : null,
                'person_name' => $p[3] ?? null,
                'sort_order' => ($i + 1) * 10,
            ]);
        }
    }
}
