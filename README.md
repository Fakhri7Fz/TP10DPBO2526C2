# TP10 DPBO 2025/2026 — UPI Event Manager

## Data Diri

| Keterangan  | Data                                      |
| ----------- | ----------------------------------------- |
| Nama        | Fakhri Fauzan                             |
| NIM         | 2501536                                   |
| Kelas       | C2                                        |
| Mata Kuliah | Desain dan Pemrograman Berorientasi Objek |

## Janji

Saya Fakhri Fauzan dengan NIM 2501536 mengerjakan Tugas Praktikum 10 dalam mata kuliah Desain dan Pemrograman Berorientasi Objek. Untuk keberkahan-Nya, saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin.

---

## Deskripsi Program

UPI Event Manager adalah aplikasi web sederhana untuk mengelola kegiatan Universitas Pendidikan Indonesia. Aplikasi dibuat menggunakan PHP Native dan MySQL dengan pola **Model-View-ViewModel (MVVM)**.

Pengguna dapat mengelola unit penyelenggara, lokasi, event, peserta, dan pendaftaran peserta ke event. Setiap modul menyediakan operasi CRUD. Relasi antardata ditampilkan pada form menggunakan pilihan data induk yang telah tersimpan.

## Teknologi yang Digunakan

- PHP Native
- MySQL atau MariaDB
- PDO dan prepared statements untuk komunikasi database
- HTML murni sebagai template View
- CSS untuk tampilan responsif tanpa framework frontend

## Desain dan Fungsi Program

### 1. Konsep MVVM

MVVM memisahkan pengelolaan database, pengolahan state/data presentasi, dan struktur tampilan.

| Bagian               | File pada TP10                         | Tanggung Jawab                                                                                                                   |
| -------------------- | -------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| Entry point / router | `project/index.php`                    | Membaca `entity` dan `action`, membuat koneksi serta dependency, meneruskan request ke ViewModel, dan mengatur respons/redirect. |
| Konfigurasi          | `project/config/database.php`          | Membuat koneksi PDO berdasarkan environment variable atau nilai default lokal.                                                   |
| Model                | `project/Models/*Model.php`            | Menjalankan query database dan operasi CRUD dengan PDO. Model tidak membuat HTML atau mengetahui template.                       |
| ViewModel dasar      | `project/ViewModels/BaseViewModel.php` | Menyediakan binding template, sanitasi HTML, validasi input umum, field CSRF, dan layout.                                        |
| ViewModel entitas    | `project/ViewModels/*ViewModel.php`    | Menghubungkan Model dengan View, memvalidasi form, memformat data, dan menyiapkan placeholder.                                   |
| View                 | `project/Views/*.html`                 | Menyediakan template HTML murni dan placeholder `{{...}}`. Tidak berisi PHP atau query database.                                 |
| Aset                 | `project/assets/style.css`             | Mengatur warna, tata letak, form, tabel, dan tampilan responsif.                                                                 |
| Database             | `project/database/database.sql`        | Membuat database/tabel, foreign key, dan data awal.                                                                              |

### 2. Pure HTML View dan Server-side Data Binding

Semua file View menggunakan ekstensi `.html` dan tidak mengandung tag PHP. View hanya menyediakan elemen HTML serta placeholder, misalnya `{{event_rows}}` atau `{{form_action}}`.

ViewModel membaca template menggunakan `file_get_contents()` agar markup View tetap terpisah dari kode PHP. Data yang telah disiapkan lalu ditempatkan pada placeholder melalui `str_replace()`. Nilai dari database dan form diproses dengan `htmlspecialchars()` sebelum menjadi teks atau atribut HTML. Markup dinamis seperti baris tabel dan pilihan foreign key dibentuk oleh ViewModel dari teks yang telah di-escape.

### 3. Alur Request dan Data Binding

#### Menampilkan Daftar dan Form

1. Browser mengirim request ke `project/index.php` dengan parameter entitas dan aksi.
2. Router membuat koneksi PDO, Model, dan ViewModel yang diperlukan.
3. Router meneruskan request baca kepada ViewModel.
4. ViewModel meminta data kepada Model; Model menjalankan query dan mengembalikan data.
5. ViewModel memformat data, membuat markup dinamis yang diperlukan, dan meng-escape teks.
6. ViewModel membaca template `.html`, mengganti placeholder, lalu mengirim hasil HTML kepada router untuk ditampilkan.

#### Menambah, Mengubah, dan Menghapus Data

1. Pengguna mengirim form menggunakan POST. Form perubahan menyertakan token CSRF.
2. Router memastikan metode request dan token sesuai, lalu meneruskan data ke ViewModel.
3. ViewModel memvalidasi input dan memeriksa keberadaan record serta data induk yang dipilih.
4. Model menjalankan query CRUD dengan prepared statement.
5. Setelah berhasil, router menyimpan pesan sementara pada session dan mengarahkan pengguna ke daftar (Post/Redirect/Get).
6. Jika validasi gagal, ViewModel merender kembali form beserta pesan dan nilai input agar dapat diperbaiki.

### 4. Class Model

| Class               | Tanggung Jawab                                                                           |
| ------------------- | ---------------------------------------------------------------------------------------- |
| `UnitModel`         | CRUD unit penyelenggara dan pengambilan daftar unit untuk relasi event.                  |
| `VenueModel`        | CRUD lokasi event beserta alamat dan kapasitasnya.                                       |
| `EventModel`        | CRUD event, mengambil detail berdasarkan ID, dan membaca label unit/lokasi melalui JOIN. |
| `ParticipantModel`  | CRUD peserta dan mengambil data peserta untuk pendaftaran.                               |
| `RegistrationModel` | CRUD pendaftaran peserta ke event dan membaca label peserta/event melalui JOIN.          |

### 5. Class ViewModel

| Class                   | Tanggung Jawab                                                                                                                             |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| `BaseViewModel`         | Fungsi binding `file_get_contents()`/`str_replace()`, sanitasi `htmlspecialchars()`, validasi umum, CSRF field, flash message, dan layout. |
| `UnitViewModel`         | Menyiapkan daftar/form unit dan meneruskan CRUD setelah validasi.                                                                          |
| `VenueViewModel`        | Menyiapkan daftar/form lokasi dan memvalidasi kapasitas.                                                                                   |
| `EventViewModel`        | Menyiapkan daftar/form event, pilihan unit/lokasi, serta validasi tanggal dan foreign key.                                                 |
| `ParticipantViewModel`  | Menyiapkan daftar/form peserta dan memvalidasi email.                                                                                      |
| `RegistrationViewModel` | Menyiapkan daftar/form pendaftaran, pilihan event/peserta, dan status kehadiran.                                                           |
| `ErrorViewModel`        | Merender pesan kegagalan dengan template HTML tanpa memaparkan detail teknis.                                                              |

### 6. File View

| File                                               | Tampilan                                                   |
| -------------------------------------------------- | ---------------------------------------------------------- |
| `layout.html`                                      | Kerangka halaman, navigasi, judul, notifikasi, dan konten. |
| `unit_list.html`, `unit_form.html`                 | Daftar dan form unit penyelenggara.                        |
| `venue_list.html`, `venue_form.html`               | Daftar dan form lokasi event.                              |
| `event_list.html`, `event_form.html`               | Daftar agenda dan form event.                              |
| `participant_list.html`, `participant_form.html`   | Daftar dan form peserta.                                   |
| `registration_list.html`, `registration_form.html` | Daftar dan form pendaftaran event.                         |
| `error.html`                                       | Pesan informasi atau kegagalan.                            |

## Fitur dan Validasi

### Unit Penyelenggara

- Menampilkan, menambah, mengubah, dan menghapus unit.
- Memastikan nama unit dan fakultas/organisasi tidak kosong serta sesuai batas kolom.
- Unit yang masih digunakan oleh event tidak dapat dihapus.

### Lokasi Event

- Menampilkan, menambah, mengubah, dan menghapus lokasi.
- Memeriksa nama, alamat, dan kapasitas positif.
- Lokasi yang masih digunakan oleh event tidak dapat dihapus.

### Event

- Menampilkan daftar event dengan nama unit, lokasi, dan waktu kegiatan.
- Menambah, mengubah, dan menghapus event.
- Memeriksa nama, tanggal/waktu, panjang deskripsi, dan keberadaan unit/lokasi yang dipilih.
- Event yang masih memiliki pendaftaran tidak dapat dihapus.

### Peserta

- Menampilkan, menambah, mengubah, dan menghapus peserta.
- Memeriksa nama, nomor telepon, dan format email di server.
- Email peserta harus unik; peserta yang masih tercatat pada pendaftaran tidak dapat dihapus.

### Pendaftaran

- Menampilkan, menambah, mengubah, dan menghapus pendaftaran.
- Memeriksa keberadaan event dan peserta serta membatasi status ke pilihan yang ditentukan.
- Satu peserta hanya dapat terdaftar satu kali pada event yang sama.

Semua aksi perubahan menggunakan POST dan token CSRF. Input pengguna divalidasi di server, query dengan parameter menggunakan prepared statement, dan nilai yang ditampilkan sebagai teks HTML di-escape. Detail exception database dicatat pada log server, bukan ditampilkan kepada pengguna.

## Database

Database yang digunakan bernama `upi_event_manager`. File `project/database/database.sql` membuat lima tabel, empat foreign key, dan data awal yang relevan.

### 1. Struktur Tabel

#### Tabel `units`

| Kolom          | Tipe Data    | Keterangan                   |
| -------------- | ------------ | ---------------------------- |
| `id`           | INT UNSIGNED | Primary key, auto increment. |
| `unit_name`    | VARCHAR(120) | Nama unit penyelenggara.     |
| `faculty_name` | VARCHAR(120) | Nama fakultas/organisasi.    |
| `created_at`   | TIMESTAMP    | Waktu data dibuat.           |

#### Tabel `venues`

| Kolom        | Tipe Data    | Keterangan                                                                   |
| ------------ | ------------ | ---------------------------------------------------------------------------- |
| `id`         | INT UNSIGNED | Primary key, auto increment.                                                 |
| `venue_name` | VARCHAR(120) | Nama tempat kegiatan.                                                        |
| `location`   | VARCHAR(180) | Alamat atau lokasi kampus.                                                   |
| `capacity`   | INT UNSIGNED | Kapasitas peserta, minimal nol pada database dan divalidasi positif di form. |
| `created_at` | TIMESTAMP    | Waktu data dibuat.                                                           |

#### Tabel `events`

| Kolom            | Tipe Data    | Keterangan                   |
| ---------------- | ------------ | ---------------------------- |
| `id`             | INT UNSIGNED | Primary key, auto increment. |
| `title`          | VARCHAR(160) | Nama event.                  |
| `event_datetime` | DATETIME     | Tanggal dan waktu kegiatan.  |
| `description`    | TEXT         | Deskripsi opsional.          |
| `unit_id`        | INT UNSIGNED | Foreign key ke `units.id`.   |
| `venue_id`       | INT UNSIGNED | Foreign key ke `venues.id`.  |
| `created_at`     | TIMESTAMP    | Waktu data dibuat.           |

#### Tabel `participants`

| Kolom        | Tipe Data    | Keterangan                   |
| ------------ | ------------ | ---------------------------- |
| `id`         | INT UNSIGNED | Primary key, auto increment. |
| `full_name`  | VARCHAR(120) | Nama lengkap peserta.        |
| `email`      | VARCHAR(180) | Email peserta yang unik.     |
| `phone`      | VARCHAR(30)  | Nomor telepon peserta.       |
| `created_at` | TIMESTAMP    | Waktu data dibuat.           |

#### Tabel `registrations`

| Kolom                 | Tipe Data    | Keterangan                                       |
| --------------------- | ------------ | ------------------------------------------------ |
| `id`                  | INT UNSIGNED | Primary key, auto increment.                     |
| `event_id`            | INT UNSIGNED | Foreign key ke `events.id`.                      |
| `participant_id`      | INT UNSIGNED | Foreign key ke `participants.id`.                |
| `registration_status` | ENUM         | Status `Terdaftar`, `Hadir`, atau `Tidak hadir`. |
| `registered_at`       | TIMESTAMP    | Waktu pendaftaran dibuat.                        |

### 2. Relasi dan Aturan Foreign Key

- `units (1) -> (N) events`: setiap event dimiliki satu unit penyelenggara.
- `venues (1) -> (N) events`: setiap event menggunakan satu lokasi.
- `events (1) -> (N) registrations`.
- `participants (1) -> (N) registrations`.
- Dengan demikian, event dan peserta memiliki relasi many-to-many melalui `registrations`.
- Relasi memakai `ON DELETE RESTRICT` agar data induk yang sedang digunakan tidak terhapus, serta `ON UPDATE CASCADE` untuk menjaga referensi saat primary key berubah.
- Constraint unik pada pasangan `event_id` dan `participant_id` mencegah pendaftaran ganda untuk event yang sama.

## Cara Menjalankan Program

1. Siapkan PHP 8.0 atau lebih baru dengan ekstensi PDO MySQL, MySQL/MariaDB, dan web server lokal seperti XAMPP.
2. Jalankan Apache dan MySQL melalui XAMPP, atau gunakan PHP development server.
3. Impor `project/database/database.sql` melalui phpMyAdmin atau MySQL:

   ```sh
   mysql -u root -p < project/database/database.sql
   ```

   File SQL membuat database, tabel, relasi, dan data awal.

4. Konfigurasi database secara default:

   | Pengaturan | Nilai default       |
   | ---------- | ------------------- |
   | Host       | `127.0.0.1`         |
   | Database   | `upi_event_manager` |
   | Username   | `root`              |
   | Password   | Kosong (`''`)       |

   Untuk konfigurasi lain, atur environment variable `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS`. Konfigurasi koneksi berada pada `project/config/database.php`.

5. Jalankan dari root repository menggunakan PHP development server:

   ```sh
   php -S 127.0.0.1:8000 -t project
   ```

6. Buka aplikasi melalui browser di `http://127.0.0.1:8000`. Jika menggunakan Apache/XAMPP, akses folder `project/` di bawah `htdocs`.
7. Gunakan navigasi **Event**, **Unit**, **Lokasi**, **Peserta**, dan **Pendaftaran** untuk mengelola data.

## Dokumentasi

### Entity Relationship Diagram

Diagram berikut menunjukkan hubungan antara unit, lokasi, event, peserta, dan pendaftaran.

![Entity Relationship Diagram UPI Event Manager](dokumentasi/erd.png)

### Tampilan Aplikasi

#### Daftar Event

![Halaman daftar event](dokumentasi/01-Daftar-Event.png)

#### Unit Penyelenggara

![Halaman unit penyelenggara](dokumentasi/02-Unit-Penyelenggara.png)

#### Lokasi Event

![Halaman lokasi event](dokumentasi/03-Lokasi-Event.png)

#### Peserta Event

![Halaman peserta event](dokumentasi/04-Peserta-Event.png)

#### Pendaftaran Event

![Halaman pendaftaran event](dokumentasi/05-Pendaftaran-Event.png)

### Video Demonstrasi

[Tonton Video Demo CRUD](https://youtu.be/LcIPvJQoP_E)

## Struktur Repository

```text
TP10DPBO2526C2/
├── README.md
├── .gitignore
├── dokumentasi/
│   ├── 01-Daftar-Event.png
│   ├── 02-Unit-Penyelenggara.png
│   ├── 03-Lokasi-Event.png
│   ├── 04-Peserta-Event.png
│   ├── 05-Pendaftaran-Event.png
│   └── erd.png
├── project/
│   ├── index.php
│   ├── config/
│   │   └── database.php
│   ├── database/
│   │   └── database.sql
│   ├── Models/
│   │   ├── EventModel.php
│   │   ├── ParticipantModel.php
│   │   ├── RegistrationModel.php
│   │   ├── UnitModel.php
│   │   └── VenueModel.php
│   ├── ViewModels/
│   │   ├── BaseViewModel.php
│   │   ├── ErrorViewModel.php
│   │   ├── EventViewModel.php
│   │   ├── ParticipantViewModel.php
│   │   ├── RegistrationViewModel.php
│   │   ├── UnitViewModel.php
│   │   └── VenueViewModel.php
│   ├── Views/
│   │   ├── error.html
│   │   ├── event_form.html
│   │   ├── event_list.html
│   │   ├── layout.html
│   │   ├── participant_form.html
│   │   ├── participant_list.html
│   │   ├── registration_form.html
│   │   ├── registration_list.html
│   │   ├── unit_form.html
│   │   ├── unit_list.html
│   │   ├── venue_form.html
│   │   └── venue_list.html
│   └── assets/
│       ├── Indonesia University of Education Logo (UPI).jfif
│       └── style.css
```

## Kesimpulan

UPI Event Manager merupakan aplikasi CRUD PHP Native untuk pengelolaan event kampus dengan lima tabel yang saling berelasi. Pemisahan Model, ViewModel, dan Pure HTML View menjaga query database, pengolahan data, serta struktur tampilan memiliki tanggung jawab masing-masing. Binding dilakukan di server melalui placeholder template tanpa memasukkan PHP ke dalam file View.
