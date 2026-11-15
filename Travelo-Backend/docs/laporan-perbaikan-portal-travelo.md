# Laporan Audit & Perbaikan Portal Travelo

Tanggal: 12 November 2026
Lingkup: portal web `/admin`, `/staff`, dan alur role `admin`, `manager`, `gate_staff`, `traveller`
Status akhir: **seluruh suite test hijau** dan **smoke test live 49/49 lolos**

---

## 1. Ringkasan

Audit dilakukan pada seluruh role dan fitur portal: dashboard, laporan & export, destinasi,
paket wisata, promo, booking, perubahan/cancellation, refund, pembayaran, staff, manager,
scanner tiket, dokumen identitas visitor, activity log, import CSV, dan halaman detail.

Ditemukan **17 masalah** yang dikelompokkan:

| Prioritas | Jumlah | Dampak |
|---|---|---|
| P0 | 9 | Kebocoran data finansial, fitur manager terkunci, halaman 500, aksi UI gagal (419) |
| P1 | 5 | UI menyesatkan, data region tidak bisa dipelihara, otorisasi export tidak konsisten, test usang |
| P2 | 3 | Konten detail paket tidak tampil, dokumentasi import kurang, copy UI menyesatkan |

Semua masalah di atas sudah diperbaiki. Pekerjaan role-migration yang belum di-commit
tidak dihapus atau di-revert.

---

## 2. Matriks akses final

| Fitur | Admin | Manager | Gate staff | Traveller |
|---|---|---|---|---|
| Dashboard revenue `/admin` | ✅ | ✅ | ❌ 403 | ❌ |
| Laporan & export revenue | ✅ | ✅ | ❌ 403 | ❌ |
| Export booking | ✅ | ✅ | ❌ 403 | ❌ |
| Destinasi / paket / promo / booking | ✅ (semua) | ✅ (semua) | ❌ | ❌ |
| Change request & refund | ✅ | ✅ | ❌ | ❌ |
| Dokumen identitas visitor | ✅ | ✅ | ❌ 403 | ❌ |
| Reissue tiket | ✅ | ✅ | ❌ | ❌ |
| Scanner & redeem tiket | ✅ | ❌ 403 | ✅ (region sendiri) | ❌ |
| Activity log | ✅ | ✅ | ❌ 403 | ❌ |
| Kelola staff (gate) | ✅ | ✅ | ❌ | ❌ |
| Kelola akun manager / user | ✅ | ❌ 403 | ❌ | ❌ |
| Import CSV | ✅ | ❌ 403 | ❌ | ❌ |
| Moderasi review | ✅ | ❌ 403 | ❌ | ❌ |

Catatan desain:

- **Manager mengelola semua destinasi.** Tidak ada lagi penugasan destinasi per manager.
- **Region hanya membatasi gate staff** saat scan/redeem (`user_regions` → `destinations.region`).
- **Manager tidak memegang `tickets.redeem`**, sehingga tidak bisa scan/redeem.
- Dokumen visitor memakai `visitor_documents.view` + scope destinasi, bukan `tickets.redeem`.

---

## 3. Temuan dan perbaikan

### P0 — Blocker, keamanan, dan halaman rusak

#### 3.1 Gate staff bisa membuka dashboard revenue
**Root cause:** route `/admin` hanya memakai `permission:portal.access`, yang juga dimiliki
gate staff. Dashboard menampilkan ringkasan pendapatan perusahaan.

**Perbaikan:** dashboard, `/admin/reports`, `/admin/reports/data`, dan `/admin/reports/export`
sekarang memakai `permission:reports.revenue` (`routes/web.php`).

**Bukti:** gate staff `GET /admin` → 403, `GET /admin/reports` → 403, `GET /admin/reports/export` → 403.

#### 3.2 Manager tidak bisa membuka activity log
**Root cause:** route `/admin/activity-logs` berada di grup `permission:admin.manage`, padahal
manager memegang `activity.view` dan bukan `admin.manage`.

**Perbaikan:** route dipindahkan ke grup portal dan tetap memakai `permission:activity.view`.

**Bukti:** manager `GET /admin/activity-logs` → 200; gate staff → 403.

#### 3.3 Manager tidak bisa mereview dokumen visitor
**Root cause:** route review/download dokumen ikut berada di grup `permission:tickets.redeem`,
yang sengaja tidak dimiliki manager.

**Perbaikan:** grup route dipisah:
- scanner/redeem → `tickets.redeem`
- reissue → `tickets.reissue`
- review/download dokumen → `visitor_documents.view` + `User::canViewVisitorDocuments($destinationId)`
  (scope destinasi).

**Bukti:** manager `PATCH /admin/visitors/{id}/document-review` → 200 dan status tersimpan;
gate staff → 403.

#### 3.4 Manager tidak bisa reissue tiket
**Root cause:** sama, route `tickets.reissue` berada di grup scanner.

**Perbaikan:** route reissue dipindah ke grup portal dengan middleware `permission:tickets.reissue`.

**Bukti:** manager `POST /admin/bookings/{id}/ticket/reissue` → 200, `ticket_version` naik,
token baru dikembalikan.

#### 3.5 Halaman tambah promo 500
**Root cause:** partial `admin/promos/_form.blade.php` memakai `$promo->...` padahal pada
halaman create variabel `$promo` tidak didefinisikan (`Attempt to read property on null`).

**Perbaikan:** `$promo = $promo ?? null`, seluruh akses diubah menjadi null-safe (`$promo?->`).
Partial legacy `owner/promos/_form.blade.php` juga diperbaiki.

**Bukti:** `GET /admin/promos/create` → 200; `POST /admin/promos` tanpa tanggal → 302 dan
baris tersimpan dengan `starts_at`/`expires_at` null.

#### 3.6 Halaman edit staff 500
**Root cause:** `regionNames()` mengembalikan `Collection`, lalu dipakai pada konteks yang
mengharapkan array.

**Perbaikan:** pemakaian di controller/view diubah ke `regionNames()->all()`.

**Bukti:** `GET /admin/staff/{id}/edit` → 200; `PATCH /admin/staff/{id}` → 302 dan region tersimpan.

#### 3.7 Aksi review dokumen & reissue gagal 419 di browser
**Root cause:** JavaScript pada halaman booking membaca `meta[name="csrf-token"]`, tetapi
**tidak ada layout** (`admin`, `staff`, `owner`) yang merender meta tersebut. Header menjadi
`X-CSRF-TOKEN: undefined`, sehingga semua fetch POST/PATCH ditolak 419.

**Perbaikan:** menambahkan `<meta name="csrf-token" content="{{ csrf_token() }}">` pada ketiga layout.

**Bukti:** live smoke test dengan cookie + CSRF nyata: review dokumen 200, reissue 200.

#### 3.8 Dokumen yang ditolak tidak bisa direview ulang
**Root cause:** `has_document` hanya bernilai true untuk status `pending`/`verified`. Setelah
ditolak, controller mengembalikan 409 dan UI menampilkan “No document uploaded yet”, sehingga
salah-tolak tidak bisa dikoreksi.

**Perbaikan:** helper baru `BookingVisitor::hasStoredDocument()` (file ada dan belum `purged`,
termasuk `rejected`), dipakai oleh controller review dan tampilan booking. `has_document`
tetap dipakai untuk reuse identitas agar dokumen yang ditolak tidak ikut dipakai ulang.

**Bukti:** manager menolak dokumen → dokumen tetap tampil dengan tombol Verify → verify ulang
→ 200 dan alasan penolakan dibersihkan.

#### 3.9 Booking detail tidak punya UI review dokumen & reissue
**Root cause:** route dan controller tersedia, tetapi tidak ada antarmuka web.

**Perbaikan:** `admin/bookings/show.blade.php` menampilkan:
- daftar visitor + status dokumen + masked identity + tombol View / Verify / Reject
- panel e-ticket: versi tiket, status pemakaian, kelayakan, tombol Reissue, dan token baru

Visibilitas panel mengikuti permission, jadi gate staff tidak melihat panel sensitif.

---

### P1 — Alur kerja dan konsistensi otorisasi

#### 3.10 UI penugasan destinasi manager menyesatkan
**Root cause:** manager sudah mengakses semua destinasi, tetapi form create/edit masih
menampilkan checkbox `destinations[]` dan controller masih melakukan validasi + `sync()`.
Data yang disimpan tidak pernah membatasi akses, sehingga UI berbohong.

**Perbaikan:**
- checkbox dihapus dari create/edit;
- validasi, query, dan `sync()` di `ManagerController` dihapus;
- index menampilkan “Semua destinasi”;
- input `destinations[]` legacy diabaikan (tidak menulis `destination_user`);
- copy form diperbarui.

Tabel `destination_user` dibiarkan (kompatibilitas data lama), tetapi bukan lagi sumber
otorisasi manager.

**Bukti:** create/edit tidak mengandung `name="destinations[]"`; update dengan input legacy
tidak membuat baris pivot.

#### 3.11 Region destinasi tidak bisa diedit/diimpor
**Root cause:** `region` dipakai untuk scope gate staff, tetapi tidak ada di form maupun
CSV import. Nilai lama hanya diisi default dari `city`.

**Perbaikan:**
- field Region di form create/edit destinasi;
- validasi `region` dan fallback ke `city` bila kosong;
- import CSV membaca kolom `region` (fallback ke `city` untuk string kosong);
- help text import menjelaskan kolom region.

**Bukti:** create tanpa region → region = city; PATCH region → tersimpan; import dua baris
(multi-region) → region benar; baris tanpa region → fallback ke city.

#### 3.12 Otorisasi export tidak konsisten
**Root cause:** export laporan dan export booking tercampur pada permission yang terlalu
luas/salah.

**Perbaikan:**
- export laporan → `reports.revenue`
- export booking → `bookings.view`
- export user/destinasi/paket tetap `admin.manage` (admin saja)

**Bukti:** manager export laporan & booking 200; gate staff 403; admin 200.

#### 3.13 Scanner ganda dan layout staff tidak lengkap
**Root cause:** view scanner admin dan staff terduplikasi; layout staff tidak punya
`@stack('styles')`, sehingga style tambahan tidak dimuat.

**Perbaikan:** partial bersama `partials/ticket-scanner.blade.php`, kedua view memakainya;
staff layout menambahkan `@stack('styles')`; scanner staff memakai layout staff dan tetap
region-scoped melalui `accessibleDestinationIds()`.

**Bukti:** gate staff `/staff/scanner` 200 dan hanya melihat destinasi region-nya;
manager `/admin/scanner` 403.

#### 3.14 Test usang mengunci perilaku role lama
**Root cause:** suite masih mengasumsikan role `owner`, akses revenue untuk owner, dan
scanner untuk manager.

**Perbaikan:** test diperbarui agar sesuai matriks final, ditambah regression test baru:
- `tests/Feature/PortalRegressionTest.php` (13 test)
- `OwnerAccessTest`, `TicketScannerUiTest`, `TourPackageDetailContentTest`,
  `ReportServiceTest`, `SecurityFlowTest`, `TicketLifecycleTest`,
  `BookingChangeRequestTest`.

**Bukti:** baseline 20 failed / 321 passed → akhir **355 passed (2091 assertions), 0 failed**.

---

### P2 — Kelengkapan konten & dokumentasi

#### 3.15 Detail paket wisata tidak menampilkan konten penting
**Root cause:** halaman `admin/tour-packages/show.blade.php` tidak merender itinerary,
meeting point, terms, inclusions/exclusions, meskipun data tersedia.

**Perbaikan:** section Itinerary, Meeting Point & Terms (dengan link Google Maps bila ada
koordinat), serta Inclusions & Exclusions ditambahkan.

#### 3.16 Dokumentasi import CSV kurang
**Perbaikan:** help text import destinasi menjelaskan kolom `region` dan fallback ke `city`.

#### 3.17 Copy UI manager masih menyebut penugasan destinasi
**Perbaikan:** teks create/edit/index manager diperbarui menjadi “Manager dapat mengakses
semua destinasi”.

---

## 4. File yang berubah (utama)

**Routing & permission**
- `Travelo-Backend/routes/web.php`
- `Travelo-Backend/config/permissions.php`

**Controller & model**
- `app/Http/Controllers/Admin/TicketController.php`
- `app/Http/Controllers/Admin/ManagerController.php`
- `app/Http/Controllers/Admin/DestinationController.php`
- `app/Models/User.php` (`accessibleDestinationIds`, `regionNames`, `canViewVisitorDocuments`)
- `app/Models/BookingVisitor.php` (`hasStoredDocument`)
- `app/Services/ImportService.php`

**View**
- `resources/views/admin/bookings/show.blade.php`
- `resources/views/admin/tour-packages/show.blade.php`
- `resources/views/admin/promos/_form.blade.php`
- `resources/views/owner/promos/_form.blade.php`
- `resources/views/admin/managers/{index,create,edit}.blade.php`
- `resources/views/admin/destinations/{create,edit}.blade.php`
- `resources/views/admin/import/index.blade.php`
- `resources/views/partials/ticket-scanner.blade.php`
- `resources/views/admin/scanner.blade.php`
- `resources/views/layouts/{admin,staff,owner}.blade.php`

**Test**
- `tests/Feature/PortalRegressionTest.php` (baru)
- `tests/Feature/{OwnerAccessTest,TicketScannerUiTest,TourPackageDetailContentTest,ReportServiceTest,SecurityFlowTest,TicketLifecycleTest,BookingChangeRequestTest}.php`

---

## 5. Verifikasi

### 5.1 Test suite

```
php artisan test

Tests:    355 passed (2091 assertions)
Duration: 41.63s
```

Baseline sebelum perbaikan: 20 failed / 321 passed.

### 5.2 Live HTTP smoke test

Dijalankan terhadap server nyata `http://127.0.0.1:8000` dengan login, cookie, dan CSRF
sungguhan. Data uji dibuat sementara lalu dibersihkan kembali.

**Hasil: 49 checks, 0 failed.**

Cakupan:

- **Admin:** login, dashboard, laporan, export laporan, activity log, create promo,
  create/edit destinasi + region, form manager tanpa assignment, edit staff, detail booking,
  reissue tiket, review dokumen.
- **Manager:** dashboard, laporan, export laporan, export booking, activity log,
  scanner 403, users 403, managers 403, redeem 403, detail booking dengan panel
  dokumen/reissue, tolak dokumen, verify ulang dokumen yang ditolak.
- **Gate staff:** redirect ke scanner, `/staff/scanner` 200, dashboard/laporan/export/
  activity log 403, redeem token invalid 422.
- **Traveller:** login portal ditolak.

State yang dipulihkan setelah smoke test:

- promo `SMOKE10` dihapus;
- destinasi uji dihapus;
- `ticket_version` booking dikembalikan;
- status dokumen visitor dikembalikan ke `pending`.

### 5.3 Cara mengulang verifikasi

```bash
cd Travelo-Backend
php artisan test
php artisan test --filter=PortalRegressionTest
```

---

## 6. Catatan operasional

1. **Data live berbeda dari seeder.** Di database live, akun `staff@travelo.com` tidak ada;
   akun gate yang aktif adalah `gate@travelo.com` dengan region `Denpasar`.
   Seeder demo mendefinisikan `admin@travelo.com`, `manager@travelo.com`,
   `staff@travelo.com`, `traveller@travelo.com`.
2. **Import tetap admin-only.** Manager dapat mengelola destinasi/paket secara manual dan
   mengekspor laporan/booking, tetapi route import CSV memerlukan `admin.manage`.
3. **Prefix `/owner` dipertahankan sebagai redirect legacy** ke dashboard sesuai role,
   bukan lagi panel terpisah.
4. **Tabel `destination_user` tidak dihapus** untuk kompatibilitas, tetapi tidak lagi
   memengaruhi akses manager dan tidak lagi ditulis oleh UI manager.
5. **Perubahan belum di-commit.** Seluruh pekerjaan role-migration yang sudah ada tetap
   dipertahankan; laporan ini tidak melakukan reset/checkout.
