# Laporan Implementasi Z-Score dan K-Means

Tanggal: 19 Desember 2026

## Ringkasan

Fitur analisis algoritma ditambahkan tanpa mengganti statistik yang sudah ada. HAZ dihitung sebagai hasil turunan dari pengukuran tinggi/panjang menurut umur, sedangkan status stunting yang tersimpan secara manual tetap dipertahankan. K-means mengelompokkan wilayah menggunakan indikator numerik lintas pilar yang datanya tersedia dan lengkap.

## Perubahan

- Perhitungan HAZ menggunakan rumus LMS, penyesuaian panjang/tinggi 0,7 cm untuk metode ukur yang berbeda dari standar umur, serta batas usia di bawah 60 bulan dan rentang plausibilitas -6 sampai +6.
- Referensi LMS bulanan WHO untuk anak laki-laki dan perempuan tersedia di [`who_lhfa_lms.csv`](../resources/data/who_lhfa_lms.csv), dengan sumber dan batas penggunaannya dicatat di [`who_lhfa_lms_source.txt`](../resources/data/who_lhfa_lms_source.txt). Usia dihitung dalam hari, lalu parameter LMS diinterpolasi linear di antara baris bulanan.
- Halaman baru **Statistik > Ringkasan Data Wilayah** merangkum perkiraan pertumbuhan anak per wilayah dan pengelompokan wilayah. Istilah pada halaman dibuat lebih mudah dipahami operator; detail rumus dan metode tetap dijelaskan di laporan teknis ini. Detail penduduk menampilkan estimasi HAZ per pengukuran, metode ukur yang tercatat, dan status stunting manual secara terpisah.
- K-means menggunakan rasio ketergantungan usia, pendidikan maksimal SMP, proporsi penerima bantuan sosial, proporsi rumah tidak layak, UMKM per 1.000 penduduk, serta prevalensi HAZ di bawah -2 jika datanya lengkap. Nilai fitur distandardisasi; fitur konstan dan fitur yang tidak lengkap di semua wilayah dikecualikan tanpa imputasi.
- Jumlah cluster dipilih memakai silhouette pada rentang k=2 sampai min(4, n-1), dengan inisialisasi centroid farthest-first yang deterministik.
- Infrastruktur tidak dimasukkan ke clustering per wilayah karena tabel saat ini tidak menghubungkan fasilitas dengan RT/RW.

## Audit kompatibilitas dan keamanan

- Tidak ada migrasi database, perubahan skema, perubahan kontrak simpan, atau penimpaan status stunting manual.
- Route baru tetap berada di middleware `auth` dan role `admin,operator`; statistik lama tetap dapat diakses melalui route dan menu sebelumnya.
- Hasil halaman analisis ditampilkan agregat per wilayah. Hasil per individu hanya ditampilkan pada halaman detail penduduk yang sudah dibatasi aksesnya.
- Data pengukuran yang tidak memenuhi syarat ditandai “belum dapat dihitung” atau “di luar batas plausibilitas”; tidak dikonversi menjadi nilai normal.

## Hasil validasi

### Otomatis

- Tes terarah algoritma, agama, dan regresi P1: **16 tes lulus, 70 assertion lulus**.
- Setelah detail RT/RW diringkas dalam panel buka-tutup, `AlgorithmAnalysisTest`: **2 tes lulus, 34 assertion lulus**.
- Laravel Pint (`--test`) untuk file PHP yang berubah: **lulus**.
- Kompilasi view Blade (`php artisan view:cache`): **lulus**.
- Route `dashboard.statistics.algorithms`: **terdaftar** dan berada di grup autentikasi/role.

### Playwright

Pengujian sebelumnya dilakukan pada server lokal dengan database SQLite terpisah dan data sintetis:

- Login admin uji dan navigasi melalui menu Statistik ke halaman Analisis Algoritma berhasil.
- Pada viewport desktop 1280x900, halaman menampilkan 3 wilayah, 3 pengukuran HAZ valid, 2 cluster, dan silhouette 0,667.
- Pada viewport 390x844, judul dan tabel tetap dapat diakses; tidak ditemukan overflow horizontal dokumen.
- Halaman detail penduduk menampilkan HAZ -0,02 untuk data sintetis, metode “Terlentang”, dan status manual “Belum diisi”. Modal detail juga menandai status sebagai input manual.
- Tidak ada error JavaScript halaman pada pemeriksaan browser.

Data sintetis tersebut hanya memvalidasi alur UI dan algoritme; bukan bukti kinerja atau hasil penelitian.

Catatan: pemeriksaan Playwright di atas dilakukan sebelum perombakan tampilan ringkasan naratif pada 19 Desember 2026. Untuk revisi terbaru, tes feature memeriksa respons halaman, isi ringkasan, dan tombol tabel; kompilasi Blade juga lulus. Pemeriksaan visual browser terbaru belum selesai karena halaman lokal mengarahkan ke login.

## Snapshot data lokal saat validasi

Snapshot ini diambil **sebelum** data demo lama diganti dengan simulasi Pondokpanjang: tersedia 8 wilayah dan 4 pengukuran HAZ valid. K-means dapat menghasilkan 4 cluster dengan silhouette 0,594 dari fitur yang tersedia, tetapi fitur prevalensi HAZ dikecualikan karena hanya tersedia pada 4 dari 8 wilayah. Data lokal mungkin mencakup data demonstrasi/seeder dan ukuran ini terlalu terbatas untuk menyatakan cluster mewakili kondisi populasi.

## Data uji lokal: simulasi Pondokpanjang

Pada 20 Desember 2026, seeder simulasi dijalankan pada database `local` tanpa migrasi atau penghapusan akun. Data individu yang sebelumnya digunakan untuk demo Bantaragung telah diganti; akun tetap dipertahankan.

| Data | Jumlah |
|---|---:|
| Warga simulasi | 6.740 |
| Keluarga simulasi | 2.105 |
| Wilayah RT simulasi | 48 |
| Wilayah RW simulasi | 21 |
| Catatan pertumbuhan sintetis | 384 |
| Catatan pertumbuhan per RT | 8 |

Angka agregat yang menjadi acuan berasal dari [portal statistik Desa Pondokpanjang](https://www.pondokpanjang.id/statistik-penduduk): portal mencantumkan 6.740 penduduk, 2.105 KK, 48 RT, 21 RW, serta 487 penduduk dan 150 KK pada filter RT 001. Angka ini belum diverifikasi secara independen dengan pemerintah desa atau BPS. Portal juga menunjukkan ketidaksesuaian: beranda menyebut 137 wilayah RT/RW, daftar RT memiliki label yang berulang dalam format berbeda (misalnya RT 01 dan RT 001), dan filter RT 001 menampilkan “1 RT · 6 RW”.

**Seluruh rekam individu di database adalah sintetis, bukan data penduduk yang diunduh dari portal.** Nama, NIK/KK dummy, alamat, profil individu, data pengukuran, UMKM, serta fasilitas dibuat untuk simulasi. Angka agregat portal hanya digunakan sebagai acuan jumlah tertentu; distribusi rinci per RT dan atribut yang tidak tersedia dilengkapi secara sintetis. Semua 384 catatan pertumbuhan ditandai `SIMULASI`, dibagi rata delapan per RT, dan hanya dimaksudkan untuk menguji alur serta cakupan HAZ. Hasilnya bukan prevalensi stunting, gambaran kesehatan, atau temuan penelitian tentang Pondokpanjang.

Validasi setelah seeding memastikan 6.740 warga, 2.105 keluarga, 48 RT, 384 catatan pertumbuhan, cakupan HAZ pada seluruh 48 RT, dan ketersediaan clustering K-means. Tes juga memastikan tiap RT memiliki tepat delapan pengukuran sintetis.

## Batasan penting

1. Referensi LMS yang dipakai bersifat bulanan dan diinterpolasi. Hasil dapat berbeda dari WHO Anthro, sehingga labelnya adalah estimasi HAZ dan tidak boleh dipakai sebagai diagnosis klinis.
2. Pengujian belum membandingkan rentang usia dan kasus ekstrem secara menyeluruh dengan WHO Anthro resmi. Referensi dataset ini dan implementasinya perlu ditinjau sebelum digunakan pada keputusan layanan kesehatan.
3. Status manual pada form tetap menjadi alur lama; HAZ tidak otomatis mengubah atau menyinkronkannya.
4. Clustering complete-case memakai fitur yang lengkap untuk semua wilayah. Fitur dengan data kosong di salah satu wilayah tidak dipakai; fitur konstan juga dikeluarkan. Ini menghindari imputasi, tetapi dapat mengurangi jumlah pilar yang berkontribusi.
5. Tidak ada relasi infrastruktur-ke-wilayah pada model saat ini; mengulang total infrastruktur desa pada setiap wilayah akan menghasilkan data keliru, sehingga tidak dilakukan.
6. Hasil clustering bersifat eksploratif. Silhouette tidak membuktikan bahwa pemisahan cluster bermakna secara substantif, terutama pada jumlah wilayah yang sedikit.

## Dasar regulasi dan klasifikasi pertumbuhan

- Perpres No. 72 Tahun 2021 mendefinisikan stunting sebagai gangguan pertumbuhan dan perkembangan akibat kekurangan gizi kronis dan infeksi berulang, ditandai panjang/tinggi badan di bawah standar yang ditetapkan Menteri Kesehatan. Perpres ini tidak menetapkan angka ambang Z-score sendiri.
- Permenkes No. 2 Tahun 2020 tentang Standar Antropometri Anak menetapkan penggunaan indeks panjang/tinggi badan menurut umur (PB/U atau TB/U) untuk anak usia 0 sampai 60 bulan dan kategori sangat pendek, pendek, normal, serta tinggi. Implementasi mengikuti batas: `< -3 SD`, `-3 sampai < -2 SD`, `-2 sampai +3 SD`, dan `> +3 SD`. Aplikasi saat ini membatasi perhitungan sampai sebelum 60 bulan.
- Aplikasi menghitung perkiraan tinggi menurut umur dari tinggi/panjang badan, umur, jenis kelamin, metode ukur, dan acuan LMS; berat badan dicatat pada log pertumbuhan namun tidak digunakan untuk indeks PB/U atau TB/U. Hasil aplikasi tetap bukan diagnosis dan belum identik dengan WHO Anthro karena acuan bulanan diinterpolasi.
- Permendagri No. 7 Tahun 2026 tentang Penerbitan Kartu Identitas Anak mendefinisikan KIA untuk anak di bawah 17 tahun dan belum kawin, serta mencantumkan NIK sebagai elemen KIA. Antarmuka tetap menyimpan NIK yang sama pada data warga, bukan membuat nomor KIA terpisah.

Sumber resmi:

- [Perpres No. 72 Tahun 2021 — Percepatan Penurunan Stunting (BPK)](https://peraturan.bpk.go.id/Details/174964/perpres-no-72-tahun-2021)
- [Permenkes No. 2 Tahun 2020 — Standar Antropometri Anak (BPK)](https://peraturan.bpk.go.id/Details/152505/permenkes-no-2-tahun-2020)
- [Permendagri No. 7 Tahun 2026 — Penerbitan Kartu Identitas Anak (BPK)](https://peraturan.bpk.go.id/Details/358818/permendagri-no-7-tahun-2026-penerbitan-kartu-identitas-anak)

## Saran sebelum digunakan sebagai hasil penelitian

- Validasi implementasi HAZ terhadap WHO Anthro menggunakan kasus uji non-pribadi dari seluruh rentang usia dan metode pengukuran; jika diperlukan ketelitian yang sama, gunakan referensi harian yang sumber dan lisensinya sudah ditinjau.
- Laporkan jumlah sampel, cakupan tiap fitur, nilai silhouette, fitur yang dikeluarkan, serta sifat eksploratif cluster.
- Kumpulkan data yang lebih lengkap dan representatif sebelum menafsirkan hasil per wilayah.
- Jika infrastruktur perlu masuk ke clustering wilayah, tambahkan relasi wilayah yang eksplisit dan proses pemetaan data lama secara terverifikasi terlebih dahulu.

## Revisi tampilan setelah evaluasi

- Halaman analisis ditata sebagai ringkasan naratif per desa; tabel angka rinci dan kelengkapan data dibuka lewat tombol **Lihat tabel**.
- Label kelompok kini diringkas dari indikator centroid kelompok yang paling berbeda dari rata-rata data. Label menjelaskan pola relatif, bukan peringkat atau kategori resmi.
- Bagian agama tidak lagi menawarkan pilihan **Lainnya** untuk input baru dan tidak menampilkan kategori tersebut pada grafik. Nilai lama tetap didukung di enum/validasi agar rekam data lama tidak rusak; grafik utama hanya menghitung enam nilai agama yang didukung dan nilai Buddha memakai nilai enum database `budha`.
- Form NIK memberi petunjuk bahwa NIK anak tercantum pada KIA; NIK tetap wajib dan tidak ada kolom/nomor KIA terpisah.
- Form catatan pertumbuhan menjelaskan bahwa tinggi/panjang menjadi masukan hitung HAZ, sedangkan berat badan tetap tercatat tetapi tidak digunakan untuk indeks tinggi menurut umur.
- Ringkasan HAZ membedakan rentang `-2 SD` hingga `+3 SD` dari kategori tinggi di atas `+3 SD`, mengikuti kategori Permenkes 2/2020.
- Label pola K-means diambil dari paling banyak dua indikator dengan penyimpangan centroid setidaknya `0,25` simpangan baku dari rata-rata. Label hanya deskripsi relatif dan bukan klasifikasi resmi.
- Ringkasan pengukuran menampilkan hasil untuk semua RT/RW melalui panel **Lihat Detail** agar halaman utama tetap ringkas. Panel merangkum jumlah di bawah acuan, dalam rentang, di atas acuan, serta catatan yang belum dapat dinilai; notasi SD teknis tidak ditampilkan.

## Temuan, konfirmasi, dan tindakan

| Masukan/dugaan masalah | Yang dikonfirmasi | Tindakan |
|---|---|---|
| Anak tanpa KTP/NIK perlu pilihan KIA dan batas umur yang sesuai | Form penduduk meminta NIK 16 digit. Permendagri 7/2026 menetapkan KIA untuk anak di bawah 17 tahun dan belum kawin; NIK tercantum pada KIA. “Rata-rata umur pemilik NIK” bukan ambang KIA. | NIK tetap menjadi satu-satunya nomor tersimpan dan wajib diisi; form menambahkan petunjuk agar operator mengisi NIK yang tercantum pada KIA. Tidak menambahkan nomor KIA terpisah atau mengubah skema data. |
| Pilihan agama “Lainnya” perlu dihapus | Nilai `other` telah ada sebagai enum/database lama. Query statistik sebelumnya memakai `others` dan `buddha`, padahal nilai enum adalah `other` dan `budha`. | Pilihan agama baru tidak menawarkan “Lainnya”; kategori itu dikeluarkan dari grafik dan hitungan variasi agama. Nilai lama tetap dapat dibaca/diperbarui, dan hitungan Buddha diselaraskan dengan nilai database. |
| Nomor kelompok K-means sulit dijelaskan | Nomor kelompok hanyalah label internal dan tidak punya makna urutan. | Ringkasan dan tabel memakai deskripsi maksimal dua indikator yang paling membedakan pola pusat kelompok dari rata-rata data, bukan nomor kelompok. |
| HAZ tidak punya masukan tinggi/berat di program | Form catatan pertumbuhan ternyata sudah meminta berat dan tinggi/panjang badan. HAZ tinggi-menurut-umur menggunakan tinggi/panjang, umur, jenis kelamin, dan metode ukur; berat badan bukan bagian dari indeks TB/U atau PB/U. | Form dan halaman ringkasan menjelaskan data yang dibutuhkan serta bahwa berat tercatat tetapi tidak digunakan untuk HAZ. Klasifikasi tinggi di atas `+3 SD` juga dipisahkan dari rentang normal. |
| Tabel angka sulit dibaca sebagai laporan | Halaman lama menampilkan tabel mentah sebagai konten utama dan istilah teknis. | Halaman disusun ulang menjadi ringkasan bergaya laporan dengan kartu pola dan ringkasan pertumbuhan; tabel rinci tetap tersedia lewat **Lihat tabel** dan tombol **Perbarui Ringkasan** menjalankan ulang halaman tanpa mengubah data. |

## Berkas terkait

- [GrowthZScoreService](../app/Services/Statistics/GrowthZScoreService.php)
- [ChildGrowthAssessmentService](../app/Services/Statistics/ChildGrowthAssessmentService.php)
- [TerritoryKMeansService](../app/Services/Statistics/TerritoryKMeansService.php)
- [TerritoryFeatureService](../app/Services/Statistics/TerritoryFeatureService.php)
- [AlgorithmAnalysisController](../app/Http/Controllers/Dashboard/Statistics/AlgorithmAnalysisController.php)
- [Tes HAZ](../tests/Feature/GrowthZScoreTest.php)
- [Tes K-means](../tests/Feature/TerritoryKMeansTest.php)
- [Tes integrasi dashboard](../tests/Feature/AlgorithmAnalysisTest.php)
