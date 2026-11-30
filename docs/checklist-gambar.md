# Checklist Gambar Travelo

Diperbarui otomatis dari `Travelo-Backend/database/database.sqlite`.

## Status

| Item | Status |
|---|---|
| 24 gambar utama yang tadinya rusak (URL 404) | **SELESAI** — diunduh ke `storage/app/public/` dan disimpan sebagai path lokal (tanpa hotlink) |
| Gambar utama lain yang masih URL eksternal (Unsplash) | 18 destinasi + 29 paket, semuanya masih HTTP 200 |
| Galeri foto (`destination_images`, `tour_package_images`) | masih 0 baris (30 destinasi + 41 paket) |
| Foto dipakai beberapa item (duplikat) | masih ada, lihat bagian 3 |
| 17 gambar unik di `storage/app/public` (nama hash) | tidak dipakai database, dibiarkan |

## 1. Selesai — gambar utama baru (file lokal)

| Item | File |
|---|---|
| Destinasi #3 Yogyakarta | `destinations/yogyakarta-tugu-monument.jpg` |
| Destinasi #8 Komodo | `destinations/komodo-island-aerial.jpg` |
| Destinasi #13 Pantai Pulau Merah | `destinations/pantai-pulau-merah.jpg` |
| Destinasi #14 Candi Borobudur | `destinations/candi-borobudur.jpg` |
| Destinasi #15 Candi Prambanan | `destinations/candi-prambanan.jpg` |
| Destinasi #16 Malioboro & Keraton Yogyakarta | `destinations/malioboro-street.jpg` |
| Destinasi #17 Kawah Putih | `destinations/kawah-putih.jpg` |
| Destinasi #19 Kota Tua Jakarta | `destinations/kota-tua-fatahillah.jpg` |
| Destinasi #23 Gili Trawangan | `destinations/gili-trawangan-beach.jpg` |
| Destinasi #26 Danau Toba | `destinations/danau-toba.jpg` |
| Destinasi #28 Tana Toraja | `destinations/tana-toraja-kete-kesu.jpg` |
| Destinasi #33 Pulau Belitung | `destinations/pantai-tanjung-tinggi-belitung.jpg` |
| Paket #5 Javanese Heritage Tour | `tour-packages/yogya-keraton.jpg` |
| Paket #14 Komodo Dragon Safari | `tour-packages/komodo-dragon.jpg` |
| Paket #23 Banyuwangi Explore (Ijen + Pulau Merah) 3 Hari 2 Malam | `tour-packages/kawah-ijen.jpg` |
| Paket #24 Borobudur Heritage 1 Hari | `tour-packages/borobudur-sunrise.jpg` |
| Paket #25 Prambanan + Keraton Sehari Penuh | `tour-packages/prambanan-sunset.jpg` |
| Paket #26 Jogja City Tour 1 Hari | `tour-packages/jogja-tugu-night.jpg` |
| Paket #27 Jogja Budaya 2 Hari 1 Malam | `tour-packages/kotagede-jogja.jpg` |
| Paket #28 Ciwidey Day Trip dari Bandung | `tour-packages/kawah-putih-ciwidey.jpg` |
| Paket #30 Jakarta Heritage Walk Setengah Hari | `tour-packages/jakarta-fatahillah-square.jpg` |
| Paket #35 Gili Escape 3 Hari 2 Malam | `tour-packages/gili-trawangan-sunset.jpg` |
| Paket #39 Toba Cultural Trip 3 Hari 2 Malam | `tour-packages/danau-toba-samosir.jpg` |
| Paket #42 Toraja Heritage 3 Hari 2 Malam | `tour-packages/toraja-tongkonan.jpg` |

## 2. Belum ada — galeri foto semua item

Tambah 3-5 foto per item lewat panel admin: **Destinasi > Edit > Galeri**, **Paket > Edit > Galeri**.

## 3. Belum rapi — satu foto dipakai beberapa item

### Destinasi

- (2x) Labuan Bajo + Labuan Bajo & Pulau Komodo
- (2x) Lombok + Kepulauan Raja Ampat
- (2x) Bali + Tanah Lot
- (3x) Bandung + Kota Batu + Jalan Braga & Kuliner Bandung
- (2x) Bromo + Gunung Bromo

### Paket

- (2x) Mount Rinjani Trekking + Rinjani Trekking 3 Hari 2 Malam
- (3x) Komodo Island Adventure + Open Trip Komodo 3 Hari 2 Malam + Komodo Day Trip
- (2x) Raja Ampat Diving Paradise + Raja Ampat Island Hopping 4 Hari 3 Malam
- (2x) Bali Beach & Culture Tour + Bali Sunset Tour Setengah Hari
- (4x) Raja Ampat Expedition + Pink Beach & Snorkeling + Bunaken Snorkeling Day Trip + Manado Diving 3 Hari
- (3x) Bandung Family Getaway + Batu Family Trip 2 Hari 1 Malam + Bandung Food & City Tour 1 Hari
- (2x) Nusa Penida Day Trip + Nusa Penida Escape 2 Hari 1 Malam
- (4x) Bromo Sunrise Tour + Bromo & Ijen Expedition + Bromo Sunrise Tour 1 Hari + Bromo & Ijen Expedition 3 Hari 2 Malam
