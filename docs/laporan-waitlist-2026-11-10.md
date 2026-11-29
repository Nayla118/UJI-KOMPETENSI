# Laporan — Waitlist Tanggal Penuh (Batch 3)

Tanggal: 2026-11-10
Ruang lingkup: Backend + Android + scheduler
Status: Selesai. 9 test backend baru lulus, Android build sukses.

---

## 1. Masalah

Tanggal yang penuh hanya menampilkan "tidak tersedia". Traveller pergi, padahal
kursi sering kembali (pembayaran kedaluwarsa, pembatalan, perubahan tanggal,
kapasitas dinaikkan admin). Tidak ada cara menangkap permintaan itu.

## 2. Perilaku

- `POST /api/waitlist` — bergabung untuk paket + tanggal + jumlah orang.
  - tanggal masih tersedia → 422 `available` (suruh booking langsung);
  - tanggal ditutup → 422 `closed`;
  - bergabung lagi → memperbarui `people_count`, bukan duplikat.
- `GET /api/waitlist` — entri aktif milik user (`waiting`/`notified`).
- `DELETE /api/waitlist/{id}` — batalkan.
- Waitlist **tidak memesan kursi**; kuota tidak berubah dan tidak ada booking
  yang dibuat otomatis.
- `travelo:notify-waitlist` setiap 15 menit:
  - membaca sisa kursi nyata lewat `AvailabilityService` (bukan asumsi);
  - menandai `notified` + `notified_at` lalu mengirim push;
  - `--dry-run` mencetak calon penerima tanpa mengubah data;
  - `--limit=100` membatasi jumlah entri per putaran.
- Booking yang berhasil untuk tanggal itu menandai entri `converted`, jadi
  sweep berikutnya tidak lagi menotifikasi user tersebut.

## 3. Skema

`waitlist_entries`: `tour_package_id`, `user_id`, `date`, `people_count`,
`status` (`waiting|notified|converted|cancelled`), `notified_at`, unique
(`tour_package_id`, `user_id`, `date`).

## 4. Android

Di layar booking, saat tanggal terpilih **penuh** (bukan ditutup) muncul tombol
**Join the waitlist**. Sukses menampilkan "You're on the waitlist…"; tanggal
yang ditutup tidak menampilkan tombol.

## 5. Pengujian

`tests/Feature/WaitlistTest.php` — 9 tes / 32 assertions:

1. Bergabung saat tanggal penuh.
2. Tanggal tersedia ditolak (`reason=available`).
3. Bergabung dua kali tetap satu entri dengan jumlah orang terbaru.
4. Pembatalan entri.
5. Sweep tidak menotifikasi saat masih penuh, menotifikasi setelah kursi
   dilepas.
6. `--dry-run` tidak mengubah apa pun.
7. Booking sukses mengubah entri menjadi `converted`.
8. Command terjadwal `*/15 * * * *` dengan `withoutOverlapping`.
9. Daftar hanya menampilkan entri aktif + judul paket.

Android: `:app:compileDebugKotlin` + `:app:testDebugUnitTest` **BUILD
SUCCESSFUL** (test lama tetap lulus).

## 6. Catatan

- Notifikasi push bergantung pada kredensial Firebase; bila belum diisi,
  status entri tetap berubah dan traveller melihatnya di aplikasi.
- Waitlist sengaja tidak memberi prioritas/penahanan kursi: siapa cepat, dia
  dapat — mencegah kursi "menganggur" karena menunggu balasan.
