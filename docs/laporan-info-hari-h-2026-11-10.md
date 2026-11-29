# Laporan — Info Hari-H di Tiket (Batch 1)

Tanggal: 2026-11-10
Ruang lingkup: Backend + Android
Status: Selesai. 7 test backend baru lulus, build Android sukses.

---

## 1. Masalah

Pertanyaan paling sering di hari-H: "kumpul di mana, jam berapa, hubungi
siapa?". Sebelumnya paket hanya punya `meeting_point` + koordinat; jam
kunjungan dan kontak operator tidak ada sama sekali, sehingga traveller harus
menebak atau menghubungi admin.

## 2. Yang ditambahkan

Migrasi aditif `2026_11_10_000002_add_trip_info_to_tour_packages_table.php`:

| Kolom | Isi | Contoh |
|---|---|---|
| `visit_time` | rentang jam kunjungan (teks bebas) | `08:00 - 10:00` |
| `operator_name` | nama pemandu/operator | `Pak Budi` |
| `operator_phone` | nomor yang bisa dihubungi | `+62 812 3456 7890` |

Semua nullable supaya paket lama tidak perlu diisi ulang.

Data mengalir ke:

1. **Panel admin** (`/admin/tour-packages/create|edit|show`) — input + validasi
   panjang, tampil di halaman detail.
2. **Form owner** dan halaman detail owner.
3. **API** `GET /api/tour-packages/{id}` — `visit_time`, `operator_name`,
   `operator_phone` (plus `meeting_point` yang sudah ada).
4. **Invoice/e-ticket HTML** — blok "Jam kunjungan / Titik kumpul / Operator"
   di kartu tiket.
5. **Email bukti pembayaran** (HTML + teks) — baris tambahan.
6. **Android** — `TourPackage`/`TourPackageDetail` memuat field baru; layar
   detail paket menampilkan bagian "Meeting point & trip info", dan dialog
   e-ticket menampilkan jam kunjungan, titik kumpul, serta operator.

## 3. Perilaku untuk data kosong

- Nilai kosong tidak dirender (bukan "Not specified" berjajar di tiket).
- Booking paket lama tetap bisa membuka invoice dan e-ticket.
- Diuji lewat `test_packages_without_trip_info_still_render`.

## 4. Pengujian

`tests/Feature/TripInfoTest.php` — 7 tes / 27 assertions:

1. Admin menyimpan info hari-H saat membuat paket.
2. Admin bisa mengubah dan mengosongkan sebagian field.
3. Validasi panjang `visit_time` (50) dan `operator_phone` (50).
4. Endpoint publik mengembalikan keempat field.
5. Invoice/e-ticket memuat jam, titik kumpul, operator.
6. Email bukti pembayaran memuat info yang sama.
7. Paket tanpa info hari-H tetap render normal.

Android: `:app:testDebugUnitTest` + `:app:compileDebugKotlin` **BUILD SUCCESSFUL**.

## 5. Catatan

- Tidak ada perubahan pada alur pembayaran, kuota, atau token tiket.
- Field ini murni informasional; jika operator berganti pada hari-H, admin
  tinggal mengubah paket dan tiket yang di-generate ulang akan ikut berubah.
