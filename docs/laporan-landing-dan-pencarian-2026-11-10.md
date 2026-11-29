# Laporan — Landing Page, Pencarian Instan, Destinasi Baru

Tanggal: 2026-11-10
Ruang lingkup: Web publik + Android + data destinasi
Status: Selesai. 3 test landing baru lulus, Android build sukses.

---

## 1. Halaman awal website (landing publik)

Sebelumnya `GET /` hanya melakukan redirect ke `/admin`, sehingga pengunjung
pertama tidak melihat apa pun tentang Travelo.

Sekarang `/` merender `resources/views/landing.blade.php`:

- **Hero** dengan judul besar, penjelasan singkat, dua tombol aksi, dan
  kartu e-ticket ilustrasi.
- **Statistik** jumlah destinasi, paket, dan booking (dihitung dari database).
- **Enam destinasi unggulan** dengan foto, kota, dan harga mulai
  (`withMin tourPackages`).
- **Empat keunggulan** (harga transparan, e-ticket QR, refund, scan gerbang).
- **Tiga langkah cara kerja**.
- **Panel CTA** dan footer dengan tautan syarat/privasi.
- Desain mandiri (CSS inline, tanpa build step) dan responsif; pada layar kecil
  kartu hero disembunyikan dan menu diringkas.
- Jika database belum siap, halaman tetap tampil dengan daftar kosong (tidak 500).

## 2. Pencarian

### Android
- Sebelumnya kolom pencarian punya aksi `onSearch` tetapi layar tidak
  mengirimkannya, jadi menekan tombol **Search** di keyboard tidak melakukan
  apa-apa dan pengguna menekan berulang.
- Sekarang `ExploreScreen` mengirim `onSearch = viewModel.submitSearch`:
  - pencarian langsung dieksekusi tanpa menunggu debounce;
  - saat mengetik, hasil tetap diperbarui otomatis setelah 350 ms;
  - indikator "refreshing" muncul sehingga perubahan terlihat.

### Admin web
- Form pencarian di halaman daftar (destinasi, paket, booking, pengguna, dan
  halaman lain yang memakai `input[type=search]` dalam form GET) sekarang
  **mengirim otomatis 450 ms setelah berhenti mengetik**, dengan filter lain
  tetap terbawa. Tanpa JavaScript, tombol Search/Enter tetap bekerja seperti
  biasa.

## 3. Destinasi tambahan

`DestinationSeeder` ditambah empat destinasi baru dengan deskripsi, kategori,
rating, koordinat visual, dan foto:

1. Kepulauan Raja Ampat (Papua Barat) — populer
2. Pulau Belitung (Bangka Belitung)
3. Labuan Bajo & Pulau Komodo (NTT) — populer
4. Taman Nasional Wakatobi (Sulawesi Tenggara)

Seeder bersifat idempoten (`firstOrCreate`), dijalankan ulang tanpa duplikat.
Total destinasi di database pengembangan: **30**.

## 4. Pengujian

- `LandingPageTest` (3 tes / 11 assertions):
  - halaman tampil tanpa login, memuat nama destinasi dan harga mulai;
  - tetap tampil saat database kosong;
  - tidak membocorkan istilah internal admin.
- Android: `compileDebugKotlin` + `testDebugUnitTest` **BUILD SUCCESSFUL**.
- `php artisan view:cache` OK, Pint bersih.

## 5. Belum dikerjakan

- Gambar destinasi memakai URL Unsplash (bukan aset lokal); untuk produksi
  sebaiknya diunggah ke storage sendiri agar tidak bergantung pada pihak ketiga.
- Peta interaktif pada landing belum ada (koordinat sudah tersedia di data).
