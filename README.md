# Leave Management API

RESTful API untuk sistem manajemen cuti karyawan, dibangun dengan **Laravel 12**, **PostgreSQL**, **Laravel Sanctum** (JWT Authentication), dan **Laravel Socialite** (OAuth Google).

---

## Daftar Isi

- [Tech Stack](#tech-stack)
- [Fitur](#fitur)
- [Arsitektur Sistem](#arsitektur-sistem)
- [Alur Sistem](#alur-sistem)
- [Instalasi & Setup](#instalasi--setup)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Struktur Folder](#struktur-folder)
- [API Endpoints](#api-endpoints)
- [API Documentation](#api-documentation)
- [Video Demo](#video-demo)
- [Role & Authorization](#role--authorization)
- [Business Logic](#business-logic)

---

## Tech Stack

| Teknologi | Versi | Keterangan |
|-----------|-------|------------|
| PHP | >= 8.2 | Backend language |
| Laravel | 12.x | Framework utama |
| PostgreSQL | 15+ | Database utama |
| Laravel Sanctum | 4.x | API Token Authentication |
| Laravel Socialite | 5.x | OAuth Google |
| Carbon | 3.x | Date manipulation |

---

## Fitur

- **Authentication** — Register, Login konvensional, Login via Google OAuth
- **Role Management** — Employee dan Admin dengan hak akses berbeda
- **Pengajuan Cuti** — Submit cuti dengan attachment file
- **Quota Management** — Batas 12 hari cuti per tahun, otomatis terpotong saat approved
- **Approval Workflow** — Status: Pending → Approved / Rejected
- **Overlap Detection** — Mencegah pengajuan cuti bertabrakan
- **Duration Calculation** — Otomatis menghitung hari kerja (exclude weekend)
- **Pagination** — Semua list endpoint menggunakan pagination

---

## Arsitektur Sistem

Proyek ini menggunakan **Clean Architecture** dengan pemisahan tanggung jawab yang jelas antar layer:

```
┌─────────────────────────────────────────┐
│           HTTP Layer                    │
│   Controllers · Middleware · Validators │
├─────────────────────────────────────────┤
│           Service Layer                 │
│   Business Logic · LeaveRequestService  │
├─────────────────────────────────────────┤
│           Data Layer                    │
│   Models · Eloquent ORM · Migrations    │
├─────────────────────────────────────────┤
│           Infrastructure                │
│   PostgreSQL · Storage · Config         │
└─────────────────────────────────────────┘
```

### Penjelasan Layer

**HTTP Layer** — Bertanggung jawab menerima request dari client, melakukan validasi input, dan mengembalikan response JSON. Tidak mengandung logika bisnis apapun.

**Service Layer** — Tempat seluruh business logic berada. `LeaveRequestService` menangani perhitungan durasi hari kerja, pengecekan quota, pembuatan pengajuan, serta proses approve/reject.

**Data Layer** — Model Eloquent yang merepresentasikan tabel database beserta relasi antar model. Semua interaksi database dilakukan di layer ini.

**Infrastructure** — Konfigurasi aplikasi, koneksi database PostgreSQL, dan penyimpanan file attachment.

---

## Alur Sistem

### Alur Autentikasi

```
Client
  │
  ├─── POST /api/auth/login ──────────────► AuthController
  │                                              │
  │                                         Validasi kredensial
  │                                              │
  │◄─── Bearer Token (Sanctum) ──────────── Generate Token
  │
  ├─── GET /api/auth/google/redirect ─────► Redirect ke Google
  │
  └─── GET /auth/google/callback ─────────► Terima data Google
                                                 │
                                            Cek user exist?
                                            ├── Ya  → Login
                                            └── Tidak → Auto Register
```

### Alur Pengajuan Cuti

```
Employee                    API                      Database
   │                         │                          │
   ├── POST /api/leave ──────►│                          │
   │   (form-data)           │── Validasi input ────────┤
   │                         │── Hitung durasi kerja    │
   │                         │── Cek quota tersisa ─────►│
   │                         │── Cek overlap tanggal ───►│
   │                         │── Simpan attachment      │
   │                         │── Insert leave_request ──►│
   │◄── 201 Created ─────────│                          │
   │
   └── GET /api/leave/my ────►│── Query by user_id ─────►│
       (lihat status)        │◄── Paginated results ─────│
   │◄── 200 OK ──────────────│
```

### Alur Approval

```
Admin                       API                      Database
  │                          │                          │
  ├── PATCH /leave/{id}/approve                         │
  │                          │── Cek status pending ───►│
  │                          │── Update status ─────────►│
  │                          │── Increment used_quota ──►│
  │◄── 200 OK ───────────────│                          │
  │                          │                          │
  ├── PATCH /leave/{id}/reject                          │
  │   (+ rejection_note)     │── Cek status pending ───►│
  │                          │── Update status ─────────►│
  │                          │── Simpan catatan reject ─►│
  │◄── 200 OK ───────────────│                          │
```

---

## Instalasi & Setup

### Prasyarat

Pastikan sudah terinstall:
- PHP >= 8.2
- Composer
- PostgreSQL >= 15
- Git

### Langkah Instalasi

**1. Clone repository**
```bash
git clone https://github.com/Riancahyo/leave-management-api.git
cd leave-management-api
```

**2. Install dependencies**
```bash
composer install
```

**3. Copy file environment**
```bash
cp .env.example .env
```

**4. Generate application key**
```bash
php artisan key:generate
```

**5. Buat database PostgreSQL**
```sql
CREATE DATABASE leave_management;
```

**6. Isi konfigurasi `.env`** (lihat bagian [Konfigurasi Environment](#konfigurasi-environment))

**7. Jalankan migration & seeder**
```bash
php artisan migrate
php artisan db:seed
```

**8. Buat storage link untuk file upload**
```bash
php artisan storage:link
```

---

## Konfigurasi Environment

Salin `.env.example` menjadi `.env` dan isi nilai berikut:

```env
APP_NAME="Leave Management API"
APP_ENV=local
APP_KEY=                        # auto-generated saat php artisan key:generate
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database PostgreSQL
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=leave_management
DB_USERNAME=postgres
DB_PASSWORD=your_password       # ganti dengan password PostgreSQL kamu

# Google OAuth
# Dapatkan dari https://console.cloud.google.com
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URL=http://localhost:8000/auth/google/callback

# Storage (untuk file attachment)
FILESYSTEM_DISK=public
```

### Cara mendapatkan Google OAuth Credentials

1. Buka https://console.cloud.google.com
2. Buat project baru
3. Masuk ke **APIs & Services** → **Credentials**
4. Klik **Create Credentials** → **OAuth Client ID**
5. Pilih **Web application**
6. Tambahkan Authorized redirect URI: `http://localhost:8000/auth/google/callback`
7. Copy **Client ID** dan **Client Secret** ke `.env`

---

## ▶Menjalankan Aplikasi

```bash
php artisan serve
```

Aplikasi berjalan di `http://localhost:8000`

### Akun Default (dari Seeder)

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@example.com | password |
| Employee | employee@example.com | password |

---

## Struktur Folder

```
leave-management-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php          # Register, Login, OAuth Google
│   │   │   └── LeaveRequestController.php  # CRUD pengajuan cuti
│   │   └── Middleware/
│   │       └── RoleMiddleware.php          # Guard role employee/admin
│   ├── Models/
│   │   ├── User.php                        # Model user + relasi
│   │   ├── LeaveRequest.php                # Model pengajuan cuti
│   │   └── LeaveQuota.php                  # Model quota cuti
│   └── Services/
│       └── LeaveRequestService.php         # Business logic (quota, durasi, dll)
├── bootstrap/
│   └── app.php                             # Registrasi middleware (Laravel 12)
├── config/
│   ├── auth.php
│   └── services.php                        # Konfigurasi Google OAuth
├── database/
│   ├── migrations/
│   │   ├── xxxx_create_users_table.php
│   │   ├── xxxx_create_leave_quotas_table.php
│   │   └── xxxx_create_leave_requests_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── UserSeeder.php                  # Seed admin & employee default
├── routes/
│   ├── api.php                             # API routes (auth, employee, admin)
│   └── web.php                             # Google OAuth callback route
├── storage/
│   └── app/public/attachments/            # File attachment cuti tersimpan di sini
├── .env.example
└── README.md
```

---

## API Endpoints

Base URL: `http://localhost:8000/api`

### Authentication

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| POST | `/auth/register` | ❌ | Registrasi user baru |
| POST | `/auth/login` | ❌ | Login konvensional |
| POST | `/auth/logout` | ✅ | Logout (hapus token) |
| GET | `/auth/me` | ✅ | Data user yang sedang login |
| GET | `/auth/google/redirect` | ❌ | Redirect ke Google OAuth |
| GET | `/auth/google/callback` | ❌ | Callback dari Google |

### Employee Endpoints

> Memerlukan token + role `employee`

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| POST | `/leave` | Ajukan cuti baru (form-data) |
| GET | `/leave/my` | Lihat semua pengajuan milik sendiri |
| GET | `/leave/my/{id}` | Lihat detail pengajuan milik sendiri |
| GET | `/leave/quota` | Lihat sisa quota cuti tahun ini |

### Admin Endpoints

> Memerlukan token + role `admin`

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| GET | `/leave` | Lihat semua pengajuan (bisa filter status/user) |
| PATCH | `/leave/{id}/approve` | Approve pengajuan cuti |
| PATCH | `/leave/{id}/reject` | Reject pengajuan cuti |
| GET | `/leave/quota` | Lihat quota cuti milik sendiri |

---

## API Documentation

Dokumentasi API tersedia dan dapat diakses langsung di browser, digenerate otomatis menggunakan [Scramble](https://scramble.dedoc.co/).

**Local:** `http://localhost:8000/docs/api`

Fitur dokumentasi:
- Semua endpoint lengkap dengan request & response schema
- Bisa langsung test endpoint via browser (input Bearer Token di field Auth)
- Export ke OpenAPI / JSON format

---

## Video Demo

Demonstrasi penggunaan API secara langsung:

🎥 [Tonton Video Demo](https://www.loom.com/share/446129f47eba4be5adb3197a872f4b84)

Video mencakup:
- Login konvensional & Google OAuth
- Pengajuan cuti dengan upload attachment
- Approval & rejection oleh admin
- Pengecekan quota cuti

---

## Role & Authorization

Sistem memiliki dua role yang dibedakan menggunakan `RoleMiddleware`:

**Employee** dapat:
- Mengajukan permohonan cuti
- Melihat status pengajuan miliknya sendiri
- Melihat sisa quota cuti

**Admin** dapat:
- Melihat seluruh pengajuan cuti semua karyawan
- Approve atau Reject pengajuan
- Filter pengajuan berdasarkan status atau user

---

## Business Logic

### Perhitungan Durasi Cuti

Durasi cuti dihitung dalam **hari kerja** (Senin–Jumat), weekend otomatis di-exclude. Implementasi ada di `LeaveRequestService::calculateDuration()`.

Contoh: Cuti 1 Juni (Senin) sampai 6 Juni (Sabtu) = **5 hari kerja**.

### Aturan Quota

- Setiap karyawan mendapat **12 hari cuti per tahun**
- Quota terpotong otomatis hanya ketika pengajuan **di-approve** oleh admin
- Quota **tidak terpotong** ketika rejected atau masih pending
- Quota baru otomatis dibuat saat register

### Status Workflow

```
[PENDING] ──► [APPROVED]
    │
    └────────► [REJECTED]
```

- Status awal selalu `pending`
- Hanya admin yang bisa mengubah status
- Hanya pengajuan berstatus `pending` yang bisa di-approve/reject

### Validasi Overlap

Sistem mencegah karyawan mengajukan cuti pada tanggal yang sudah ada pengajuan `pending` lain. Jika tanggal bentrok, API akan mengembalikan error `422`.

### File Attachment

- Format yang diterima: `pdf`, `jpg`, `jpeg`, `png`
- Ukuran maksimal: **2MB**
- File disimpan di `storage/app/public/attachments/`
- Dapat diakses via URL: `http://localhost:8000/storage/attachments/namafile`
