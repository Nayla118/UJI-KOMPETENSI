# Laporan — Halaman Login Admin Bergaya Website

Tanggal: 2026-11-10
Ruang lingkup: Web admin (Blade)
Status: Selesai. 2 test baru lulus, halaman terverifikasi live.

---

## 1. Sebelumnya

`/admin/login` hanya kartu form sempit di tengah halaman: logo, judul "Sign in",
dua input, dan tautan legal. Tidak ada penjelasan produk, sehingga pengunjung
pertama tidak tahu sedang masuk ke aplikasi apa.

## 2. Sekarang

Tata letak dua kolom (`resources/views/admin/login.blade.php`):

**Panel kiri — penjelasan (bergradasi marun, gaya website):**

- Logo + nama aplikasi, bertaut ke beranda.
- Eyebrow "Panel operasional" dan judul besar:
  *"Kelola perjalanan, dari kursi pertama sampai scan terakhir."*
- Paragraf singkat tentang cakupan panel.
- Tiga keunggulan: kapasitas per tanggal & waitlist, refund adil (H-3 penuh /
  50% / kredit), dan scan yang terekam.
- Statistik nyata: jumlah destinasi, paket wisata, dan booking.
- Tautan "Lihat website →".

**Panel kanan — form:**

- Judul "Sign in" + penjelasan bahwa akun ini untuk admin/manajer/staf.
- Input `email`, `password`, `remember` (nama field tidak berubah agar test
  login staf tetap berlaku), pesan error, dan tombol Sign in.
- Kalimat persetujuan dengan tautan Syarat & Ketentuan serta Kebijakan Privasi.
- Tautan "← Kembali ke beranda" dan copyright.

**Responsif:** pada layar < `lg`, panel penjelasan tampil ringkas di atas form
(judul tetap terbaca, statistik disembunyikan agar form cepat terlihat).

**Aman:** statistik dihitung di controller dengan `try/catch`; kalau database
belum dimigrasi, halaman tetap tampil dengan angka 0 (tidak 500).

## 3. Pengujian

- `AdminLoginPageTest` — 2 tes / 13 assertions:
  1. Halaman memuat judul penjelasan, keunggulan, statistik, field form,
     tautan beranda, dan kedua dokumen legal.
  2. Halaman tetap tampil tanpa data.
- `LegalPagesTest` (login footer legal) dan `DemoStaffLoginTest` (login staf)
  tetap lulus — perilaku form tidak berubah.
- Dicek live: `GET /admin/login` mengembalikan halaman dengan teks
  "Kelola perjalanan…".
- `view:cache` dan Pint bersih.

## 4. Catatan

Tampilan visual belum diperiksa lewat tangkapan layar (tidak ada browser di
lingkungan ini). Isi dan struktur sudah diverifikasi test; jika ada bagian yang
ingin diubah (warna, foto destinasi, teks), tinggal sebutkan bagiannya.
