# Laporan Kemajuan PBL Pasca Milestone 2: TEMUin

**Jurusan Teknologi Informasi · Politeknik Negeri Malang · Mata Kuliah Sistem Informasi Manajemen**

## LAPORAN KEMAJUAN PROJECT-BASED LEARNING (PBL)
### PASCA MILESTONE 2, MATA KULIAH SISTEM INFORMASI MANAJEMEN

**TEMUin: Sistem Informasi Berbasis Web untuk Pembentukan Tim Kompetisi Mahasiswa dan Pengajuan Dosen Pembimbing Linear di JTI Polinema**

Kelompok 5 · Kelas TI 2G · Semester 3 · Tahun Akademik 2026/2027
Dosen Pengampu: Dr. Indra Dharma Wijaya, S.T., M.MT.
Repositori: [github.com/rafaeldimaass/TEMUin](https://github.com/rafaeldimaass/TEMUin) (branch `main`, commit terakhir `1436da2`, 9 Desember 2026)

| No | Nama Mahasiswa | NIM | Peran dalam Proyek |
|---|---|---|---|
| 1 | Syahrur Ramadhan | 254107020008 | Project Manager & QA |
| 2 | Camelia Azzahra | 264107023014 | Frontend Developer |
| 3 | Raffael Dimas Cahyo Laksono | 254107020051 | Backend & Database Developer |
| 4 | Nurfakiyah Ramadhani | 254107020229 | UI/UX Designer & Documentation |

PROGRAM STUDI D-IV TEKNIK INFORMATIKA · JURUSAN TEKNOLOGI INFORMASI
POLITEKNIK NEGERI MALANG

---

## 1. Pendahuluan

Laporan ini mendokumentasikan kemajuan pengembangan sistem informasi berbasis web TEMUin pada fase lanjutan pasca Milestone 2 untuk mata kuliah Sistem Informasi Manajemen. Laporan ini merupakan pembaruan dari laporan kemajuan sebelumnya (data hingga 7 Desember 2026) dan kini mencakup seluruh perubahan yang tercatat di repositori GitHub tim hingga **9 Desember 2026**.

Pada laporan sebelumnya, tim berfokus pada optimalisasi basis data, pencarian berbasis full-text search, pengetatan aturan bisnis registrasi, refactoring kode, dan pengujian Black-Box. Pada periode pembaruan ini, tim mulai mengeksekusi Rencana Tindak Lanjut menuju Final Rilis (Minggu 16), dengan fokus pada:

1. Penyempurnaan panel Administrator (kelola pengguna, cetak rekapitulasi, detail dan penghapusan tim).
2. Standarisasi atribut jurusan pada data dosen.
3. Penyempurnaan modul Dosen (tim bimbingan, buka/tutup penerimaan bimbingan).
4. Persiapan deployment (pengamanan konfigurasi dan berkas unggahan pada repositori).

Dari perspektif SIM, pembaruan ini memperkuat **kontrol akses**, **akurasi pelaporan manajerial** (rekapitulasi untuk Administrator), dan **ketersediaan informasi status** bagi mahasiswa dan dosen.

---

## 2. Ringkasan Kemajuan

### 2.1 Capaian yang Dilaporkan Sebelumnya (hingga 7 Desember 2026)

Seluruh capaian berikut telah tercatat di repositori dan tetap berjalan pada branch `main`:

| No | Pembaruan | Bukti pada Repositori |
|---|---|---|
| 1 | Relasi `lomba_id` pada `tim_lomba` | Commit `dcc924e` (3 Des 2026), "relasi ke lomba_id" |
| 2 | Full-Text Search (`to_tsvector`, `plainto_tsquery`) | Commit `538d87f` (5 Des 2026), `dashboard.php` |
| 3 | Hardcode role registrasi = `mahasiswa` | Commit `c6c72dd` (7 Des 2026), `auth/proses-register.php` |
| 4 | Refactoring kode (koneksi terpusat, transaksi PDO) | Commit `c6c72dd`, koneksi manual di registrasi dihapus dan diganti `includes/koneksi.php` |
| 5 | Black-Box Testing tahap 1 | Enam skenario utama dinyatakan valid (lihat Bagian 5.1) |

### 2.2 Capaian Baru (7 sampai 9 Desember 2026)

| No | Pembaruan | Commit | Kontributor |
|---|---|---|---|
| 1 | Perbaikan panel Admin: tambah dan edit pengguna dengan validasi | `e9a6ff8` | Rafael |
| 2 | Fitur cetak rekapitulasi PDF (pengguna, mahasiswa, dosen, lomba, tim) | `af3184b`, `098c93b`, `7bfafbf` | Nurfakiyah, Rafael (integrasi) |
| 3 | Standarisasi atribut `prodi` menjadi `jurusan` pada data dosen | `c6c72dd` | Syahrur |
| 4 | Halaman Detail Tim dan Hapus Tim untuk Admin | `4e8ef2f` | Syahrur |
| 5 | Halaman "Tim Bimbingan Saya" untuk Dosen | `4e8ef2f` | Syahrur |
| 6 | Buka/Tutup penerimaan bimbingan oleh Dosen | `4e8ef2f` | Syahrur |
| 7 | Pengamanan pesan error cetak rekap | `9a43b37` | Syahrur |
| 8 | `.gitignore` untuk berkas unggahan dan placeholder kredensial basis data | `c6c72dd` | Syahrur |

---

## 3. Detail Capaian Pembaruan Sistem

### 3.1 Penyempurnaan Panel Administrator

**a. Tambah dan Edit Pengguna** (`admin/proses-buat-user.php`, `admin/proses-edit-user.php`)

- Validasi server-side: seluruh field wajib, format email (`FILTER_VALIDATE_EMAIL`), password minimal 8 karakter, dan role hanya boleh `mahasiswa`, `dosen`, atau `admin` (whitelist).
- Saat edit, data lama diambil ulang dari basis data ("jangan percaya data dari form"), email boleh sama dengan milik sendiri tetapi tidak boleh dipakai pengguna lain, dan password bersifat opsional (kosong berarti tidak diubah).
- Password disimpan dengan `password_hash()`.

**b. Kelola Pengguna** (`admin/kelola-user.php`)

- Pencarian nama kini memakai `ILIKE` sehingga tidak peka huruf besar/kecil.
- Foto profil ditampilkan dari profil dosen **atau** mahasiswa (`COALESCE(pd.foto_profil, pm.foto_profil)`).
- Tombol hapus hanya muncul untuk akun dosen dan mahasiswa, sehingga akun Admin tidak dapat terhapus tanpa sengaja.
- Notifikasi berhasil/gagal (flash message) ditampilkan setelah setiap aksi.

**c. Detail dan Hapus Tim** (`admin/detail-tim.php`, `admin/hapus-tim.php`)

- Admin dapat melihat detail tim lengkap: ketua, anggota beserta perannya, serta informasi lomba terkait melalui `LEFT JOIN info_lomba` berbasis `lomba_id`.
- Penghapusan tim hanya menerima metode `POST`, ID divalidasi (`FILTER_VALIDATE_INT`), dan disertai konfirmasi bahwa data anggota, lamaran, dan pengajuan bimbingan terkait ikut terhapus (memanfaatkan `ON DELETE CASCADE`).

### 3.2 Fitur Cetak Rekapitulasi (`admin/cetak-rekap.php`)

Fitur ini mendukung fungsi pelaporan manajerial, salah satu peran inti Sistem Informasi Manajemen. Administrator dapat mengunduh rekap dalam format PDF untuk lima jenis data:

| Jenis Rekap | Isi |
|---|---|
| Pengguna | Seluruh akun beserta perannya |
| Mahasiswa | Data profil mahasiswa |
| Dosen | Data profil dosen pembimbing |
| Lomba | Daftar info kompetisi |
| Tim | Daftar tim, status (open/close), dan jumlah peserta |

Nama berkas dibuat otomatis dengan stempel waktu (contoh: `Rekap_Tim_20261209_211200.pdf`). Pada commit `9a43b37`, pesan error teknis yang sebelumnya dapat terlihat oleh pengguna diganti dengan pesan yang aman, sedangkan detail error dicatat ke log server. Langkah ini mencegah kebocoran informasi struktur sistem.

### 3.3 Standarisasi Atribut Jurusan pada Data Dosen

Kendala nomor 1 dan 5 pada laporan sebelumnya (ketidaksesuaian atribut `prodi` dan `jurusan`) telah ditindaklanjuti. Seluruh kueri, formulir, validasi, dan filter pada `admin/data-dosen.php`, `admin/edit-dosen.php`, `admin/proses-buat-dosen.php`, dan `admin/proses-edit-dosen.php` kini menggunakan atribut `jurusan`, dengan daftar pilihan tetap (whitelist):

`Teknologi Informasi`, `Teknik Elektro`, `Teknik Mesin`, `Teknik Sipil`, `Teknik Kimia`, `Akuntansi`, dan `Administrasi Niaga`.

Filter dosen berdasarkan jurusan kini membandingkan nilai dropdown dengan kolom `pd.jurusan` secara langsung.

### 3.4 Penyempurnaan Modul Dosen Pembimbing

**a. Tim Bimbingan Saya** (`bimbingan/list-bimbingan.php`)
Dosen dapat melihat seluruh tim yang pengajuan bimbingannya berstatus `diterima`, lengkap dengan nama tim, lomba, kategori, status tim, dan tanggal diterima.

**b. Buka/Tutup Penerimaan Bimbingan** (`user-dosen/list-bimbingan.php`)
Dosen dapat menutup atau membuka kembali penerimaan pengajuan bimbingan dengan satu tombol. Status disimpan pada atribut `profil_dosen.status_bimbingan` (`terbuka` / `ditutup`).

**c. Validasi di Sisi Mahasiswa** (`user-mhs/bimbingan.php`)
Saat mahasiswa mengajukan bimbingan, sistem memeriksa status dosen. Jika dosen sedang menutup penerimaan, pengajuan ditolak dengan pesan *"Maaf, dosen ini sedang menutup penerimaan bimbingan."* Tim juga tidak dapat mengajukan ulang ke dosen yang sama, kecuali pengajuan sebelumnya berstatus `ditolak`.

### 3.5 Persiapan Deployment

- **`.gitignore`**: berkas unggahan pengguna (`assets/uploads/poster`, `profile`, `tim`) tidak lagi ikut ter-commit, dan struktur folder tetap dijaga dengan `.gitkeep`.
- **Kredensial basis data**: nilai nama basis data dan password pada `includes/koneksi.php` diganti placeholder sehingga kredensial pribadi anggota tidak tersimpan di repositori publik.

---

## 4. Riwayat Pengembangan pada Repositori

### 4.1 Riwayat Commit (branch `main` dan branch anggota)

| Tanggal | Commit | Kontributor | Keterangan |
|---|---|---|---|
| 13 Okt 2026 | `c26c1bb`, `8acd02e` | Rafael | Inisialisasi repositori dan README |
| 22 Okt 2026 | `a1df0d7` | Camelia | Autentikasi login, tampilan mahasiswa |
| 18 Nov 2026 | `909932e` | Camelia | CRUD profil mahasiswa dan dosen, buat tim, buat info lomba, lamar tim, riwayat, data admin |
| 22 Nov 2026 | `6261b8a` | Camelia | Fitur pengajuan bimbingan |
| 26 Nov 2026 | `cdc0519` | Rafael | Edit pengguna oleh admin, edit tim oleh ketua, hamburger menu admin |
| 1 Des 2026 | `af3184b` | Nurfakiyah | Fitur rekapitulasi |
| 1 Des 2026 | `932ad56` | Camelia | Perbaikan bug admin, profil, CRUD tim |
| 2 Des 2026 | `098c93b` | Nurfakiyah | Rekap tim open/close |
| 3 Des 2026 | `dcc924e` | Camelia | Relasi `lomba_id` dan perbaikan bug |
| 5 Des 2026 | `538d87f` | Camelia | Perbaikan update dosen, styling info lomba, full-text search |
| 7 Des 2026 | `c6c72dd` | Syahrur | Perbaikan fitur dosen, registrasi, tampilan |
| 7 Des 2026 | `e9a6ff8` | Rafael | Perbaikan halaman admin |
| 7 Des 2026 | `7bfafbf` | Rafael | Integrasi cetak rekapitulasi dari branch `kiyah` |
| 8 Des 2026 | `976295e` | Rafael | Merge branch `rafael` ke `main` |
| 9 Des 2026 | `4e8ef2f` | Syahrur | Perbaikan pengelolaan tim dan alur bimbingan |
| 9 Des 2026 | `9a43b37`, `1436da2` | Syahrur | Pengamanan pesan error rekap, merge PR #7 |

### 4.2 Alur Kerja Git Tim

Tim menggunakan satu branch per anggota (`camelia`, `rafael`, `syahrur`, `kiyah`) dan menggabungkan pekerjaan ke `main` melalui Pull Request (PR #1 sampai #7). Pola ini menjaga `main` tetap stabil dan memudahkan penelusuran kontribusi setiap anggota.

### 4.3 Ringkasan Kontribusi per Anggota

| Anggota | Jumlah Commit (non-merge) | Fokus Kontribusi |
|---|---|---|
| Camelia Azzahra | 6 | Autentikasi, CRUD inti, pengajuan bimbingan, relasi `lomba_id`, full-text search |
| Raffael Dimas Cahyo Laksono | 5 | Inisialisasi repositori, kelola pengguna admin, edit tim, integrasi rekap, merge |
| Syahrur Ramadhan | 3 | Hardcode role, standarisasi jurusan, modul dosen, detail/hapus tim, keamanan rekap |
| Nurfakiyah Ramadhani | 2 | Fitur cetak rekapitulasi dan rekap status tim |

*Catatan: jumlah commit tidak mencerminkan besar kontribusi secara utuh, karena desain UI/UX dan dokumentasi tidak tercatat di repositori.*

---

## 5. Hasil Pengujian Sistem (Black-Box Testing)

### 5.1 Pengujian Tahap 1 (dilaporkan sebelumnya)

| No | Skenario Uji | Hasil yang Diharapkan | Status |
|---|---|---|---|
| 1 | Registrasi akun publik (hardcode role) | Akun tersimpan dengan role `mahasiswa` | Valid |
| 2 | Pembuatan tim terhubung ke lomba | `lomba_id` terisi dan tim tampil di daftar rekrutmen lomba | Valid |
| 3 | Pencarian full-text (tsvector) | Info lomba dan tim relevan ditemukan | Valid |
| 4 | Tampilan rekrutmen pada detail lomba | Total tim, profil tim, dan tombol Lamar tampil | Valid |
| 5 | Kompatibilitas data tim lama (`lomba_id` NULL) | Data tim tetap tampil tanpa galat | Valid |
| 6 | Efisiensi navigasi dan sesi pengguna | Sesi aktif dan navigasi konsisten | Valid |

### 5.2 Pengujian Tahap 2 (fitur baru)

| No | Skenario Uji | Langkah Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 7 | Tambah pengguna oleh Admin | Isi form tambah pengguna dengan email terdaftar dan password < 8 karakter | Muncul pesan error, data tidak tersimpan | | |
| 8 | Edit pengguna tanpa mengubah password | Ubah nama, kosongkan password, simpan | Nama berubah, password lama tetap berlaku | | |
| 9 | Hapus akun Admin | Buka kelola pengguna | Tombol hapus tidak tersedia untuk akun Admin | | |
| 10 | Cetak rekap PDF | Pilih tiap jenis rekap (pengguna, mahasiswa, dosen, lomba, tim) | Berkas PDF terunduh sesuai isi basis data | | |
| 11 | Filter dosen berdasarkan jurusan | Pilih jurusan pada dropdown | Hanya dosen dari jurusan tersebut yang tampil | | |
| 12 | Tutup penerimaan bimbingan | Login dosen, klik "Tutup Penerimaan" | Status berubah menjadi `ditutup` | | |
| 13 | Pengajuan ke dosen yang menutup penerimaan | Login mahasiswa, ajukan ke dosen tersebut | Pengajuan ditolak dengan pesan penerimaan ditutup | | |
| 14 | Tim Bimbingan Saya | Dosen membuka menu setelah menerima pengajuan | Tim yang diterima tampil di daftar | | |
| 15 | Hapus tim oleh Admin | Hapus tim yang memiliki anggota dan lamaran | Tim beserta data terkait terhapus tanpa galat | | |

*Kolom Hasil Aktual dan Status diisi setelah pengujian dijalankan.*

---

## 6. Status Rencana Tindak Lanjut (Menuju Final Rilis / Minggu 16)

| No | Rencana Tindak Lanjut | Aspek SIM | Status | Keterangan |
|---|---|---|---|---|
| 1 | Perbaikan fungsionalitas Administrator | Pengelolaan Data & Pelaporan | Selesai | Tambah/edit pengguna, cetak rekap PDF, detail dan hapus tim |
| 2 | Standarisasi atribut dan filtering dosen | Integritas Data | Selesai di kode | Kode memakai `jurusan`; skema basis data perlu disesuaikan (Kendala 7.1 no. 1) |
| 3 | Penyempurnaan modul Dosen | Kontrol Proses Bimbingan | Selesai | Tim bimbingan saya dan buka/tutup penerimaan; pengubahan preferensi lain masih ditinjau |
| 4 | Penyaringan kebutuhan peran tim pada dropdown | Aturan Bisnis Rekrutmen | Belum dimulai | Dropdown masih menampilkan semua posisi |
| 5 | Otomatisasi status rekrutmen tim (auto close) | Aturan Bisnis Rekrutmen | Belum dimulai | Status tim masih diubah manual oleh ketua |
| 6 | Sinkronisasi batas waktu dengan jadwal lomba | Aturan Bisnis Rekrutmen | Belum dimulai | Batas waktu hanya ditampilkan, belum divalidasi saat melamar |
| 7 | Peningkatan informasi status pengajuan | Kualitas Informasi | Sebagian | Label "Ditolak" sudah tampil; warna merah dan alasan penolakan belum ada |
| 8 | Moderasi informasi kompetisi | Pengawasan Informasi | Belum dimulai | |
| 9 | User Acceptance Testing (UAT) | Penjaminan Mutu | Terjadwal | Dilaksanakan setelah aplikasi ter-deploy |
| 10 | Migrasi dan pembersihan data | Integritas Data | Sebagian | `.gitignore` unggahan sudah ada; skema `db/` perlu diperbarui |
| 11 | Deployment dan dokumentasi akhir | Ketersediaan Sistem | Dalam persiapan | Kredensial sudah dikeluarkan dari repositori; deployment direncanakan ke platform cloud (Railway) |

---

## 7. Kendala dan Rencana Lanjutan

### 7.1 Kendala Baru yang Ditemukan

1. **Skema basis data belum sinkron dengan kode.** Kode terbaru menggunakan kolom `profil_dosen.jurusan` dan `profil_dosen.status_bimbingan`, sedangkan skema yang menjadi acuan masih memakai `prodi` dan belum memiliki `status_bimbingan`. Tanpa penyesuaian skema, fitur data dosen dan buka/tutup bimbingan akan galat saat dijalankan pada basis data baru (misalnya saat deployment).
2. **Berkas skema pada folder `db/` sudah usang.** Folder ini masih memuat `05_kebutuhan_role.sql`, padahal tabel `kebutuhan_role` sudah dihapus dari rancangan, dan belum memuat kolom `lomba_id`, `jurusan`, serta `status_bimbingan`.
3. **Nilai status belum seragam.** Status pengajuan bimbingan memakai nilai `menunggu` pada kode, sedangkan nilai default di skema adalah `pending`. Status tim juga memakai `open`/`closed` dan `close` di tempat berbeda. Ketidakseragaman ini berisiko membuat filter dan rekap tidak akurat.
4. **Berkas lama yang tidak sesuai skema.** `user-dosen/proses-buat-dosen.php` masih menyisipkan kolom `no_wa` dan `prodi` ke `profil_dosen`, yang tidak sesuai dengan struktur terbaru.
5. **Berkas unggahan lama masih tersimpan di repositori.** `.gitignore` hanya mencegah berkas baru; berkas yang sudah ter-commit sebelumnya masih ikut terlacak.

### 7.2 Rencana Lanjutan

1. **Sinkronisasi skema**: menambahkan kolom `jurusan` dan `status_bimbingan` (default `terbuka`) pada `profil_dosen`, lalu menggabungkan seluruh berkas `db/` menjadi satu skema final yang sesuai kode.
2. **Penyeragaman nilai status**: menetapkan satu set nilai untuk status pengajuan (`menunggu`, `diterima`, `ditolak`) dan status tim (`open`, `closed`), lalu menerapkannya pada skema, kode, dan rekap.
3. **Pembersihan kode lama**: menghapus atau menyesuaikan berkas pada folder `user-dosen/` yang sudah digantikan panel Admin.
4. **Pembersihan repositori**: menjalankan `git rm --cached` pada berkas unggahan lama.
5. **Penyelesaian aturan bisnis rekrutmen** (rencana no. 4 sampai 6): filter posisi yang sudah terisi, penutupan otomatis saat kuota terpenuhi, dan validasi batas waktu lamaran.
6. **Deployment, UAT, dan user manual**: deployment ke platform cloud dengan basis data PostgreSQL, dilanjutkan UAT bersama perwakilan mahasiswa dan dosen, serta penyusunan buku panduan pengguna.

---

## 8. Penutup

Pada periode 7 sampai 9 Desember 2026, tim telah menyelesaikan tiga dari sebelas rencana tindak lanjut (panel Administrator, standarisasi jurusan, dan modul Dosen) serta memulai persiapan deployment. Fokus berikutnya adalah menyinkronkan skema basis data dengan kode, menuntaskan aturan bisnis rekrutmen tim, lalu melaksanakan deployment dan UAT sebelum Final Rilis pada Minggu 16.
