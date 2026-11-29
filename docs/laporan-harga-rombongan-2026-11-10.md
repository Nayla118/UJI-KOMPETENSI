# Laporan — Harga Dewasa / Anak / Bayi (Batch 2)

Tanggal: 2026-11-10
Ruang lingkup: Backend + Android
Status: Selesai. 9 test backend baru + 6 test Android baru lulus.

---

## 1. Masalah

Satu paket punya satu harga untuk semua orang. Rombongan keluarga harus
menghubungi admin untuk harga anak, sehingga paket keluarga sulit dijual dan
total di aplikasi tidak pernah mencerminkan komposisi rombongan.

## 2. Aturan harga

| Kategori | Tarif | Jika kolom kosong |
|---|---|---|
| Dewasa | `tour_packages.price` | — (wajib) |
| Anak | `child_price` | memakai harga dewasa |
| Bayi | `infant_price` | gratis |

- Minimal 1 dewasa.
- `adult_count + child_count + infant_count` harus sama dengan `people_count`.
- `people_count` tetap total yang memakan kuota tanggal dan yang dicocokkan
  dengan jumlah baris identitas pengunjung.
- Subtotal dihitung **di dalam transaksi** dengan baris paket dikunci; angka
  dari klien tidak pernah dipakai langsung.
- Promo (persen/fixed) dihitung dari subtotal rombongan yang sama, dengan
  batas diskon tidak melebihi subtotal.

## 3. Perubahan skema (aditif)

`tour_packages`: `child_price`, `infant_price` (decimal, nullable).

`bookings`: `adult_count`, `child_count`, `infant_count`
(unsigned small int, default 0). Migrasi mengisi `adult_count = people_count`
untuk semua booking lama, sehingga harga historis tidak berubah.

## 4. Yang berubah di kode

- `TripPricingService` — harga satuan, subtotal, rincian invoice, normalisasi
  dan validasi pembagian.
- `PromoService::subtotal()/validate()` — menerima pembagian opsional; tanpa
  pembagian tetap "semua dewasa" (kompatibel).
- `Api\BookingController::store()` — validasi `adult_count` dkk, simpan
  pembagian, hitung subtotal, teruskan ke promo.
- `Api\PromoController` — pratinjau promo bisa menyertakan pembagian.
- `InvoiceService` + `invoices/booking.blade.php` — baris per kategori
  (`Dewasa`, `Anak`, `Bayi`) dengan `jumlah x harga satuan`.
- `TourPackageResource` — mengirim `child_price` dan `infant_price`.
- Form admin & owner — input harga anak/bayi (placeholder menjelaskan arti
  kosong).
- Android — `PartyPricing` (pratinjau lokal), tiga stepper di layar booking,
  `BookingRequest` mengirim pembagian, model `TourPackage`, `TourPackageDetail`
  dan `Booking` membaca field baru. Harga anak/bayi diambil dari API detail
  paket, bukan dari argumen navigasi.

## 5. Pengujian

Backend `tests/Feature/TripPricingTest.php` — 9 tes / 32 assertions:

1. Pembagian menentukan total (2 dewasa + 1 anak + 1 bayi = Rp 1.300.000).
2. Tanpa pembagian tetap seperti dulu (3 × harga dewasa).
3. Pembagian yang tidak berjumlah `people_count` ditolak 422.
4. Tanpa dewasa ditolak.
5. Anak ikut harga dewasa bila `child_price` kosong; bayi gratis.
6. Tarif bayi dipakai bila diisi.
7. Promo 10% dihitung dari subtotal rombongan.
8. Invoice memuat baris Dewasa/Anak/Bayi dengan harga satuan.
9. Booking lama (hanya dewasa) tidak memunculkan baris anak.

Android `PartyPricingTest` — 6 tes (total, fallback anak, bayi gratis/berbayar,
angka negatif, validitas pembagian vs kapasitas). `:app:testDebugUnitTest` dan
`:app:compileDebugKotlin` **BUILD SUCCESSFUL**.

## 6. Catatan

- Identitas pengunjung tetap wajib untuk setiap traveller, termasuk bayi;
  pembagian hanya mengubah harga.
- Belum ada batas usia otomatis (mis. anak > 12 ditolak): kategori dipilih
  pemesan, sama seperti kebanyakan OTA.
