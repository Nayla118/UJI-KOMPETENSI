# Laporan — Kalender Kunjungan `.ics` (Batch 4a)

Tanggal: 2026-11-10
Ruang lingkup: Backend
Status: Selesai. 4 test baru lulus.

---

## 1. Masalah

Tiket sudah punya tanggal, jam kunjungan, titik kumpul, dan kontak operator,
tetapi traveller harus membuka aplikasi untuk melihatnya di hari-H. Pengingat
kalender adalah cara termurah agar tanggal kunjungan tidak terlewat.

## 2. Endpoint

`GET /api/bookings/{id}/calendar.ics` (auth Sanctum, throttle 20/menit).

- Hanya untuk booking yang sudah lunas (`isInvoiceable`): booking orang lain →
  404 (lookup melalui relasi `user->bookings()`), belum lunas → 409.
- `Content-Type: text/calendar; charset=UTF-8`, lampiran
  `travelo-booking-{id}.ics`.
- Isi:
  - `UID: booking-{id}@travelo` (idempoten, impor ulang tidak menggandakan);
  - `DTSTART;VALUE=DATE` dan `DTEND;VALUE=DATE` (sehari penuh);
  - `SUMMARY` judul paket;
  - `LOCATION` titik kumpul + destinasi + kota;
  - `DESCRIPTION` nomor booking, jam kunjungan, nama & nomor operator, dan
    pengingat membuka e-ticket untuk QR.
- Teks di-*escape* (`\\`, `,`, `;`, newline) dan baris >75 oktet dilipat sesuai
  RFC 5545, jadi file dapat diimpor Google Calendar/Apple Calendar/Outlook.

## 3. Pengujian

`tests/Feature/BookingCalendarTest.php` — 4 tes / 15 assertions:

1. File memuat VCALENDAR, tanggal mulai/selesai, judul, titik kumpul, jam
   kunjungan, dan operator.
2. Traveller lain mendapat 404.
3. Booking belum lunas mendapat 409.
4. Koma dan titik koma di-escape.

## 4. Belum dikerjakan di batch ini

- Tombol "Add to calendar" di aplikasi Android (butuh FileProvider + intent
  kalender). Endpoint sudah siap dipakai kapan saja.
