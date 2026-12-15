# Laporan Implementasi Z-Score dan K-Means

Tanggal: 1 Desember 2026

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

- Tes terarah algoritma dan regresi P1: **14 tes lulus, 52 assertion lulus**.
- Laravel Pint (`--test`) untuk file PHP yang berubah: **lulus**.
- Kompilasi view Blade (`php artisan view:cache`): **lulus**.
- Route `dashboard.statistics.algorithms`: **terdaftar** dan berada di grup autentikasi/role.

### Playwright

Pengujian dilakukan pada server lokal dengan database SQLite terpisah dan data sintetis:

- Login admin uji dan navigasi melalui menu Statistik ke halaman Analisis Algoritma berhasil.
- Pada viewport desktop 1280x900, halaman menampilkan 3 wilayah, 3 pengukuran HAZ valid, 2 cluster, dan silhouette 0,667.
- Pada viewport 390x844, judul dan tabel tetap dapat diakses; tidak ditemukan overflow horizontal dokumen.
- Halaman detail penduduk menampilkan HAZ -0,02 untuk data sintetis, metode “Terlentang”, dan status manual “Belum diisi”. Modal detail juga menandai status sebagai input manual.
- Tidak ada error JavaScript halaman pada pemeriksaan browser.

Data sintetis tersebut hanya memvalidasi alur UI dan algoritme; bukan bukti kinerja atau hasil penelitian.

## Snapshot data lokal saat validasi

Pada data lokal yang diperiksa, tersedia 8 wilayah dan 4 pengukuran HAZ valid. K-means dapat menghasilkan 4 cluster dengan silhouette 0,594 dari fitur yang tersedia, tetapi fitur prevalensi HAZ dikecualikan karena hanya tersedia pada 4 dari 8 wilayah. Data lokal mungkin mencakup data demonstrasi/seeder dan ukuran ini terlalu terbatas untuk menyatakan cluster mewakili kondisi populasi.

## Batasan penting

1. Referensi LMS yang dipakai bersifat bulanan dan diinterpolasi. Hasil dapat berbeda dari WHO Anthro, sehingga labelnya adalah estimasi HAZ dan tidak boleh dipakai sebagai diagnosis klinis.
2. Pengujian belum membandingkan rentang usia dan kasus ekstrem secara menyeluruh dengan WHO Anthro resmi. Referensi dataset ini dan implementasinya perlu ditinjau sebelum digunakan pada keputusan layanan kesehatan.
3. Status manual pada form tetap menjadi alur lama; HAZ tidak otomatis mengubah atau menyinkronkannya.
4. Clustering complete-case memakai fitur yang lengkap untuk semua wilayah. Fitur dengan data kosong di salah satu wilayah tidak dipakai; fitur konstan juga dikeluarkan. Ini menghindari imputasi, tetapi dapat mengurangi jumlah pilar yang berkontribusi.
5. Tidak ada relasi infrastruktur-ke-wilayah pada model saat ini; mengulang total infrastruktur desa pada setiap wilayah akan menghasilkan data keliru, sehingga tidak dilakukan.
6. Hasil clustering bersifat eksploratif. Silhouette tidak membuktikan bahwa pemisahan cluster bermakna secara substantif, terutama pada jumlah wilayah yang sedikit.

## Saran sebelum digunakan sebagai hasil penelitian

- Validasi implementasi HAZ terhadap WHO Anthro menggunakan kasus uji non-pribadi dari seluruh rentang usia dan metode pengukuran; jika diperlukan ketelitian yang sama, gunakan referensi harian yang sumber dan lisensinya sudah ditinjau.
- Laporkan jumlah sampel, cakupan tiap fitur, nilai silhouette, fitur yang dikeluarkan, serta sifat eksploratif cluster.
- Kumpulkan data yang lebih lengkap dan representatif sebelum menafsirkan hasil per wilayah.
- Jika infrastruktur perlu masuk ke clustering wilayah, tambahkan relasi wilayah yang eksplisit dan proses pemetaan data lama secara terverifikasi terlebih dahulu.

## Berkas terkait

- [GrowthZScoreService](../app/Services/Statistics/GrowthZScoreService.php)
- [ChildGrowthAssessmentService](../app/Services/Statistics/ChildGrowthAssessmentService.php)
- [TerritoryKMeansService](../app/Services/Statistics/TerritoryKMeansService.php)
- [TerritoryFeatureService](../app/Services/Statistics/TerritoryFeatureService.php)
- [AlgorithmAnalysisController](../app/Http/Controllers/Dashboard/Statistics/AlgorithmAnalysisController.php)
- [Tes HAZ](../tests/Feature/GrowthZScoreTest.php)
- [Tes K-means](../tests/Feature/TerritoryKMeansTest.php)
- [Tes integrasi dashboard](../tests/Feature/AlgorithmAnalysisTest.php)
