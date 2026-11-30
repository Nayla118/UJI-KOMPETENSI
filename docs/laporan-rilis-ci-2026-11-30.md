# Laporan — Kesiapan rilis 2026-11-30

Lingkungan: Windows lokal + CI GitHub Actions
Ruang lingkup: menutup sisa Fase 1 yang bisa dikerjakan dari kode.

## Ringkasan

| Item | Sebelum | Sesudah |
|---|---|---|
| `composer audit` | 5 advisory (3 paket Symfony) | **bersih** |
| CI GitHub | belum pernah jalan | **hijau** (backend + Android) |
| Test backend | 521 | **523 lulus / 2.714 assertions** |
| Test Android (CI) | belum pernah jalan | **lulus** (`testDebugUnitTest`) |
| `travelo:release-check` | 9 OK · 3 WARN | **10 OK · 2 WARN · 0 FAIL** |
| Identitas legal | kosong | terisi (entity, email, alamat) |
| QR di PDF tiket | kosong (tidak bisa dipindai) | terverifikasi terbaca |
| Queue worker | mati, 6 job menggantung | jalan, healthy |
| Scheduler | tidak jalan | jalan (`schedule:work`) |
| Commit lokal | 25 belum di-push | sudah di-push |

## 1. Patch keamanan

`composer update symfony/routing symfony/http-kernel symfony/mailer symfony/mime
symfony/http-foundation --with-dependencies`:

| Paket | Dari | Ke |
|---|---|---|
| symfony/http-kernel | v7.4.23 | v7.4.25 |
| symfony/http-foundation | v7.4.23 | v7.4.25 |
| symfony/mailer | v7.4.22 | v7.4.24 |
| symfony/mime | v7.4.22 | v7.4.24 |
| symfony/routing | v7.4.23 | v7.4.24 |
| symfony/var-dumper | v7.4.22 | v7.4.24 |
| egulias/email-validator | 4.0.4 | 4.0.5 |

`composer audit`: **No security vulnerability advisories found.**

## 2. CI hijau

Tiga kegagalan setup diperbaiki di `.github/workflows/ci.yml`:

1. **Vite manifest tidak ada** → semua halaman web gagal
   (`ViteManifestNotFoundException`). Ditambah langkah `actions/setup-node`
   + `npm ci` + `npm run build` sebelum test.
2. **`setup-android` gagal** karena meminta paket `tools` yang sudah tidak
   dipublikasikan sdkmanager, dan prompt lisensinya tidak punya tty. Diganti
   dengan persiapan SDK langsung: `yes | sdkmanager --licenses` lalu install
   `platform-tools`, `platforms;android-35`, `build-tools;35.0.0`.
3. **Cache npm** menunjuk root repo, padahal lockfile ada di `Travelo-Backend/`
   → ditambah `cache-dependency-path`.

Satu penyebab kegagalan test (bukan setup): 8 test membuat booking ujung-ke-ujung
sehingga benar-benar memanggil Midtrans Snap lewat cURL. Test itu hanya lulus di
mesin yang punya kunci sandbox dan jaringan, dan gagal 502 di CI. Ditambahkan
trait `tests/Concerns/FakesSnapGateway.php` yang men-stub `createSnapToken`.
Seluruh suite sekarang lulus dengan server key yang sengaja dirusak
(`MIDTRANS_SERVER_KEY=SB-Mid-server-BROKEN…`) — bukti tidak ada lagi
ketergantungan jaringan.

Run terakhir:
<https://github.com/Nayla118/UJI-KOMPETENSI/actions/runs/46446597528>

## 3. Identitas legal

Diisi di `Travelo-Backend/.env` (tidak masuk repo):

```dotenv
TRAVELO_LEGAL_ENTITY="Travelo — Nayla Aisyah"
TRAVELO_LEGAL_EMAIL="aisyahnayla828@gmail.com"
TRAVELO_LEGAL_ADDRESS="Indonesia"
TRAVELO_LEGAL_UPDATED_AT=2026-11-30
```

Diverifikasi muncul di `/terms` dan `/privacy`.

## 4. Sisa WARN preflight (memang butuh keputusan pemilik)

| Check | Alasan |
|---|---|
| `APP_ENV=local` | Sengaja: demo di laptop dengan `php artisan serve`. Untuk rilis nyata: `APP_ENV=production` + `optimize:clear`. |
| `APP_URL` ngrok | Domain sementara; berubah setiap tunnel di-restart. Untuk rilis: domain HTTPS tetap. |

Midtrans masih **sandbox** dan QRIS belum diaktifkan di dashboard — keduanya di
luar kode.

## 5. Proses yang harus tetap hidup saat demo

| Proses | Perintah | Log |
|---|---|---|
| Web server | `php artisan serve --host=127.0.0.1 --port=8000` | `.logs/laravel.log` |
| Tunnel publik | `ngrok http 8000` | `.logs/ngrok.out` |
| Queue worker | `php artisan queue:work --queue=refunds,default --tries=3` | `.logs/queue.log` |
| Scheduler | `php artisan schedule:work` | `.logs/scheduler.log` |

Verifikasi cepat:

```bash
php artisan travelo:release-check
php artisan travelo:queue-status      # harus: Result: healthy
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/
```
