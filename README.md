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

## Fitur

1. **Beranda** — ringkasan masalah, alur kerja, dan tombol mulai rekap.
2. **Rekap Poin**
   - Input judul turnamen, jam, dan room.
   - Maksimal 12 nickname tim.
   - Input rank (1–12) dan kill untuk M1, M2, M3.
   - Perhitungan otomatis: poin placement + kill.
   - Leaderboard dengan rank dan kill setiap match, total kill, dan total poin.
   - Podium juara 1–3.
   - Tombol **Isi Data Contoh** dan **Reset**.
3. **Panduan** — aturan poin, langkah penggunaan, dan tabel placement.
4. **Empat tema**: Light, Dark, Gaming (ungu neon), Esports (merah hitam). Tema disimpan di Local Storage.

## Aturan Perhitungan

| Rank | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Poin | 12 | 9 | 8 | 7 | 6 | 5 | 4 | 3 | 2 | 1 | 0 | 0 |

- 1 kill = 1 poin.
- Poin match = poin placement + jumlah kill.
- Field rank/kill yang kosong dianggap data tidak ada dan bernilai **0**.
- Validasi (PHP): rank harus bilangan bulat 1–12; kill harus bilangan bulat ≥ 0.
- Urutan leaderboard: **total poin** terbesar → **total kill** terbesar → **urutan input** (jika masih seri).

## Struktur Proyek

```
WINrekap/
├── index.php              # Halaman Beranda, Rekap Poin, Panduan
├── includes/
│   └── functions.php      # Validasi & perhitungan (terpisah dari tampilan)
├── assets/
│   ├── style.css          # Tampilan + empat tema
│   └── app.js             # Tema Local Storage & reset form
├── tests/
│   └── run_tests.php      # Uji BVA / white box sederhana
└── README.md
```

Fungsi penting yang dapat diuji terpisah:

- `validate_rank($value, $label)`
- `validate_kill($value, $label)`
- `validate_submission($post)`
- `placement_points($rank)`
- `calculate_leaderboard($teams)`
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
- Tidak ada login, pembayaran, OCR, riwayat, atau ekspor gambar.
- Semua aset lokal, sehingga aman untuk hosting gratis seperti InfinityFree.
