# Laporan Fitur — Perubahan Tanggal (Reschedule)

Tanggal: 2026-11-10
Ruang lingkup: Backend (Laravel) + Android (Kotlin Compose) + Dokumentasi
Status: Terimplementasi dan teruji. 392 test backend lulus (15 test baru), 170 test Android lulus (10 test baru), Pint bersih.

---

## 1. Masalah yang diselesaikan

Sebelumnya pembatalan adalah satu-satunya perubahan booking yang mungkin.
Traveller yang hanya ingin memindahkan tanggal harus membatalkan booking, lalu
kehilangan 50% atau 100% nominal sesuai kebijakan refund, walaupun dana yang
sama bisa dipakai untuk tanggal lain. Untuk agen travel, pindah tanggal adalah
permintaan harian, bukan pengecualian.

Reschedule memakai pipeline yang sudah ada (`booking_change_requests`, approval
admin, activity log, push notification) sehingga tidak menambah tabel, job, atau
gateway pembayaran baru.

---

## 2. Backend

### 2.1 Konfigurasi

`config/travelo.php` bagian baru `reschedule`:

| Env | Default | Arti |
|---|---|---|
| `TRAVELO_RESCHEDULE_MIN_DAYS` | `2` | Jarak minimal tanggal baru dari hari ini |
| `TRAVELO_RESCHEDULE_MAX_DAYS` | `365` | Batas maksimal tanggal baru ke depan |

Keduanya juga ditulis di `.env.example`.

### 2.2 Model

`App\Models\BookingChangeRequest`:

- konstanta `TYPE_RESCHEDULE = 'reschedule'`, `TYPES` memuat kedua tipe,
- `requested_date` masuk `$fillable` dan di-cast `date`,
- helper `isReschedule()`, dan `typeLabel()` mengenali `Reschedule`.

Kolom `requested_date` sudah ada di tabel sejak desain awal, jadi **tidak ada
migrasi baru** dan tidak ada operasi destruktif.

### 2.3 Service

`App\Services\BookingChangeService`:

- `request()` kini menerima `$type` dan `$requestedDate`. Semua syarat lama
  (pemilik, `paid` + `confirmed`, tanggal belum lewat, tiket `unused`, tidak ada
  request `pending`) berlaku untuk kedua tipe.
- Validasi reschedule (`rescheduleTarget`):
  - `requested_date` wajib, format `Y-m-d`,
  - tidak boleh sama dengan tanggal saat ini (`same_date`),
  - minimal `min_days_before` hari (`too_soon`) dan maksimal `max_days_ahead`
    hari (`too_far`),
  - harus tersedia kursi untuk seluruh pengunjung (`full` / `closed`).
- `approve()` memilih jalur berdasarkan tipe. Untuk reschedule,
  `approveReschedule()`:
  - mengunci baris `tour_packages` (`lockForUpdate`) lalu mengecek ulang
    ketersediaan di dalam transaksi yang sama,
  - menolak jika tanggal target sudah lewat (`past_visit`) atau kursi habis,
  - memindahkan `bookings.booking_date`,
  - menaikkan `bookings.ticket_version` sehingga **QR dan kode cadangan lama
    tidak valid** (`TicketService::evaluate` membandingkan versi),
  - mengisi `refund_status = not_applicable` (tidak ada uang berpindah),
  - menulis activity log `Booking rescheduled by approved request` dengan
    `from_date`, `to_date`, `ticket_version`.
- `reject()` mencatat description sesuai tipe (`Booking reschedule rejected`).
- `overrideRefund()`/`markRefunded()` sudah menjaga `type === cancellation`,
  sehingga tidak ada aksi refund untuk reschedule.

### 2.4 API

`POST /api/bookings/{id}/change-requests`

```json
{
  "type": "reschedule",
  "requested_date": "2026-12-01",
  "reason": "Kantor memindahkan jadwal cuti"
}
```

- `type` divalidasi dengan `Rule::in(BookingChangeRequest::TYPES)`.
- `requested_date` wajib (`requiredIf`) saat `type = reschedule`.
- Respons `data` dan `latest_change_request` di `/api/my-bookings` sekarang
  menyertakan `requested_date`.

Kode alasan yang bisa muncul di `data.reason`: `invalid_type`, `not_paid`,
`past_visit`, `ticket_finished`, `pending_exists`, `missing_date`,
`invalid_date`, `same_date`, `too_soon`, `too_far`, `full`, `closed`,
`missing_package`.

### 2.5 Panel admin & push

- `admin/change-requests`: kolom tanggal menampilkan **Visit date** dan
  **New date** untuk reschedule, tombol menjadi *Approve new date*, dan blok
  refund/override/retry disembunyikan untuk tipe ini.
- `PushNotificationService::notifyChangeRequest` memakai judul/badan berbeda:
  *Date change approved/rejected* dengan tanggal baru, bukan *Cancellation*.

---

## 3. Android

- `BookingChangeRequest` mendapat `requestedDate`, `isReschedule`,
  `TYPE_RESCHEDULE`.
- `BookingChangeRequestInput` mengirim `requested_date`.
- `TraveloRepository.requestBookingReschedule()` dan
  `MyBookingsViewModel.requestReschedule()`; `requestBookingCancellation()`
  tetap ada sebagai pembungkus `requestBookingChange()`.
- `RescheduleRules` (Kotlin murni) memegang jendela tanggal yang sama dengan
  server: `earliestDate`, `latestDate`, `validate`, dan pesan penolakan.
- `RescheduleRequestDialog` di kartu **Booking Saya**:
  - tombol **Change date** di samping **Cancel booking**,
  - date picker dengan `minDate`/`maxDate` dari `RescheduleRules`,
  - menampilkan tanggal saat ini dan tanggal baru,
  - alasan opsional, dan penjelasan bahwa approval dibutuhkan serta tiket lama
    tidak berlaku.
- `ChangeRequestNotice` memakai label *Date change* + baris **New date**, dan
  detail booking menampilkan kartu **Date change approved** dengan pengingat
  membuka ulang e-ticket.

---

## 4. Pengujian

Backend (`php artisan test`): **392 passed**, 2.261 assertions.

`tests/Feature/RescheduleRequestTest.php` — 15 tes:

1. pengajuan tidak memindahkan booking (tanggal, `ticket_version` tetap 1),
2. `requested_date` wajib,
3. tanggal sama ditolak,
4. jendela minimal,
5. jendela maksimal,
6. tanggal penuh,
7. tanggal ditutup,
8. booking belum dibayar,
9. tiket sudah dipakai,
10. approval memindah `booking_date` dan mempertahankan pembayaran,
11. approval membuat token lama tidak valid (`reason = invalid_token`),
12. approval gagal bila kursi habis setelah request dibuat,
13. approval gagal bila tanggal target sudah lewat,
14. rejection tidak mengubah tanggal,
15. reschedule tidak bisa ditandai refund.

`BookingChangeRequestTest`: tes lama "reschedule tidak diterima" diganti
"tipe perubahan tidak dikenal ditolak".

Android (`./gradlew :app:testDebugUnitTest`): **170 tes, 0 gagal** — termasuk
8 tes `RescheduleRulesTest` dan 2 tes kelayakan baru di
`BookingChangeEligibilityTest`. `lintDebug` dijalankan pada pass ini.

---

## 5. Batasan

- Reschedule hanya memindahkan tanggal untuk paket yang sama; pindah paket
  belum didukung.
- Tidak ada biaya perubahan tanggal. Jika nanti diperlukan biaya atau selisih
  harga, alur approval perlu ditambah perhitungan nominal.
- Perubahan tanggal tidak mengubah data pengunjung atau dokumen identitas.
- Verifikasi di perangkat/emulator belum dilakukan pada pass ini; bukti yang
  ada adalah unit test, kompilasi, lint, dan build.
