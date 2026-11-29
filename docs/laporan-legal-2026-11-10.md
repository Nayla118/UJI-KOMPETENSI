# Laporan Fitur — Halaman Legal Publik (Syarat & Privasi)

Tanggal: 2026-11-10
Ruang lingkup: Backend (Laravel, Blade) + Android (Kotlin Compose) + dokumentasi
Status: Terimplementasi dan terverifikasi. 432 test backend lulus (8 test baru), 173 test Android lulus (3 test baru), Pint bersih.

---

## 1. Masalah yang diselesaikan

Sebelumnya aplikasi hanya meminta persetujuan di layar pendaftaran ("I agree to
Travelo's terms of service and privacy policy") **tanpa dokumen yang bisa
dibaca**. Tidak ada halaman syarat/privasi publik, tidak ada tautan dari email
transaksional, dan tidak ada identitas penyelenggara yang bisa dihubungi.

Untuk ujian/rilis ini masalah nyata: consent tanpa dokumen tidak bisa
dipertanggungjawabkan, dan calon traveller tidak bisa memeriksa kebijakan
retensi dokumen identitas sebelum mengunggah KTP.

---

## 2. Backend

### 2.1 Halaman publik

| Halaman | URL | Versi |
|---|---|---|
| Syarat & Ketentuan | `/terms` | `TRAVELO_TERMS_VERSION` |
| Kebijakan Privasi | `/privacy` | `TRAVELO_PRIVACY_VERSION` (sama dengan versi consent saat daftar) |

`App\Http\Controllers\LegalController` merender view publik tanpa middleware
auth. `?lang=id|en` mengganti bahasa untuk kunjungan itu; nilai lain diabaikan
dan kembali ke `APP_LOCALE`.

### 2.2 Isi

- Teks lengkap di `lang/id/legal.php` dan `lang/en/legal.php`:
  - **Syarat (12 bagian)**: definisi, akun & keamanan, pemesanan & harga,
    pembayaran, tiket & dokumen pengunjung, perubahan tanggal/pembatalan/refund
    (100/50/0 dan grace 24 jam), kewajiban pengunjung, penolakan masuk, force
    majeure, batasan tanggung jawab, kekayaan intelektual, pengaduan &
    perubahan.
  - **Privasi (12 bagian)**: ringkasan, data yang dikumpulkan, dasar & tujuan,
    dokumen identitas (privat, review manual, retensi 90 hari), Midtrans,
    berbagi data, keamanan, retensi, hak traveller, anak, cookie, perubahan.
- Dokumen menyebut bahwa **versi Bahasa Indonesia yang mengikat**.
- Angka di dokumen mengikuti perilaku sistem yang sebenarnya: tier refund,
  grace 24 jam, retensi 90 hari, Midtrans, dan review dokumen manual.

### 2.3 Identitas penyelenggara

```env
TRAVELO_LEGAL_ENTITY=
TRAVELO_LEGAL_EMAIL=
TRAVELO_LEGAL_ADDRESS=
TRAVELO_TERMS_VERSION=2026-11-10
TRAVELO_LEGAL_UPDATED_AT=2026-11-10
```

Ditampilkan di kartu meta dan blok kontak. Jika kosong, halaman memakai nama
aplikasi dan `MAIL_FROM_ADDRESS` sebagai cadangan (agar tidak ada halaman rusak
saat demo), tetapi **wajib diisi sebelum produksi**.

### 2.4 Tautan

- Footer login admin: Terms · Privacy.
- Footer setiap email transaksional (layout email bersama).
- Header halaman legal: ID/EN switch + tautan antar dokumen.

---

## 3. Android

- `util/LegalLinks.kt`: membangun `/terms` dan `/privacy` dari `BASE_URL` yang
  sama dengan API (trailing slash dinormalisasi, `?lang=` opsional) dan helper
  membuka browser.
- Layar **pendaftaran**: di bawah teks persetujuan ada tombol **Read terms** dan
  **Privacy policy**, jadi dokumen bisa dibaca *sebelum* checkbox disetujui.
- **Profil → Help & support**: dua tombol yang sama di bagian bawah sheet.

---

## 4. Pengujian

| Test | Isi |
|---|---|
| `LegalPagesTest` (8) | `/terms` publik & default Inggris; versi ID; `/privacy` menampilkan versi consent + retensi 90 hari + Midtrans; bahasa tak dikenal fallback; dua halaman saling tertaut; kontak memakai config; fallback `MAIL_FROM_ADDRESS`; footer login admin memuat kedua tautan |
| `LegalLinksTest` (3) | path `/terms` & `/privacy`; slash ganda dinormalisasi; `?lang` hanya saat diisi |

Hasil: **432 test backend lulus** (2.364 assertions), **173 test Android lulus**,
Pint bersih, `php artisan view:cache` sukses.

Verifikasi tambahan: halaman benar-benar dirender oleh test (bukan hanya route
terdaftar), dan footer email transaksional diuji lewat render mailable.

---

## 5. Batasan

- Isi dokumen adalah **draft operasional**, bukan nasihat hukum. Tinjauan
  penasihat hukum dan pengisian identitas badan usaha/DPO tetap diperlukan
  sebelum produksi.
- Belum ada halaman legal khusus untuk admin/staff atau per-destinasi.
- Belum ada mekanisme persetujuan ulang otomatis saat versi privasi naik;
  versi hanya disimpan saat pendaftaran.
