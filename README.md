# HydraVision

HydraVision adalah aplikasi web untuk mengklasifikasikan kondisi hidrasi kulit dari foto mikroskop digital. Pengguna mengunggah atau mengambil foto permukaan kulit, kemudian model AI menentukan apakah kulit tersebut **Terhidrasi** atau **Kering**.

Setiap hasil dilengkapi tingkat keyakinan AI dan saran perawatan umum.

> HydraVision adalah alat bantu, bukan alat diagnosis medis. Jika keluhan kulit serius atau tidak kunjung membaik, konsultasikan dengan dokter kulit.

## Fitur

| Fitur | Tamu | User | Admin |
|---|:---:|:---:|:---:|
| Memeriksa kulit dari file, kamera, atau foto sampel | ✓ | ✓ | ✓ |
| Melihat hasil, tingkat keyakinan, dan saran perawatan | ✓ | ✓ | ✓ |
| Menyimpan hasil ke riwayat secara otomatis | – | ✓ | ✓ |
| Melihat dashboard, menyaring, dan menghapus riwayat | – | ✓ | ✓ |
| Mengubah nama dan password | – | ✓ | ✓ |
| Mengelola akun user | – | – | ✓ |
| Mengelola rekomendasi perawatan | – | – | ✓ |

**Perlindungan data**

- Foto tamu dan foto sampel tidak disimpan.
- Metadata foto, termasuk lokasi GPS, dihapus sebelum foto disimpan.
- Foto riwayat disimpan di folder privat dan dibuka melalui tautan sementara yang berlaku selama 2 jam.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Frontend | Vue 3, TypeScript, Vite |
| Backend | Laravel 13, PHP 8.4, Laravel Sanctum |
| Layanan AI | Python 3.11, FastAPI, PyTorch, timm |
| Model | DenseNet-121, masukan 224 × 224 piksel |
| Basis data | MySQL 8.0 |
| Email | Mailpit untuk pengembangan, atau server SMTP |

## Instalasi

### Kebutuhan

- [Docker](https://www.docker.com/) beserta Docker Compose
- [Git](https://git-scm.com/)
- Koneksi internet untuk pemasangan pertama

PHP, Node.js, Python, dan MySQL tidak perlu dipasang secara terpisah. GPU juga tidak diperlukan.

### Langkah pemasangan

1. Pastikan Docker sudah berjalan.

2. Ambil kode program dan masuk ke foldernya:

   ```bash
   git clone https://github.com/daffafairuzd/HydraVision.git
   cd HydraVision
   ```

3. Jalankan seluruh layanan:

   ```bash
   docker compose up -d --build
   ```

   Pemasangan pertama membutuhkan waktu lebih lama karena seluruh komponen diunduh. File `.env`, tabel basis data, akun awal, dan rekomendasi awal dibuat secara otomatis.

4. Periksa status layanan:

   ```bash
   docker compose ps
   ```

5. Setelah seluruh layanan berjalan, buka <http://localhost:5173>.

### Akun awal

Satu akun admin dan satu akun user dibuat saat pemasangan pertama. Data masuknya tercantum di [`backend/database/seeders/DatabaseSeeder.php`](backend/database/seeders/DatabaseSeeder.php). Segera ganti password kedua akun tersebut.

### Alamat layanan

| Alamat | Fungsi |
|---|---|
| <http://localhost:5173> | Aplikasi web HydraVision |
| <http://localhost:8000> | Backend (API) |
| <http://localhost:5000/health> | Status layanan AI |
| <http://localhost:8025> | Mailpit, kotak email untuk pengembangan |
| <http://localhost:8080> | phpMyAdmin, pengelola basis data |

## Cara Menggunakan

1. Buka HydraVision, kemudian tekan **Mulai Cek Kulit**.
2. Pilih foto, ambil foto dari mikroskop digital, atau gunakan foto sampel.
3. Tekan **Mulai Analisis**, kemudian baca hasil dan saran perawatannya.
4. Login jika hasil ingin disimpan ke riwayat.

Foto harus berformat JPG, JPEG, atau PNG dengan ukuran maksimal 5 MB. Gunakan mikroskop digital untuk mendapatkan hasil yang akurat.

## Perintah yang Sering Digunakan

| Perintah | Fungsi |
|---|---|
| `docker compose up -d` | Menjalankan HydraVision |
| `docker compose down` | Menghentikan HydraVision tanpa menghapus data |
| `docker compose logs -f backend` | Melihat catatan backend |
| `docker compose restart ml-service` | Memuat ulang layanan AI, misalnya setelah model diganti |

> **Peringatan:** `docker compose down -v` menghapus seluruh basis data, termasuk akun dan riwayat pengguna.

## Pengaturan Email

Email digunakan untuk mengirim tautan reset password. Secara bawaan, email ditampung oleh Mailpit dan tidak dikirim ke alamat sebenarnya.

Untuk mengirim email sungguhan, buat file `.env` di samping `docker-compose.yml`:

```env
MAIL_HOST=alamat-server-email
MAIL_PORT=587
MAIL_USERNAME=nama-pengguna
MAIL_PASSWORD=password-email
MAIL_FROM_ADDRESS=noreply@domain-anda
FRONTEND_URL=https://domain-anda
```

Setelah itu, jalankan kembali `docker compose up -d`. Jangan mengunggah file `.env` ke GitHub.

## Struktur Folder

```text
HydraVision/
├── frontend/            Halaman web (Vue 3)
├── backend/             API, akun, riwayat, dan rekomendasi (Laravel)
├── ml-service/          Layanan AI (FastAPI)
│   ├── app.py           Memuat model dan melakukan klasifikasi
│   └── models/          File bobot model (.pth)
└── docker-compose.yml   Susunan seluruh layanan
```

## Model AI

Model yang digunakan adalah DenseNet-121 dengan bobot di `ml-service/models/hydravision_densenet121.pth`. Layanan AI tidak akan berjalan jika file ini tidak ditemukan.

Akurasi pada pengujian internal adalah 94,25% (82 dari 87 foto). Foto uji diambil beberapa detik dari foto latih, sehingga akurasi pada orang baru kemungkinan lebih rendah.

**Batasan**

- Hasil hanya terdiri atas dua kelas, yaitu Terhidrasi dan Kering.
- Foto yang bukan kulit tetap menghasilkan salah satu dari dua kelas tersebut.
- Tingkat keyakinan yang tinggi tidak menjamin hasil benar.

## Solusi Masalah

| Masalah | Solusi |
|---|---|
| Unduhan berhenti dengan pesan `EOF` | Koneksi terputus. Jalankan kembali `docker compose up -d --build`. |
| Layanan analisis sedang tidak tersedia | Periksa `docker compose logs ml-service` dan pastikan file model tersedia. |
| Email reset password tidak diterima | Buka Mailpit di <http://localhost:8025>. |
| Kamera tidak dapat dibuka | Izinkan akses kamera di browser. Selain di `localhost`, kamera hanya berfungsi melalui HTTPS. |
| Port sudah digunakan | Hentikan aplikasi lain yang memakai port tersebut, atau ubah port di `docker-compose.yml`. |

## Sebelum Digunakan Secara Publik

Susunan Docker bawaan ditujukan untuk pengembangan dan demonstrasi. Sebelum dibuka untuk umum:

- gunakan HTTPS;
- ganti seluruh password bawaan, termasuk password basis data;
- ubah `APP_DEBUG` menjadi `false` dan `APP_ENV` menjadi `production`;
- tutup akses phpMyAdmin, Mailpit, basis data, dan layanan AI dari luar;
- gunakan server web produksi.

---

Dikembangkan di Telkom University bersama Human Centric Engineering (HUMIC) Research Center.
