# WINrekap V1.0

Aplikasi rekap poin turnamen Free Fire berbasis **PHP Native, HTML, CSS, dan JavaScript** tanpa database dan tanpa login.

## Masalah

Organizer Free Fire sering merekap poin pertandingan secara manual (spreadsheet atau catatan). Cara ini lambat, rawan salah hitung, dan menyulitkan saat harus menentukan juara 1–3 dengan cepat setelah match terakhir. Aplikasi ini menghitung total poin dan leaderboard secara otomatis sehingga hasil bisa diumumkan langsung.

## Target Pengguna

- Organizer / admin turnamen Free Fire komunitas.
- Panitia scrim atau liga kecil yang butuh rekap cepat.
- Mahasiswa yang mempelajari alur validasi dan perhitungan pada aplikasi web.

## Kebutuhan Pengguna

| Kebutuhan | Solusi di WINrekap |
|---|---|
| Input data turnamen | Form judul turnamen, jam, dan room. |
| Input maksimal 12 tim | 12 baris nickname tim. |
| Data tiap match | Rank dan kill untuk M1, M2, dan M3. |
| Perhitungan otomatis | Total kill, total poin, dan leaderboard. |
| Penentuan juara | Podium juara 1–3. |
| Hasil akurat | Validasi angka di server (PHP). |
| Tanpa login | Langsung pakai, data disimpan di sesi PHP. |
| Tampilan nyaman | Responsif + empat tema dengan Local Storage. |
| Uji coba cepat | Tombol "Isi Data Contoh" dan "Reset". |
| Sistem poin fleksibel | Halaman pengaturan untuk mengubah poin placement 1–12 dan poin per kill. |
| Hasil bisa dibagikan | Unduh leaderboard sebagai gambar PNG portrait. |

## Fitur

1. **Beranda** — ringkasan masalah, alur kerja, dan tombol mulai rekap.
2. **Rekap Poin**
   - Input judul turnamen, jam, dan room.
   - Maksimal 12 nickname tim.
   - Nickname diinput sekali untuk semua match; input rank (1–12) dan kill per tab M1, M2, M3 dengan navigasi tab sticky.
   - Pencarian nickname, filter (semua / sudah diisi / belum diisi), dan indikator progres tim terisi per match.
   - Draft tersimpan otomatis di Local Storage (M1–M3); Reset menghapus draft.
   - Perhitungan otomatis: poin placement + kill, bisa dihitung setelah M1, M2, atau M3.
   - Leaderboard dengan rank dan kill setiap match, total kill, dan total poin.
   - Podium juara 1–3.
   - Tombol **Isi Data Contoh** dan **Reset**.
3. **Pengaturan**
   - Ubah poin placement rank 1–12 dan poin per kill.
   - Validasi PHP: nilai wajib bilangan bulat ≥ 0.
   - Tombol **Simpan Pengaturan** dan **Reset ke Default**.
   - Pengaturan disimpan di sesi PHP dan dipakai oleh perhitungan leaderboard.
4. **Ekspor PNG** — unduh leaderboard portrait berisi judul turnamen, jam, room, rank & kill M1–M3, total kill, total poin, peringkat, dan highlight juara 1–3 (desain biru-putih, maksimal 12 tim).
5. **Panduan** — aturan poin, langkah penggunaan, dan tabel placement.
6. **Empat tema**: Light, Dark, Gaming (ungu neon), Esports (merah hitam). Tema disimpan di Local Storage.

## Aturan Perhitungan

| Rank | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Poin | 12 | 9 | 8 | 7 | 6 | 5 | 4 | 3 | 2 | 1 | 0 | 0 |

- 1 kill = 1 poin (dapat diubah di halaman Pengaturan).
- Poin match = poin placement + (jumlah kill × poin per kill).
- Tabel di atas adalah **sistem poin default**; pengaturan aktif bisa berbeda dan disimpan di sesi PHP.
- Field rank/kill yang kosong dianggap data tidak ada dan bernilai **0**.
- Validasi (PHP): rank harus bilangan bulat 1–12; kill harus bilangan bulat ≥ 0.
- Urutan leaderboard: **total poin** terbesar → **total kill** terbesar → **urutan input** (jika masih seri).

## Struktur Proyek

```
WINrekap/
├── index.php              # Halaman Beranda, Rekap Poin, Pengaturan, Panduan
├── includes/
│   └── functions.php      # Validasi & perhitungan (terpisah dari tampilan)
├── assets/
│   ├── style.css          # Tampilan + empat tema
│   └── app.js             # Tema Local Storage & ekspor leaderboard PNG
├── tests/
│   └── run_tests.php      # Uji BVA / white box sederhana
└── README.md
```

Fungsi penting yang dapat diuji terpisah:

- `validate_rank($value, $label)`
- `validate_kill($value, $label)`
- `validate_submission($post)`
- `validate_point_value($value, $label)`
- `validate_point_settings($post)`
- `default_points()`
- `placement_points($rank, $settings = null)`
- `kill_points($settings = null)`
- `calculate_leaderboard($teams, $settings = null)`
- `get_winners($leaderboard)`
- `sample_data()`

## Cara Menjalankan

### Laragon

1. Salin folder proyek ke `C:\laragon\www\winrekap`.
2. Jalankan Laragon (Apache).
3. Buka `http://localhost/winrekap/`.

### InfinityFree (atau hosting PHP lain)

1. Upload seluruh isi folder (bukan folder induknya) ke `htdocs` melalui File Manager / FTP.
2. Buka domain yang terpasang. Tidak perlu membuat database.

### Server PHP bawaan (opsional)

```bash
php -S localhost:8000
```

Lalu buka `http://localhost:8000`.

### Menjalankan pengujian

```bash
php tests/run_tests.php
```

## Catatan Teknis

- Tidak memakai database; data rekap disimpan di **sesi PHP** agar tetap tampil saat berpindah halaman.
- Tidak ada login, pembayaran, OCR, atau riwayat.
- Ekspor gambar hanya berupa PNG leaderboard yang dibuat di browser (canvas); tidak ada unggah ke server.
- Pengaturan poin disimpan di sesi PHP, bukan database. Default: rank 1–12 = 12,9,8,7,6,5,4,3,2,1,0,0 dan 1 poin per kill.
- Proyek ini dipakai untuk tugas UTS/IPPL; fungsi validasi dan perhitungan tetap terpisah di `includes/functions.php` untuk pengujian BVA dan White Box.
- Semua aset lokal, sehingga aman untuk hosting gratis seperti InfinityFree.
