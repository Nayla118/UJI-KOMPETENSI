# Laporan — Release Readiness (Preflight + R8)

Tanggal: 2026-11-10
Ruang lingkup: Backend (Laravel) + Android (Gradle/R8) + dokumentasi
Status: Terimplementasi dan terverifikasi. 452 test backend lulus (11 test baru), 176 test Android lulus, release build R8 berhasil.

---

## 1. Latar belakang

Sisa pekerjaan sebelumnya adalah hal-hal yang butuh aset eksternal (private key
Firebase, transaksi Midtrans nyata, domain/identitas badan usaha, keystore).
Bagian itu tidak bisa diselesaikan tanpa aset tersebut, tetapi sebagian besar
**bisa diubah dari "catatan manual" menjadi pemeriksaan otomatis** sehingga
tidak bisa terlupa saat rilis. Itulah yang dikerjakan di pass ini.

---

## 2. `travelo:release-check` (baru)

File: `app/Console/Commands/ReleaseCheckCommand.php`

```bash
php artisan travelo:release-check              # tabel ok/warn/fail
php artisan travelo:release-check --strict     # exit 1 bila ada FAIL
php artisan travelo:release-check --json       # monitoring/CI
php artisan travelo:release-check --require-push  # Firebase wajib siap
```

12 pemeriksaan:

| Key | Aturan |
|---|---|
| `app_env` | `production` → ok, selain itu warn |
| `app_debug` | `true` → **fail** (stack trace bocor) |
| `app_url` | wajib `https://` → **fail** bila bukan; host ngrok/localhost → warn |
| `app_key` | kosong → fail |
| `legal_entity` | entity/email kosong → warn (halaman legal memakai fallback) |
| `mail` | driver `log`/`array` atau from kosong → warn |
| `queue` | driver `sync` → **fail** (webhook bisa diblokir gateway) |
| `firebase` | file/service account invalid → warn, atau fail dengan `--require-push` |
| `midtrans` | server key kosong → **fail** |
| `payment_ttl` | di luar 5–1440 menit → warn |
| `scheduler` | command wajib tidak terdaftar → warn |
| `storage_link` | symlink `public/storage` hilang → warn |

Warn sengaja tidak menggagalkan `--strict`, sehingga mesin pengembangan tetap
lolos; produksi harus meninjau semua warn.

### 2.1 Bukti di mesin ini

```text
APP_ENV        WARN  local (set APP_ENV=production before going live)
APP_DEBUG      OK    false
APP_URL        WARN  https://xxxx.ngrok-free.dev looks temporary (ngrok)
APP_KEY        OK    set
Legal identity WARN  TRAVELO_LEGAL_ENTITY is empty
Mail           OK    driver=brevo · from=...
Queue          OK    database — keep a worker running
Firebase push  WARN  private_key is empty or invalid — push is skipped
Midtrans       OK    sandbox · server key set
Payment window OK    60 minutes
Scheduler      OK    run cron: * * * * * php artisan schedule:run
Public storage OK    linked
ok: 8 · warn: 4 · fail: 0
```

Empat warn = tepat sisa pekerjaan yang butuh aset/keputusan pemilik.

---

## 3. Rilis Android dengan R8 (sebelumnya dimatikan)

- `app/build.gradle.kts`: `isMinifyEnabled = true` dan `isShrinkResources = true`.
- `app/proguard-rules.pro`: aturan Retrofit lama memakai placeholder
  `@retrofit.http.<methods>` yang **ditolak R8** (`Use of generics not allowed
  for java type`). Diganti dengan aturan resmi berbasis `@retrofit2.http.*`,
  plus `-dontwarn` untuk dependensi opsional.
- Verifikasi nyata: `./gradlew :app:assembleRelease` **BUILD SUCCESSFUL**
  (5m 20s), menghasilkan `app-release-unsigned.apk` **13 MB** dan melewati
  `lintVitalRelease`.
- Persyaratan tetap berlaku: build release gagal bila `travelo.releaseBaseUrl`
  kosong dan URL wajib `https://`. Saat verifikasi, URL sementara diisi di
  `local.properties` lalu dihapus lagi (file itu git-ignored).
- Test debug setelah perubahan build: **176 tes lulus**.

**Belum:** menjalankan APK minified di perangkat nyata dan signing produksi
(`keystore.properties` + keystore asli).

---

## 4. Status aset eksternal (tidak bisa diselesaikan dari sini)

| Item | Kondisi nyata | Yang dibutuhkan |
|---|---|---|
| Push Firebase | `storage/app/firebase-auth.json` ada, `project_id=travelo-818bc`, tetapi **`private_key` kosong** | private key dari service account Firebase |
| Midtrans refund | Sandbox **terjangkau**; probe status order tidak ada mengembalikan `pending/not_found` (key & auth benar) | satu transaksi sandbox yang benar-benar dibayar untuk menguji refund/rekonsiliasi |
| Domain tetap | `.env` memakai URL ngrok | domain HTTPS produksi |
| Identitas legal | `TRAVELO_LEGAL_ENTITY/EMAIL` kosong | nama badan usaha, email, alamat, review penasihat hukum |
| Release signing | `keystore.properties` belum ada | keystore produksi + password |

---

## 5. Pengujian

- `ReleaseCheckTest` — 11 tes: konfigurasi sehat lolos `--strict`, debug true
  fail, HTTP URL fail, URL ngrok hanya warn, legal kosong warn, queue sync fail,
  mail log warn, Firebase key kosong warn, `--require-push` jadi fail, Midtrans
  key kosong fail, dan laporan JSON memuat 12 pemeriksaan + summary.
- Suite backend penuh: **452 passed**, 2.429 assertions.
- Android: **176 tes**; `assembleRelease` (R8 + shrink) sukses.
- Probe Midtrans sandbox: `sandbox_reachable=yes status=pending not_found=yes`.
