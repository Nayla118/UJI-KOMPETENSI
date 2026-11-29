# Laporan — Bedah Log & Error (Sesi 2026-11-10)

Ruang lingkup: backend Laravel, queue, scheduler, log aplikasi, build Android
Status: Tidak ada kegagalan aktif. Semua error di `laravel.log` adalah riwayat
dari iterasi/test lama, bukan kondisi sekarang.

---

## 1. Pemeriksaan yang dijalankan

| Pemeriksaan | Hasil |
|---|---|
| `travelo:queue-status` | `healthy` — 0 pending, 0 gagal, oldest none |
| `queue:failed` | tidak ada job gagal |
| `travelo:release-check` | `ok: 8 · warn: 4 · fail: 0` |
| `schedule:list` | 5 command terjadwal (expire, reconcile, waitlist, purge, reminders) |
| Test backend penuh | **481 passed / 2.535 assertions** (EXIT=0) |
| Test Android | **182 tes** lulus |
| Build release R8 | sukses, 0 warning R8 |
| Route yang disebut log | sudah ada (mis. `admin.destinations.destroy-all`) |

## 2. Isi `laravel.log` (8,7 MB)

| Jumlah | Pesan | Kesimpulan |
|---|---|---|
| 127 | `Midtrans sync: refusing to mark paid on amount mismatch` | **Bukan bug** — guard sengaja, dipicu test |
| 48 | `User::bookings(): Return value must be of type HasMany` | Riwayat sebelum import `HasMany` diperbaiki; kode sekarang benar |
| 29 | `Class "Pdo\Mysql" not found` | Riwayat percobaan koneksi MySQL; `.env` sekarang `sqlite` |
| 21 | `no such table: destination_images` | Riwayat sebelum migrasi dijalankan |
| 15 | `syntax error ... endforeach` (view) | Riwayat view lama; `view:cache` sekarang sukses |
| 15 | `ambiguous column name: destinations.id` | Riwayat query yang sudah diperbaiki |
| 14 | `Unknown column 'is_popular'` | Riwayat skema MySQL lama |
| 12 | `Route [admin.destinations.destroy-all] not defined` | Riwayat; route terdaftar sekarang |
| 10 | `Undefined variable $promo` | Riwayat view promo lama |
| 10 | `Midtrans ... HTTP 400` | Key sandbox lama/charge uji; bukan alur produksi |

Semua entri di atas tercatat dengan channel `testing.*` atau berasal dari
iterasi skema lama. Tidak ada `production.ERROR` baru dari alur yang dipakai
aplikasi saat ini.

## 3. Temuan yang perlu ditindaklanjuti (ringan)

1. **Log tidak dirotasi** — 8,7 MB menumpuk. Saran: `LOG_CHANNEL=daily`
   (`LOG_DAILY_DAYS=14`) di produksi, atau truncate log lokal saat mulai sesi
   baru.
2. **19 warning build Android** — mayoritas deprecation API Android/Compose,
   bukan error. Dicatat untuk pembersihan bertahap.
3. **`--require-push` masih gagal** karena `private_key` Firebase kosong —
   sudah tercatat sebagai butuh aset pemilik.

## 4. Cara mengulang bedah ini

```bash
# backend
php artisan travelo:queue-status --strict
php artisan queue:failed
php artisan travelo:release-check
tail -n 50 storage/logs/laravel.log

# android
cd ../Travelo-Android
./gradlew :app:testDebugUnitTest :app:lintDebug
grep -c "^e: " build_*.log
```

## 5. Kesimpulan

Aplikasi dalam kondisi **sehat**: tidak ada job gagal, antrean kosong,
preflight hanya menyisakan 4 peringatan yang semuanya butuh aset/keputusan
pemilik (env produksi, domain HTTPS, identitas legal, private key Firebase).
