# Laporan — Halaman Login Admin (versi minimalis)

Tanggal: 2026-11-10
Ruang lingkup: Web admin (Blade + controller)
Status: Selesai. 2 test khusus login lulus, seluruh suite 502 tes.

---

## 1. Keputusan desain

Versi pertama terlalu banyak teks (tiga paragraf + daftar). Untuk gaya
**minimalis modern**, halaman login sekarang memakai satu foto destinasi
sebagai latar, satu judul besar, satu kalimat penjelas, dan form yang bersih.
Prinsipnya:

- **Satu fokus per area** — kiri bercerita, kanan mengerjakan.
- **Sedikit kata** — 6 kata untuk judul ("Semua trip, satu panel."), satu
  kalimat pendukung, sisanya angka.
- **Nyata, bukan stok** — latar memakai foto destinasi unggulan dari database
  (fallback gradasi bila data kosong).
- **Sentuhan modern** — sudut membulat besar, field empuk tanpa border tebal,
  tombol pil, tipografi Nunito tebal dengan letter-spacing rapat.

## 2. Susunan

**Kiri (visual):**
- Latar foto destinasi + overlay gradasi gelap agar teks terbaca.
- Logo dan nama aplikasi di atas.
- Chip kecil "Panel operasional".
- Judul besar dua baris + satu kalimat: paket, kapasitas, pembayaran, refund,
  scan — "tanpa spreadsheet".
- Statistik ringkas: **destinasi · paket · booking** (angka nyata).
- Tautan "Lihat website →".

**Kanan (form):**
- Eyebrow "Masuk", judul "Selamat datang kembali.", satu kalimat penjelas.
- Field email dan password bergaya *filled* (warna krem, fokus cincin marun),
  plus tombol **Lihat/Sembunyikan** password (tanpa library).
- "Ingat saya di perangkat ini".
- Tombol pil **Masuk**.
- Mikrokopi legal dengan tautan Syarat & Kebijakan Privasi.
- "← Beranda" dan copyright.

**Mobile (<900px):** panel visual menyusut jadi banner 240px dengan judul
ringkas; statistik dan tautan "Lihat website" disembunyikan agar form langsung
terlihat.

## 3. Keamanan & kompatibilitas

- Nama field (`email`, `password`, `remember`), route `admin.login`, dan CSRF
  tidak berubah — login staf/manajer tetap berjalan (`DemoStaffLoginTest`).
- Statistik dan foto diambil di controller dengan `try/catch`; bila database
  kosong, halaman tetap tampil (gradasi + angka 0).
- Foto yang dipakai adalah URL yang sudah ada di data destinasi (Unsplash),
  sehingga tidak ada berkas rahasia atau data pribadi yang terekspos.

## 4. Pengujian

- `AdminLoginPageTest` — 2 tes / 13 assertions: teks baru, statistik, field
  form, tautan legal, dan render tanpa data.
- `LegalPagesTest` + `DemoStaffLoginTest` tetap lulus.
- `view:cache` sukses; Pint bersih.
- Verifikasi live: `GET /admin/login` mengembalikan "Semua trip, satu panel."
  dan field `name="email"`.

## 5. Catatan

Tampilan visual belum diperiksa lewat tangkapan layar (lingkungan ini tidak
punya browser). Struktur dan isi sudah teruji; jika ingin ganti foto, warna,
atau susunan (form di kiri), cukup sebutkan.
