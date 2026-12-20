# Pengumuman Kelulusan

Aplikasi web pengumuman kelulusan yang **terbuka otomatis pada waktu yang ditentukan**. Sebelum waktunya, pengunjung hanya melihat hitung mundur. Setelah waktu tiba, siswa memasukkan Nomor Peserta/NISN (dan tanggal lahir) untuk melihat hasilnya, lalu dapat mencetak Surat Keterangan Lulus (SKL).

- PHP 8.0+ (diuji di PHP 8.3), **SQLite** (tanpa MySQL), Apache 2.4 (aaPanel)
- Tanpa Composer, tanpa CDN: font dan semua aset disertakan, jadi tetap jalan di jaringan lokal
- Tampilan modern: latar *aurora* bergerak, kartu *glassmorphism*, hitung mundur besar, confetti untuk siswa yang lulus, 5 pilihan tema warna, ramah HP

**Paket instalasi siap unggah:** [`dist/pengumuman-kelulusan-v1.1.0.zip`](dist/pengumuman-kelulusan-v1.1.0.zip)

## Fitur

**Halaman publik**
- Hitung mundur sampai waktu buka. Kunci waktu ada di **server**, jadi mengubah jam di HP/laptop tidak membuka pengumuman lebih awal. Saat hitungan selesai, halaman berganti sendiri ke formulir cek (tanpa perlu muat ulang manual).
- Tiga cara masuk (pilih di Pengaturan): **NIS + password**, **Nomor Peserta/NISN + tanggal lahir**, atau nomor saja.
- Latar bisa diganti dengan **foto sekolah**, lengkap dengan pengatur kegelapan lapisan agar teks tetap terbaca.
- Hasil **LULUS** (dengan confetti), **TIDAK LULUS**, atau **DITUNDA**, masing-masing dengan pesan yang bisa diubah, ditambah catatan khusus per siswa.
- Tombol **Cetak SKL** (siap cetak A4/F4 atau simpan PDF) dan tautan dokumen per siswa (mis. Google Drive).
- Waktu tutup opsional dan statistik kelulusan opsional.
- Pembatasan percobaan salah per IP untuk mencegah tebak-tebakan nomor.

**Panel admin** (`/admin`)
- Dashboard: status pengumuman, jumlah lulus/tidak lulus/ditunda, berapa siswa yang sudah melihat hasil, rekap per kelas, akses terbaru.
- Data siswa: cari, filter (kelas, status, sudah/belum melihat), tambah/ubah/hapus, ubah status massal.
- Impor Excel (.xlsx) atau CSV, dengan template. Nama kolom umum (No Peserta, Nama Siswa, L/P, Tgl Lahir, Rombel, Keterangan Lulus, dll.) dikenali otomatis. Ekspor CSV.
- Pengaturan: identitas sekolah dan logo, jadwal buka/tutup dan zona waktu (WIB/WITA/WIT), judul, tema, pesan, format SKL (kop, nomor surat, penandatangan, gambar tanda tangan dan stempel, pas foto), mode verifikasi, batas percobaan.
- **Pratinjau**: admin bisa mencoba cek kelulusan sebelum waktu buka (tidak tercatat di log).
- Cetak SKL massal per kelas.
- **Kartu Login**: buat password siswa otomatis (per kelas atau semua), lalu cetak kartu berisi NIS dan password, 8 kartu per halaman A4.
- Log akses (berhasil, gagal, diblokir).
- Backup/pulihkan database (satu file `.sqlite`) dan reset data.

## Pemasangan di aaPanel (Apache + PHP 8 + SQLite)

1. **Buat website**: *Website → Add site*. Isi domain atau subdomain (mis. `lulus.sekolah.sch.id`), pilih **PHP 8.x**, dan pilih *Database: No* karena aplikasi memakai SQLite.
2. **Unggah paket**: buka *Files*, masuk ke folder website (mis. `/www/wwwroot/lulus.sekolah.sch.id/`), hapus file bawaan (`index.html`, `404.html`), unggah `pengumuman-kelulusan-v1.1.0.zip`, lalu klik kanan → **Unzip** di folder itu. Isi zip langsung berupa file aplikasi, jadi `index.php` harus berada tepat di folder website.
3. **Izin folder**: klik kanan folder `storage` dan `uploads` → *Permission* → owner **www**, permission **755** (centang *apply to subdirectories*). Kedua folder ini harus bisa ditulis oleh PHP.
4. **Ekstensi PHP**: *App Store → PHP 8.x → Setting → Install extensions*. `pdo_sqlite` dan `sqlite3` biasanya sudah aktif secara bawaan. `zip` disarankan agar bisa impor file `.xlsx` (tanpa `zip` tetap bisa impor CSV).
5. **Jalankan installer**: buka `https://domain-anda/install.php`. Installer memeriksa server, lalu meminta nama sekolah, waktu buka pengumuman, dan akun admin. Centang *data contoh* bila ingin mencoba dulu.
6. **Hapus `install.php`** bila installer tidak berhasil menghapusnya sendiri (installer juga terkunci otomatis setelah terpasang).
7. **Aktifkan SSL**: *Website → (situs) → SSL → Let's Encrypt*, lalu aktifkan *Force HTTPS*.
8. Masuk ke `https://domain-anda/admin/`, lengkapi **Pengaturan**, lalu **Impor Data** siswa.

> Pastikan jam server akurat. Aplikasi memakai jam server (bukan jam perangkat siswa) dan zona waktu dari pengaturan, jadi zona waktu server boleh UTC asalkan jamnya tepat. Cek dengan `timedatectl` di Terminal aaPanel; aktifkan sinkronisasi NTP bila jamnya meleset.

### Keamanan folder

File `.htaccess` sudah menutup akses ke folder `app/` dan `storage/` (tempat database dan konfigurasi), menolak unduhan file `.sqlite`, dan mencegah skrip dijalankan dari `uploads/`. Nama file database juga dibuat acak saat instalasi. aaPanel memakai `AllowOverride All` secara bawaan sehingga `.htaccess` langsung berlaku. Untuk memastikannya, buka `https://domain-anda/storage/config.php` dan `https://domain-anda/app/bootstrap.php`: keduanya harus menampilkan **403 Forbidden**.

Bila website memakai **Nginx**, tambahkan di *Site → Config*:

```nginx
location ~ ^/(app|storage)/ { deny all; }
location ~* \.(sqlite|sqlite3|db|lama|log|md)$ { deny all; }
location ~* ^/uploads/.*\.(php|phtml|phar)$ { deny all; }
```

### Pemasangan di subfolder

Aplikasi juga bisa dipasang di subfolder (mis. `https://sekolah.sch.id/kelulusan/`). Ekstrak isi zip ke folder `kelulusan`, lalu buka `https://sekolah.sch.id/kelulusan/install.php`.

## Login siswa dengan NIS + password

1. Pastikan setiap siswa punya **NIS** (kolom `nis` saat impor).
2. Isi password lewat kolom `password` saat impor, atau centang *Buatkan password acak* saat impor, atau buka menu **Kartu Login → Buat untuk yang belum punya**.
3. Pilih **Pengaturan → Verifikasi & Keamanan → NIS + password**.
4. Cetak kartu di **Kartu Login**, lalu bagikan ke siswa. Password juga ikut dalam ekspor CSV.

Password yang dibuat otomatis berisi 6 huruf kecil dan angka tanpa karakter yang mirip (0/o, 1/l/i). Password disimpan apa adanya (tidak di-*hash*) supaya admin bisa mencetak ulang kartu, jadi jaga kerahasiaan akun admin dan file backup. Password ini hanya untuk melihat hasil kelulusan, jangan pakai password yang sama dengan akun lain.

## Mengganti latar dengan foto sekolah

Buka **Pengaturan → Tampilan & Pesan → Gambar latar**, unggah foto (JPG/PNG/WEBP mendatar, lebar ≥ 1600 px, maks. 8 MB), lalu atur **kegelapan lapisan** (50–70% biasanya pas). Centang *Hapus gambar* untuk kembali ke latar animasi bawaan. Bila unggahan gagal karena ukuran, perkecil fotonya atau naikkan `upload_max_filesize` dan `post_max_size` di *App Store → PHP 8.x → Setting → Configuration*.

## Format impor data siswa

Baris pertama berisi judul kolom, urutan bebas. Hanya `nama` dan salah satu dari `nomor_peserta`/`nisn`/`nis` yang wajib.

```
nomor_peserta;nisn;nis;password;nama;jk;tempat_lahir;tanggal_lahir;kelas;jurusan;nama_ortu;status;nilai;keterangan;tautan
12-001-001-8;0081234567;2101;k7m2qa;Ahmad Fauzi;L;Bandung;15-03-2009;XII IPA 1;IPA;Budi Santoso;LULUS;86,75;;
```

- `status`: `LULUS`, `TIDAK LULUS`, atau `DITUNDA` (juga dikenali: `L`, `TL`, `ya`, `tidak`, dll.). Bila kosong, dipakai status bawaan yang dipilih saat impor.
- `tanggal_lahir`: `DD-MM-YYYY`, `DD/MM/YYYY`, `YYYY-MM-DD`, `15 Maret 2009`, atau sel tanggal Excel.
- Di Excel, format kolom NISN dan nomor peserta sebagai **Teks** agar angka 0 di depan tidak hilang.
- `password`: password login siswa (juga dikenali: `kata_sandi`, `sandi`, `pin`).
- Mode *Tambah & perbarui*: siswa dengan nomor peserta/NISN/NIS yang sama diperbarui, dan sel kosong tidak menimpa data lama. Mode *Ganti semua*: data lama dihapus dulu.

## Menghadapi lonjakan pengunjung

Pada jam pengumuman, ratusan sampai ribuan siswa biasanya membuka situs bersamaan. Aplikasi ini sudah dibuat ringan: halaman hitung mundur tidak memakai database berat, pengecekan status saat hitungan selesai disebar acak beberapa detik, dan SQLite berjalan dalam mode WAL agar pembacaan tidak saling mengunci. Saran tambahan:

- Di aaPanel: *App Store → PHP 8.x → Setting → Performance tuning*, naikkan `max_children` (mis. 50–100, sesuai RAM).
- Aktifkan OPcache (*Install extensions → opcache*).
- Bila memakai Cloudflare, aktifkan **Pengaturan → Verifikasi & Keamanan → "Situs berada di belakang Cloudflare"** agar pembatasan percobaan membaca IP asli siswa.
- Bila banyak siswa mengakses dari Wi-Fi sekolah (satu IP), naikkan *batas percobaan gagal per IP*.

## Struktur folder

```
index.php       halaman publik (hitung mundur, formulir cek, hasil)
skl.php         surat keterangan lulus siap cetak
api.php         status pengumuman (JSON) untuk hitung mundur
install.php     installer (hapus setelah dipakai)
admin/          panel admin
app/            kode aplikasi (tertutup dari web)
assets/         CSS, JS, font
storage/        database SQLite, konfigurasi, sesi, log error (tertutup dari web)
uploads/        logo, tanda tangan, stempel
```

## Memasang ulang dan memperbarui

- **Pasang ulang dari awal**: hapus `storage/config.php` dan `storage/data-*.sqlite*`, unggah ulang `install.php`, lalu buka installer.
- **Memperbarui versi** (mis. dari 1.0.0 ke 1.1.0): unduh backup dulu dari *Backup & Reset*, lalu ekstrak zip baru dan timpa semua file **kecuali** folder `storage/` dan `uploads/`, lalu hapus `install.php`. Struktur database diperbarui otomatis saat halaman pertama dibuka.

## Membuat paket zip

```bash
bash build.sh
```

Hasilnya `dist/pengumuman-kelulusan-v<versi>.zip`.

## Lisensi font

Plus Jakarta Sans © The Plus Jakarta Sans Project Authors, SIL Open Font License 1.1 (`assets/fonts/OFL.txt`).
