# Laporan Operasional Admin — Antrean Dokumen & Log Scan

Tanggal: 2026-11-10
Ruang lingkup: Backend (Laravel, Blade) + dokumentasi
Status: Terimplementasi dan terverifikasi. 424 test backend lulus (10 test baru), Pint bersih, Blade cache bersih.

---

## 1. Masalah yang diselesaikan

Dua pekerjaan operasional sebelumnya tidak punya layar, walaupun endpoint dan
service-nya sudah ada:

1. **Antrean review dokumen pengunjung.** Verifikasi dokumen adalah satu-satunya
   jalan menuju status `verified`, dan tiket baru terbit setelah semua dokumen
   pengunjung verified. Tanpa halaman antrean, staf harus membuka booking satu
   per satu untuk mencari pekerjaan — tidak ada cara melihat "apa yang
   menunggu" atau "sudah berapa lama".
2. **Log scan global.** Riwayat scan hanya tersedia untuk gate staff
   (`/staff/scanner/history`, hanya scan miliknya) dan owner. Admin/supervisor
   tidak punya halaman untuk menjawab "siapa memindai tiket apa, kapan".

Keduanya juga tercatat sebagai keterbatasan di `DOKUMENTASI.md` §8 sebelum
pekerjaan ini.

---

## 2. Antrean dokumen pengunjung

### 2.1 Halaman `/admin/visitors`

`app/Http/Controllers/Admin/VisitorDocumentController.php` +
`resources/views/admin/visitors/index.blade.php`.

- **Filter status**: `pending` (default), `verified`, `rejected`.
- **Urutan**: untuk `pending`, unggahan terlama dulu (traveller sedang
  menunggu dan tiketnya tertahan); untuk status lain, review terbaru dulu.
- **Pencarian**: nama pengunjung, nama/email pemesan, atau id booking.
- **Kartu ringkasan**: jumlah menunggu, verified, rejected, dan jumlah yang
  menunggu lebih dari **2 hari** (disorot merah sebagai overdue).
- **Aksi langsung dari tabel**: View (dokumen privat), Verify, Reject.
  Reject wajib alasan (prompt) dan memakai endpoint yang sudah ada
  (`PATCH /admin/visitors/{visitor}/document-review`), jadi aturan validasi,
  audit log, dan pemeriksaan kepemilikan tetap satu pintu.
- **Status tiap baris** menampilkan alasan penolakan sebelumnya agar staf tidak
  mengulang keputusan yang sama tanpa konteks.
- **Otorisasi berlapis**: route `permission:visitor_documents.view`,
  controller memeriksa permission lagi, dan query dibatasi
  `accessibleDestinationIds()` sehingga manager hanya melihat destinasi yang
  boleh diaksesnya. `gate_staff` dan traveller mendapat 403.
- **Menu sidebar** "Visitor documents" muncul hanya untuk pemegang permission.

### 2.2 Kenapa bukan halaman baru dari nol

Endpoint review, download dokumen, dan service identitas sudah teruji; halaman
ini hanya menyediakan antrean dan tombol. Tidak ada perubahan skema database.

---

## 3. Log scan global

### 3.1 Halaman `/admin/scanner/history`

`Admin\TicketController::history()` +
`resources/views/admin/scanner-history.blade.php`.

- Menampilkan semua booking dengan `ticket_used_at` terisi: waktu scan, booking,
  traveller, paket/destinasi, jumlah pengunjung, dan **petugas yang memindai**
  (relasi baru `Booking::scannedBy()` → `ticket_used_by`).
- Filter rentang tanggal (`from`/`to`) dan pencarian nama traveller, nama
  petugas, nama destinasi, atau id booking.
- Kartu ringkasan: scan hari ini, 7 hari terakhir, dan total sepanjang waktu.
- Data berasal dari kolom yang sudah ada (`ticket_used_at`, `ticket_used_by`),
  jadi tidak ada tabel log baru dan tidak ada duplikasi sumber kebenaran.

### 3.2 Permission baru: `scanner.history.all`

Permission lama `scanner.history` berarti "riwayat scan sendiri" dan dimiliki
gate staff. Memakai permission itu untuk halaman admin akan membuat gate staff
bisa membuka log seluruh portal. Karena itu ditambahkan:

| Permission | Arti | Pemegang |
|---|---|---|
| `scanner.history` | Riwayat scan sendiri | `gate_staff` |
| `scanner.history.all` | Log scan seluruh portal | `admin` (`*`), `manager` |

Route memakai middleware `permission:scanner.history.all`, controller memeriksa
ulang permission yang sama, dan menu sidebar mengikuti permission itu.

---

## 4. Pengujian

`tests/Feature/AdminOperationsPagesTest.php` — 10 tes:

1. antrean hanya menampilkan dokumen `pending` (dan label "Waiting 3 days"),
2. filter status menampilkan dokumen `verified`,
3. pencarian berdasarkan nama pengunjung dan id booking,
4. manager dapat membuka antrean dan menyimpan review (status + reviewer),
5. gate staff & traveller tidak bisa membuka antrean (403),
6. log scan menampilkan booking, petugas, dan destinasi,
7. filter tanggal menyembunyikan scan di luar rentang,
8. pencarian nama petugas (dan keadaan kosong menampilkan pesan),
9. gate staff tidak bisa membuka log scan global (403),
10. manager bisa membuka log scan global.

Suite penuh: **424 passed**, 2.335 assertions. `pint --test` bersih dan
`php artisan view:cache` berhasil (semua Blade valid).

Bukti tambahan: semua halaman dirender oleh test (`assertSee` pada nama
pengunjung, tombol/aksi, nama petugas, dan pesan kosong), jadi bukan hanya
route yang ada — view benar-benar dirender tanpa error.

---

## 5. Batasan

- **Belum diuji dengan kamera/perangkat nyata** untuk alur scan; halaman log
  hanya membaca data hasil scan.
- Tidak ada export CSV untuk antrean dokumen atau log scan; export yang ada
  hanya untuk booking/user/destinasi/paket.
- Tidak ada notifikasi ke staf saat antrean dokumen menumpuk; hanya sorotan
  visual overdue.
- Penugasan staff ke destinasi (`staff_destinations`) masih lewat database —
  satu-satunya keterbatasan admin yang tersisa dari daftar awal.
