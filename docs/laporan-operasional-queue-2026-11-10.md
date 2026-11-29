# Laporan Operasional — Queue Worker & Scheduler

Tanggal: 2026-11-10
Ruang lingkup: Backend (Laravel) + dokumentasi operasional
Status: Terimplementasi dan terverifikasi. 402 test backend lulus (10 test baru), Pint bersih.

---

## 1. Masalah yang diselesaikan

`QUEUE_CONNECTION=database` dan scheduler sudah aktif di kode, tetapi tidak ada
cara memastikan keduanya benar-benar berjalan:

- jika **queue worker** mati, auto-refund berhenti di status `processing` dan job
  menumpuk di tabel `jobs` tanpa error apa pun;
- jika **scheduler** mati, booking belum dibayar tidak pernah kedaluwarsa,
  kursi tidak dilepas, dokumen identitas tidak dihapus, pengingat H-1 tidak
  terkirim;
- dokumentasi lama hanya menulis `php artisan queue:work` (tanpa daftar antrean)
  sehingga job `refunds` tidak akan diproses oleh worker yang hanya mendengar
  `default`.

Pekerjaan ini menutup tiga hal itu: perintah diagnosa, verifikasi end-to-end,
dan dokumentasi produksi.

---

## 2. Yang ditambahkan

### 2.1 Perintah baru `travelo:queue-status`

File: `app/Console/Commands/QueueStatusCommand.php`

Read-only. Melaporkan:

- koneksi + driver antrean,
- jumlah job menunggu, dipecah per antrean (`default`, `refunds`, ...),
- umur job terlama,
- jumlah job gagal + waktu kegagalan terakhir.

Opsi:

| Opsi | Arti |
|---|---|
| `--json` | Keluaran JSON untuk monitoring |
| `--strict` | Exit code `1` bila ada masalah |
| `--max-pending=25` | Ambang jumlah job menunggu |
| `--max-age=900` | Ambang umur job terlama (detik) |

Perilaku penting:

- menyimpan `created_at` sebagai Unix timestamp (format default driver
  `database`) **dan** string datetime; keduanya dibaca benar,
- driver selain `database` (mis. `sync`) dilaporkan tanpa menghitung, tidak
  menghasilkan false alarm,
- tabel `jobs`/`failed_jobs` yang hilang dilaporkan sebagai masalah, bukan crash.

### 2.2 Verifikasi end-to-end

Bukti bahwa antrean benar-benar mengalir pada database development:

1. Dispatch job nyata ke tabel `jobs` → `jobs pending: 1`.
2. `php artisan queue:work --once --queue=default --tries=1` → `DONE`.
3. Cache key penanda yang ditulis job terbaca → `probe=ok | jobs=0`.
4. `php artisan travelo:queue-status --strict` → `Result: healthy`, exit `0`.

Job penanda dihapus setelah verifikasi dan `queue:flush` dijalankan, jadi tidak
ada job gagal yang tertinggal. Data booking/demo tidak disentuh.

### 2.3 Scheduler

`php artisan schedule:list` menampilkan:

| Ekspresi | Command |
|---|---|
| `* * * * *` | `travelo:expire-unpaid-bookings` (tanpa overlap) |
| `0 2 * * *` | `travelo:purge-identity-documents` |
| `0 9 * * *` | `travelo:send-trip-reminders` |

Registrasi ini sekarang dikunci oleh `tests/Feature/SchedulerTest.php`, sehingga
command yang sengaja/tidak sengaja dihapus akan gagal di CI.

### 2.4 Dokumentasi

- `DOKUMENTASI.md` §18 baru: konfigurasi, worker dev, cron + supervisor
  produksi, cek kesehatan, dan checklist verifikasi setelah deploy.
- `PROYEK.md` §7.1/§7.2: perintah worker yang benar
  (`--queue=refunds,default`), `queue:restart` setelah deploy, dan
  `travelo:queue-status --strict` sebagai healthcheck.
- `README.md` §6: ringkasan worker + healthcheck dengan tautan ke §18.

---

## 3. Pengujian

| Test | Isi |
|---|---|
| `QueueStatusTest` | 7 tes: antrean kosong sehat, hitungan per antrean, `--strict` gagal saat backlog, umur job, job gagal, mode non-strict tetap exit `0`, driver non-database. |
| `SchedulerTest` | 3 tes: ketiga command terjadwal dengan ekspresi yang benar, dan expiry berjalan tiap menit tanpa overlap. |

Hasil: **402 test backend lulus**, Pint bersih.

---

## 4. Batasan

- Perintah ini tidak menghitung antrean pada driver non-database (Redis/SQS),
  karena tabel `jobs` bukan sumber datanya.
- Healthcheck belum dipasang ke monitoring eksternal (cron/uptime service);
  yang disiapkan adalah perintah + exit code-nya.
- Worker di lingkungan nyata (supervisor) belum diuji di server karena
  lingkungan pengembangan berjalan di Windows.
