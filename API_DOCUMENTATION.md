# Pinjamly — REST API Documentation

> **Application:** Pengembangan Aplikasi Peminjaman Alat
> **Version:** v1
> **Last Updated:** 2026-03-30

---

## Table of Contents

1. [Overview](#1-overview)
2. [Standards](#2-standards)
3. [Authentication](#3-authentication)
4. [User Roles & Access Matrix](#4-user-roles--access-matrix)
5. [Endpoints](#5-endpoints)
   - [Auth](#51-auth)
   - [Users](#52-users)
   - [Kategoris (Categories)](#53-kategoris-categories)
   - [Alats (Equipment)](#54-alats-equipment)
   - [Peminjamans (Loan Requests)](#55-peminjamans-loan-requests)
   - [Pengembalians (Returns)](#56-pengembalians-returns)
   - [Log Aktifitas (Activity Log)](#57-log-aktifitas-activity-log)
   - [Laporan (Reports)](#58-laporan-reports)
6. [Business Rules](#6-business-rules)
7. [Usage Examples](#7-usage-examples)

---

## 1. Overview

**Pinjamly** is a RESTful API for an equipment borrowing management system. It supports three user roles — **Admin**, **Petugas** (Officer), and **Peminjam** (Borrower) — and manages the full lifecycle of equipment loans including approval, return, fine calculation, and activity auditing.

| Property | Value |
|---|---|
| Base URL | `http://localhost:8000/api/v1` |
| Content-Type | `application/json` (use `multipart/form-data` only for photo uploads) |
| Authentication | Bearer Token via Laravel Sanctum |
| Primary Key Type | ULID (26-character string) |

---

## 2. Standards

### Request Format

All requests must include:

```
Accept: application/json
Content-Type: application/json
```

For endpoints that upload a photo (`foto`), use:

```
Content-Type: multipart/form-data
```

### Response Format

All responses return JSON. Successful collection responses are paginated:

```json
{
  "data": [ ...items ],
  "links": {
    "first": "http://localhost:8000/api/v1/alats?page=1",
    "last": "http://localhost:8000/api/v1/alats?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/v1/alats?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "per_page": 15,
    "to": 15,
    "total": 40
  }
}
```

### HTTP Status Codes

| Code | Meaning |
|---|---|
| `200 OK` | Request succeeded |
| `201 Created` | Resource successfully created |
| `400 Bad Request` | Malformed request syntax |
| `401 Unauthorized` | Missing or invalid authentication token |
| `403 Forbidden` | Authenticated but insufficient role permissions |
| `404 Not Found` | Resource does not exist |
| `422 Unprocessable Entity` | Validation failed or business rule violation |
| `500 Internal Server Error` | Unexpected server-side error |

### Validation Error Response (422)

```json
{
  "message": "The nama_alat field is required.",
  "errors": {
    "nama_alat": ["The nama_alat field is required."]
  }
}
```

---

## 3. Authentication

Pinjamly uses **Laravel Sanctum** token-based authentication.

1. Call `POST /api/v1/auth/login` with credentials.
2. Receive an `access_token` in the response.
3. Include the token in all subsequent requests as a `Bearer` token:

```
Authorization: Bearer <access_token>
```

4. Call `POST /api/v1/auth/logout` to revoke the token.

> **Note:** Tokens are single-use per session. Each login issues a new token. Logging out permanently invalidates the current token.

---

## 4. User Roles & Access Matrix

| Feature | Admin | Petugas | Peminjam |
|---|:---:|:---:|:---:|
| Login / Logout | ✅ | ✅ | ✅ |
| View own profile (`/auth/me`) | ✅ | ✅ | ✅ |
| CRUD Users | ✅ | — | — |
| CRUD Kategoris | ✅ | Read | — |
| CRUD Alats | ✅ | Read | Read |
| View all Peminjamans | ✅ | ✅ | Own only |
| Submit Peminjaman | — | — | ✅ |
| Approve / Reject Peminjaman | — | ✅ | — |
| Update / Delete Peminjaman | ✅ | — | — |
| CRUD Pengembalians | ✅ (all) | ✅ (read + create) | — |
| Activity Log | ✅ | — | — |
| Reports (Laporan) | ✅ | ✅ | — |

---

## 5. Endpoints

---

### 5.1 Auth

---

#### `POST /api/v1/auth/login`

Authenticate a user and receive a Bearer token.

**Access:** Public (no token required)

**Request Body**

| Field | Type | Required | Description |
|---|---|---|---|
| `email` | string | ✅ | Registered email address |
| `password` | string | ✅ | Account password |

**Success Response — `200 OK`**

```json
{
  "message": "Login berhasil.",
  "access_token": "1|yDSM4LbyQVMlvalN64YZ5vTKIzjGmYp92FwdgdJFa4ad5420",
  "token_type": "Bearer",
  "user": {
    "id": "01kmzccje1dmdwkpdgcfjs98g7",
    "name": "Administrator",
    "email": "admin@pinjamly.test",
    "role": "admin",
    "created_at": "2026-03-30T05:12:31.000000Z",
    "updated_at": "2026-03-30T05:12:31.000000Z"
  }
}
```

**Error Response — `401 Unauthorized`**

```json
{
  "message": "Email atau password salah."
}
```

---

#### `POST /api/v1/auth/logout`

Revoke the current Bearer token.

**Access:** All authenticated roles

**Request Headers**

```
Authorization: Bearer <token>
```

**Success Response — `200 OK`**

```json
{
  "message": "Logout berhasil."
}
```

**Error Response — `401 Unauthorized`**

```json
{
  "message": "Unauthenticated."
}
```

---

#### `GET /api/v1/auth/me`

Retrieve the currently authenticated user's profile.

**Access:** All authenticated roles

**Success Response — `200 OK`**

```json
{
  "data": {
    "id": "01kmzccje1dmdwkpdgcfjs98g7",
    "name": "Administrator",
    "email": "admin@pinjamly.test",
    "role": "admin",
    "created_at": "2026-03-30T05:12:31.000000Z",
    "updated_at": "2026-03-30T05:12:31.000000Z"
  }
}
```

---

### 5.2 Users

> **Access:** Admin only

---

#### `GET /api/v1/users`

List all users (paginated, 15 per page, newest first).

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `page` | integer | Optional | Page number (default: 1) |

**Success Response — `200 OK`**

```json
{
  "data": [
    {
      "id": "01kmzccje1dmdwkpdgcfjs98g7",
      "name": "Administrator",
      "email": "admin@pinjamly.test",
      "role": "admin",
      "created_at": "2026-03-30T05:12:31.000000Z",
      "updated_at": "2026-03-30T05:12:31.000000Z"
    }
  ],
  "meta": { "current_page": 1, "total": 3, "per_page": 15 }
}
```

---

#### `POST /api/v1/users`

Create a new user account.

**Request Body**

| Field | Type | Required | Validation |
|---|---|---|---|
| `name` | string | ✅ | max:255 |
| `email` | string | ✅ | valid email, unique |
| `password` | string | ✅ | min 8 chars, mixed case + numbers |
| `role` | string | ✅ | `admin`, `petugas`, or `peminjam` |

**Success Response — `201 Created`**

```json
{
  "message": "User berhasil dibuat.",
  "data": {
    "id": "01kmzf77vp77c03jbyh2k2d21t",
    "name": "Test Peminjam Baru",
    "email": "newpeminjam@test.com",
    "role": "peminjam",
    "created_at": "2026-03-30T13:22:00.000000Z",
    "updated_at": "2026-03-30T13:22:00.000000Z"
  }
}
```

**Error Response — `422 Unprocessable Entity`**

```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

---

#### `GET /api/v1/users/{user}`

Retrieve a single user by ID.

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `user` | ULID string | ✅ | User ID |

**Success Response — `200 OK`**

```json
{
  "data": {
    "id": "01kmzccjz7aazygqvkwn4rjt52",
    "name": "Petugas Satu",
    "email": "petugas@pinjamly.test",
    "role": "petugas",
    "created_at": "2026-03-30T05:12:31.000000Z",
    "updated_at": "2026-03-30T05:12:31.000000Z"
  }
}
```

**Error Response — `404 Not Found`**

```json
{
  "message": "No query results for model [App\\Models\\User]."
}
```

---

#### `PUT /PATCH /api/v1/users/{user}`

Update an existing user. All fields are optional (partial update supported).

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `user` | ULID string | ✅ | User ID |

**Request Body** (all optional)

| Field | Type | Validation |
|---|---|---|
| `name` | string | max:255 |
| `email` | string | valid email, unique (excluding self) |
| `password` | string | min 8 chars, mixed case + numbers |
| `role` | string | `admin`, `petugas`, or `peminjam` |

**Success Response — `200 OK`**

```json
{
  "message": "User berhasil diperbarui.",
  "data": {
    "id": "01kmzccjz7aazygqvkwn4rjt52",
    "name": "Petugas Diperbarui",
    "email": "petugas@pinjamly.test",
    "role": "petugas",
    "created_at": "2026-03-30T05:12:31.000000Z",
    "updated_at": "2026-03-30T14:00:00.000000Z"
  }
}
```

---

#### `DELETE /api/v1/users/{user}`

Permanently delete a user.

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `user` | ULID string | ✅ | User ID |

**Success Response — `200 OK`**

```json
{
  "message": "User berhasil dihapus."
}
```

---

### 5.3 Kategoris (Categories)

---

#### `GET /api/v1/kategoris`

List all categories with equipment count (paginated).

**Access:** Admin, Petugas

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `page` | integer | Optional | Page number (default: 1) |

**Success Response — `200 OK`**

```json
{
  "data": [
    {
      "id": "01kmzccke5n46vccvqzw3e652q",
      "nama_kategori": "Elektronik",
      "deskripsi": "Peralatan elektronik dan gadget",
      "alats_count": 3,
      "created_at": "2026-03-30T05:12:31.000000Z",
      "updated_at": "2026-03-30T05:12:31.000000Z"
    }
  ],
  "meta": { "current_page": 1, "total": 5, "per_page": 15 }
}
```

---

#### `POST /api/v1/kategoris`

Create a new equipment category.

**Access:** Admin only

**Request Body**

| Field | Type | Required | Validation |
|---|---|---|---|
| `nama_kategori` | string | ✅ | max:255 |
| `deskripsi` | string | Optional | nullable |

**Success Response — `201 Created`**

```json
{
  "message": "Kategori berhasil dibuat.",
  "data": {
    "id": "01kmzf3srm3zgwrrbwa68h4gk1",
    "nama_kategori": "Fotografi",
    "deskripsi": "Peralatan kamera dan fotografi",
    "alats_count": 0,
    "created_at": "2026-03-30T13:10:00.000000Z",
    "updated_at": "2026-03-30T13:10:00.000000Z"
  }
}
```

---

#### `GET /api/v1/kategoris/{kategori}`

Retrieve a single category by ID.

**Access:** Admin, Petugas

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `kategori` | ULID string | ✅ | Kategori ID |

**Success Response — `200 OK`**

```json
{
  "data": {
    "id": "01kmzccke5n46vccvqzw3e652q",
    "nama_kategori": "Elektronik",
    "deskripsi": "Peralatan elektronik dan gadget",
    "alats_count": 3,
    "created_at": "2026-03-30T05:12:31.000000Z",
    "updated_at": "2026-03-30T05:12:31.000000Z"
  }
}
```

---

#### `PUT|PATCH /api/v1/kategoris/{kategori}`

Update a category.

**Access:** Admin only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `kategori` | ULID string | ✅ | Kategori ID |

**Request Body** (all optional)

| Field | Type | Validation |
|---|---|---|
| `nama_kategori` | string | max:255 |
| `deskripsi` | string | nullable |

**Success Response — `200 OK`**

```json
{
  "message": "Kategori berhasil diperbarui.",
  "data": {
    "id": "01kmzf3srm3zgwrrbwa68h4gk1",
    "nama_kategori": "Fotografi & Video",
    "deskripsi": "Peralatan kamera, video, dan fotografi",
    "alats_count": 0,
    "created_at": "2026-03-30T13:10:00.000000Z",
    "updated_at": "2026-03-30T14:05:00.000000Z"
  }
}
```

---

#### `DELETE /api/v1/kategoris/{kategori}`

Delete a category. Fails if the category still has equipment assigned to it.

**Access:** Admin only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `kategori` | ULID string | ✅ | Kategori ID |

**Success Response — `200 OK`**

```json
{
  "message": "Kategori berhasil dihapus."
}
```

**Error Response — `422 Unprocessable Entity`** (has equipment)

```json
{
  "message": "Kategori tidak dapat dihapus karena masih memiliki alat."
}
```

---

### 5.4 Alats (Equipment)

---

#### `GET /api/v1/alats`

List all equipment with nested category info (paginated).

**Access:** Admin, Petugas, Peminjam

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `kategori_id` | ULID string | Optional | Filter by category ID |
| `kondisi` | string | Optional | Filter by condition: `baik`, `rusak`, `maintenance` |
| `tersedia` | any | Optional | If present, returns only available equipment (`stok_tersedia > 0` and `kondisi = baik`) |
| `page` | integer | Optional | Page number |

**Success Response — `200 OK`**

```json
{
  "data": [
    {
      "id": "01kmzf46nrztb7nsey3vegkf78",
      "nama_alat": "Tripod Kamera",
      "deskripsi": "Tripod aluminium profesional",
      "stok": 5,
      "stok_tersedia": 5,
      "kondisi": "baik",
      "foto": null,
      "tersedia": true,
      "kategori": {
        "id": "01kmzccke5n46vccvqzw3e652q",
        "nama_kategori": "Elektronik",
        "deskripsi": "Peralatan elektronik dan gadget",
        "created_at": "2026-03-30T05:12:31.000000Z",
        "updated_at": "2026-03-30T05:12:31.000000Z"
      },
      "created_at": "2026-03-30T13:11:00.000000Z",
      "updated_at": "2026-03-30T13:11:00.000000Z"
    }
  ],
  "meta": { "current_page": 1, "total": 8, "per_page": 15 }
}
```

---

#### `POST /api/v1/alats`

Create new equipment. Use `multipart/form-data` if uploading a photo.

**Access:** Admin only

**Request Body**

| Field | Type | Required | Validation |
|---|---|---|---|
| `kategori_id` | ULID string | ✅ | Must exist in `kategoris` |
| `nama_alat` | string | ✅ | max:255 |
| `deskripsi` | string | Optional | nullable |
| `stok` | integer | ✅ | min:1. Sets `stok_tersedia` automatically |
| `kondisi` | string | ✅ | `baik`, `rusak`, or `maintenance` |
| `foto` | file (image) | Optional | JPEG/PNG/etc., max 2 MB |

**Success Response — `201 Created`**

```json
{
  "message": "Alat berhasil dibuat.",
  "data": {
    "id": "01kmzf46nrztb7nsey3vegkf78",
    "nama_alat": "Tripod Kamera",
    "deskripsi": "Tripod aluminium profesional",
    "stok": 5,
    "stok_tersedia": 5,
    "kondisi": "baik",
    "foto": null,
    "tersedia": true,
    "kategori": { "id": "...", "nama_kategori": "Elektronik" },
    "created_at": "2026-03-30T13:11:00.000000Z",
    "updated_at": "2026-03-30T13:11:00.000000Z"
  }
}
```

---

#### `GET /api/v1/alats/{alat}`

Retrieve a single equipment item by ID.

**Access:** Admin, Petugas, Peminjam

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `alat` | ULID string | ✅ | Alat ID |

**Success Response — `200 OK`**

```json
{
  "data": {
    "id": "01kmzf46nrztb7nsey3vegkf78",
    "nama_alat": "Tripod Kamera",
    "stok": 5,
    "stok_tersedia": 4,
    "kondisi": "baik",
    "tersedia": true,
    "kategori": { "id": "...", "nama_kategori": "Elektronik" }
  }
}
```

---

#### `PUT|PATCH /api/v1/alats/{alat}`

Update equipment details.

**Access:** Admin only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `alat` | ULID string | ✅ | Alat ID |

**Request Body** (all optional)

| Field | Type | Validation |
|---|---|---|
| `kategori_id` | ULID string | Must exist in `kategoris` |
| `nama_alat` | string | max:255 |
| `deskripsi` | string | nullable |
| `stok` | integer | min:1 |
| `kondisi` | string | `baik`, `rusak`, or `maintenance` |
| `foto` | file (image) | max 2 MB |

**Success Response — `200 OK`**

```json
{
  "message": "Alat berhasil diperbarui.",
  "data": { "...updated alat object..." }
}
```

---

#### `DELETE /api/v1/alats/{alat}`

Delete an equipment item. Fails if there are active loans.

**Access:** Admin only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `alat` | ULID string | ✅ | Alat ID |

**Success Response — `200 OK`**

```json
{
  "message": "Alat berhasil dihapus."
}
```

**Error Response — `422 Unprocessable Entity`** (has active loans)

```json
{
  "message": "Alat tidak dapat dihapus karena sedang dalam proses peminjaman."
}
```

---

### 5.5 Peminjamans (Loan Requests)

---

#### `GET /api/v1/peminjamans`

List loan requests.

**Access:**
- **Admin / Petugas:** All loan records
- **Peminjam:** Only their own loan records

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `status` | string | Optional | Filter: `menunggu`, `disetujui`, `ditolak`, `dipinjam`, `dikembalikan` |
| `page` | integer | Optional | Page number |

**Success Response — `200 OK`**

```json
{
  "data": [
    {
      "id": "01kmzf4fvhzfjm6h7vbpj0p145",
      "kode_peminjaman": "PJM-20260330-XYZW",
      "jumlah": 1,
      "tanggal_pinjam": "2026-03-30",
      "tanggal_kembali_rencana": "2026-04-05",
      "tanggal_kembali_aktual": null,
      "status": "menunggu",
      "tujuan": "Untuk dokumentasi kegiatan sekolah",
      "catatan_petugas": null,
      "peminjam": { "id": "...", "name": "Peminjam Satu", "role": "peminjam" },
      "petugas": null,
      "alat": { "id": "...", "nama_alat": "Tripod Kamera", "stok_tersedia": 5 }
    }
  ],
  "meta": { "current_page": 1, "total": 1, "per_page": 15 }
}
```

---

#### `POST /api/v1/peminjamans`

Submit a new loan request.

**Access:** Peminjam only

**Request Body**

| Field | Type | Required | Validation |
|---|---|---|---|
| `alat_id` | ULID string | ✅ | Must exist in `alats` |
| `jumlah` | integer | ✅ | min:1, must not exceed `stok_tersedia` |
| `tanggal_pinjam` | date | ✅ | `YYYY-MM-DD`, must be today or future |
| `tanggal_kembali_rencana` | date | ✅ | `YYYY-MM-DD`, must be after `tanggal_pinjam` |
| `tujuan` | string | ✅ | max:500 |

**Success Response — `201 Created`**

```json
{
  "message": "Pengajuan peminjaman berhasil.",
  "data": {
    "id": "01kmzf4fvhzfjm6h7vbpj0p145",
    "kode_peminjaman": "PJM-20260330-XYZW",
    "jumlah": 1,
    "tanggal_pinjam": "2026-03-30",
    "tanggal_kembali_rencana": "2026-04-05",
    "tanggal_kembali_aktual": null,
    "status": "menunggu",
    "tujuan": "Untuk dokumentasi kegiatan sekolah",
    "catatan_petugas": null,
    "peminjam": { "id": "...", "name": "Peminjam Satu" },
    "alat": { "id": "...", "nama_alat": "Tripod Kamera" }
  }
}
```

**Error Responses**

`422` — Equipment not available:
```json
{ "message": "Alat tidak tersedia untuk dipinjam." }
```

`422` — Insufficient stock:
```json
{ "message": "Stok tersedia hanya 2 unit." }
```

---

#### `GET /api/v1/peminjamans/{peminjaman}`

Retrieve a single loan record.

**Access:**
- **Admin / Petugas:** Any record
- **Peminjam:** Only their own record (returns `403` for others)

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `peminjaman` | ULID string | ✅ | Peminjaman ID |

**Success Response — `200 OK`**

```json
{
  "data": {
    "id": "01kmzf4fvhzfjm6h7vbpj0p145",
    "kode_peminjaman": "PJM-20260330-XYZW",
    "status": "dipinjam",
    "peminjam": { "id": "...", "name": "Peminjam Satu" },
    "petugas": { "id": "...", "name": "Petugas Satu" },
    "alat": { "id": "...", "nama_alat": "Tripod Kamera" },
    "pengembalian": null
  }
}
```

---

#### `PUT|PATCH /api/v1/peminjamans/{peminjaman}`

Update a loan record directly.

**Access:** Admin only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `peminjaman` | ULID string | ✅ | Peminjaman ID |

**Request Body** (all optional)

| Field | Type | Validation |
|---|---|---|
| `alat_id` | ULID string | Must exist |
| `jumlah` | integer | min:1 |
| `tanggal_pinjam` | date | YYYY-MM-DD |
| `tanggal_kembali_rencana` | date | After `tanggal_pinjam` |
| `tujuan` | string | max:500 |
| `catatan_petugas` | string | nullable, max:500 |
| `status` | string | One of the valid status values |

**Success Response — `200 OK`**

```json
{
  "message": "Peminjaman berhasil diperbarui.",
  "data": { "...updated peminjaman object..." }
}
```

---

#### `DELETE /api/v1/peminjamans/{peminjaman}`

Permanently delete a loan record.

**Access:** Admin only

**Success Response — `200 OK`**

```json
{
  "message": "Peminjaman berhasil dihapus."
}
```

---

#### `PATCH /api/v1/peminjamans/{peminjaman}/approve`

Approve a pending loan request. Sets status to `dipinjam` and decrements `stok_tersedia`.

**Access:** Petugas only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `peminjaman` | ULID string | ✅ | Peminjaman ID with status `menunggu` |

**Request Body** (all optional)

| Field | Type | Description |
|---|---|---|
| `catatan_petugas` | string | Officer notes (max:500) |

**Success Response — `200 OK`**

```json
{
  "message": "Peminjaman berhasil disetujui.",
  "data": {
    "id": "01kmzf4fvhzfjm6h7vbpj0p145",
    "kode_peminjaman": "PJM-20260330-XYZW",
    "status": "dipinjam",
    "catatan_petugas": "Disetujui, silakan ambil alat di gudang",
    "petugas": { "id": "...", "name": "Petugas Satu" },
    "alat": { "id": "...", "nama_alat": "Tripod Kamera", "stok_tersedia": 4 }
  }
}
```

**Error Response — `422`** (not in `menunggu` status)

```json
{
  "message": "Hanya peminjaman dengan status menunggu yang dapat disetujui."
}
```

---

#### `PATCH /api/v1/peminjamans/{peminjaman}/reject`

Reject a pending loan request. Sets status to `ditolak`.

**Access:** Petugas only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `peminjaman` | ULID string | ✅ | Peminjaman ID with status `menunggu` |

**Request Body** (all optional)

| Field | Type | Description |
|---|---|---|
| `catatan_petugas` | string | Reason for rejection (max:500) |

**Success Response — `200 OK`**

```json
{
  "message": "Peminjaman berhasil ditolak.",
  "data": {
    "id": "01kmzf4fvhzfjm6h7vbpj0p145",
    "status": "ditolak",
    "catatan_petugas": "Stok alat sementara dalam perbaikan."
  }
}
```

**Error Response — `422`** (not in `menunggu` status)

```json
{
  "message": "Hanya peminjaman dengan status menunggu yang dapat ditolak."
}
```

---

### 5.6 Pengembalians (Returns)

---

#### `GET /api/v1/pengembalians`

List all return records (paginated).

**Access:** Admin, Petugas

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `page` | integer | Optional | Page number (default: 1) |

**Success Response — `200 OK`**

```json
{
  "data": [
    {
      "id": "01kmzf5pnrztb7nsey3vegkf01",
      "tanggal_kembali": "2026-04-04",
      "kondisi_alat": "baik",
      "denda": "0.00",
      "keterangan": "Dikembalikan tepat waktu",
      "peminjaman": {
        "id": "01kmzf4fvhzfjm6h7vbpj0p145",
        "kode_peminjaman": "PJM-20260330-XYZW",
        "status": "dikembalikan",
        "peminjam": { "name": "Peminjam Satu" },
        "alat": { "nama_alat": "Tripod Kamera" }
      },
      "petugas": { "name": "Petugas Satu" }
    }
  ],
  "meta": { "current_page": 1, "total": 2, "per_page": 15 }
}
```

---

#### `POST /api/v1/pengembalians`

Process the return of a borrowed item. Automatically calculates fine (`denda`) based on late days, updates loan status to `dikembalikan`, and restores `stok_tersedia`.

**Access:** Petugas only

**Request Body**

| Field | Type | Required | Validation |
|---|---|---|---|
| `peminjaman_id` | ULID string | ✅ | Must exist, must be in `dipinjam` status, no prior return |
| `tanggal_kembali` | date | ✅ | `YYYY-MM-DD` |
| `kondisi_alat` | string | ✅ | `baik` or `rusak` |
| `keterangan` | string | Optional | nullable, max:500 |

> **Fine Calculation:** `denda = max(0, days_overdue) × Rp 5.000`
> Example: returned 3 days late → `denda = 3 × 5000 = Rp 15.000`

**Success Response — `201 Created`**

```json
{
  "message": "Pengembalian berhasil diproses.",
  "data": {
    "id": "01kmzf8ynrztb7nsey3vegkf99",
    "tanggal_kembali": "2026-04-03",
    "kondisi_alat": "baik",
    "denda": "15000.00",
    "keterangan": "Terlambat 3 hari",
    "peminjaman": {
      "kode_peminjaman": "PJM-20260330-ABCD",
      "status": "dikembalikan",
      "tanggal_kembali_rencana": "2026-03-31",
      "tanggal_kembali_aktual": "2026-04-03"
    },
    "petugas": { "name": "Petugas Satu" }
  }
}
```

**Error Responses**

`422` — Loan not in `dipinjam` status:
```json
{ "message": "Peminjaman belum berstatus dipinjam." }
```

`422` — Return record already exists:
```json
{ "message": "Pengembalian untuk peminjaman ini sudah ada." }
```

---

#### `GET /api/v1/pengembalians/{pengembalian}`

Retrieve a single return record.

**Access:** Admin, Petugas

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `pengembalian` | ULID string | ✅ | Pengembalian ID |

**Success Response — `200 OK`**

```json
{
  "data": { "...pengembalian object with nested peminjaman and petugas..." }
}
```

---

#### `PUT|PATCH /api/v1/pengembalians/{pengembalian}`

Update a return record (only `kondisi_alat` and `keterangan` are editable).

**Access:** Admin only

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `pengembalian` | ULID string | ✅ | Pengembalian ID |

**Request Body** (all optional)

| Field | Type | Validation |
|---|---|---|
| `kondisi_alat` | string | `baik` or `rusak` |
| `keterangan` | string | nullable, max:500 |

**Success Response — `200 OK`**

```json
{
  "message": "Pengembalian berhasil diperbarui.",
  "data": { "...updated pengembalian object..." }
}
```

---

#### `DELETE /api/v1/pengembalians/{pengembalian}`

Delete a return record.

**Access:** Admin only

**Success Response — `200 OK`**

```json
{
  "message": "Pengembalian berhasil dihapus."
}
```

---

### 5.7 Log Aktifitas (Activity Log)

> **Access:** Admin only. Read-only. All user actions are automatically logged by the system.

---

#### `GET /api/v1/log-aktifitas`

List activity logs (paginated, 20 per page, newest first).

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `user_id` | ULID string | Optional | Filter by user ID |
| `aksi` | string | Optional | Filter by action keyword (partial match). E.g.: `login`, `create_alat`, `approve_peminjaman` |
| `page` | integer | Optional | Page number |

**Tracked Actions**

| `aksi` value | Trigger |
|---|---|
| `login` | User logs in |
| `logout` | User logs out |
| `create_user` | Admin creates a user |
| `update_user` | Admin updates a user |
| `delete_user` | Admin deletes a user |
| `create_kategori` | Admin creates a category |
| `update_kategori` | Admin updates a category |
| `delete_kategori` | Admin deletes a category |
| `create_alat` | Admin creates equipment |
| `update_alat` | Admin updates equipment |
| `delete_alat` | Admin deletes equipment |
| `create_peminjaman` | Peminjam submits a loan |
| `update_peminjaman` | Admin updates a loan |
| `delete_peminjaman` | Admin deletes a loan |
| `approve_peminjaman` | Petugas approves a loan |
| `reject_peminjaman` | Petugas rejects a loan |
| `create_pengembalian` | Petugas processes a return |
| `update_pengembalian` | Admin updates a return |
| `delete_pengembalian` | Admin deletes a return |

**Success Response — `200 OK`**

```json
{
  "data": [
    {
      "id": "01kmzf4aabcdefghijklmnopqr",
      "aksi": "approve_peminjaman",
      "model_type": "App\\Models\\Peminjaman",
      "model_id": "01kmzf4fvhzfjm6h7vbpj0p145",
      "deskripsi": "Peminjaman PJM-20260330-XYZW disetujui",
      "ip_address": "127.0.0.1",
      "user": { "id": "...", "name": "Petugas Satu", "role": "petugas" },
      "created_at": "2026-03-30T13:15:00.000000Z"
    }
  ],
  "meta": { "current_page": 1, "total": 22, "per_page": 20 }
}
```

---

#### `GET /api/v1/log-aktifitas/{logAktifitas}`

Retrieve a single activity log entry.

**Path Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `logAktifitas` | ULID string | ✅ | Log ID |

**Success Response — `200 OK`**

```json
{
  "data": {
    "id": "01kmzf4aabcdefghijklmnopqr",
    "aksi": "login",
    "model_type": null,
    "model_id": null,
    "deskripsi": "User login berhasil",
    "ip_address": "127.0.0.1",
    "user": { "id": "...", "name": "Administrator", "role": "admin" },
    "created_at": "2026-03-30T13:00:00.000000Z"
  }
}
```

---

### 5.8 Laporan (Reports)

> **Access:** Admin, Petugas

---

#### `GET /api/v1/laporan/peminjaman`

Generate a loan report with optional date range and status filters.

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `dari` | date | Optional | Start date (`YYYY-MM-DD`), filters on `tanggal_pinjam` |
| `sampai` | date | Optional | End date (`YYYY-MM-DD`), must be ≥ `dari` |
| `status` | string | Optional | Filter by status: `menunggu`, `disetujui`, `ditolak`, `dipinjam`, `dikembalikan` |
| `page` | integer | Optional | Page number |

**Success Response — `200 OK`**

```json
{
  "data": [ "...paginated peminjaman objects..." ],
  "summary": {
    "total": 12
  }
}
```

---

#### `GET /api/v1/laporan/pengembalian`

Generate a return report with optional date range filter.

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `dari` | date | Optional | Start date, filters on `tanggal_kembali` |
| `sampai` | date | Optional | End date |
| `page` | integer | Optional | Page number |

**Success Response — `200 OK`**

```json
{
  "data": [ "...paginated pengembalian objects..." ],
  "summary": {
    "total": 8,
    "total_denda": 15000
  }
}
```

---

#### `GET /api/v1/laporan/denda`

Generate a fine (denda) report — returns only returns where `denda > 0`.

**Query Parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `dari` | date | Optional | Start date, filters on `tanggal_kembali` |
| `sampai` | date | Optional | End date |
| `page` | integer | Optional | Page number |

**Success Response — `200 OK`**

```json
{
  "data": [
    {
      "id": "01kmzf8ynrztb7nsey3vegkf99",
      "tanggal_kembali": "2026-04-03",
      "kondisi_alat": "baik",
      "denda": "15000.00",
      "keterangan": "Terlambat 3 hari",
      "peminjaman": {
        "kode_peminjaman": "PJM-20260330-ABCD",
        "peminjam": { "name": "Peminjam Satu" },
        "alat": { "nama_alat": "Tripod Kamera" }
      },
      "petugas": { "name": "Petugas Satu" }
    }
  ],
  "summary": {
    "total_transaksi_denda": 1,
    "total_denda": 15000
  }
}
```

---

## 6. Business Rules

| Rule | Detail |
|---|---|
| **Peminjaman status flow** | `menunggu` → `dipinjam` (approved) or `ditolak` (rejected) → `dikembalikan` (returned) |
| **Stock tracking** | `stok_tersedia` decrements when a loan is approved; increments when the equipment is returned |
| **Fine calculation** | `denda = max(0, overdue_days) × Rp 5.000/day`. No fine if returned on time or early |
| **Kategori deletion guard** | A category cannot be deleted if it still has equipment records assigned |
| **Alat deletion guard** | Equipment cannot be deleted if there are loans with status `menunggu`, `disetujui`, or `dipinjam` |
| **Pengembalian uniqueness** | Only one return record is allowed per loan |
| **Peminjam loan visibility** | A Peminjam can only view and access their own loan records |
| **Loan code format** | Auto-generated: `PJM-YYYYMMDD-XXXX` (e.g. `PJM-20260330-XYZW`) |
| **Photo storage** | Uploaded photos are stored in `storage/app/public/alats/` and served via `/storage/alats/filename` |
| **Pagination defaults** | 15 items/page for most endpoints; 20 items/page for logs and reports |

---

## 7. Usage Examples

### Full Loan Workflow via cURL

**Step 1 — Login as Peminjam**

```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"peminjam@pinjamly.test","password":"Password123"}'
```

**Step 2 — Browse available equipment**

```bash
curl -X GET "http://localhost:8000/api/v1/alats?tersedia=1" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <PEMINJAM_TOKEN>"
```

**Step 3 — Submit a loan request**

```bash
curl -X POST http://localhost:8000/api/v1/peminjamans \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <PEMINJAM_TOKEN>" \
  -d '{
    "alat_id": "01kmzf46nrztb7nsey3vegkf78",
    "jumlah": 1,
    "tanggal_pinjam": "2026-04-01",
    "tanggal_kembali_rencana": "2026-04-07",
    "tujuan": "Untuk dokumentasi kegiatan sekolah"
  }'
```

**Step 4 — Login as Petugas and approve the loan**

```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"petugas@pinjamly.test","password":"Password123"}'

curl -X PATCH http://localhost:8000/api/v1/peminjamans/<PEMINJAMAN_ID>/approve \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <PETUGAS_TOKEN>" \
  -d '{"catatan_petugas":"Silakan ambil alat di gudang lantai 1"}'
```

**Step 5 — Process return**

```bash
curl -X POST http://localhost:8000/api/v1/pengembalians \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <PETUGAS_TOKEN>" \
  -d '{
    "peminjaman_id": "<PEMINJAMAN_ID>",
    "tanggal_kembali": "2026-04-07",
    "kondisi_alat": "baik",
    "keterangan": "Dikembalikan tepat waktu dan dalam kondisi baik"
  }'
```

**Step 6 — View denda report (Admin)**

```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"admin@pinjamly.test","password":"Password123"}'

curl -X GET "http://localhost:8000/api/v1/laporan/denda?dari=2026-04-01&sampai=2026-04-30" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ADMIN_TOKEN>"
```

---

### Default Seeded Credentials

| Role | Email | Password |
|---|---|---|
| Admin | `admin@pinjamly.test` | `Password123` |
| Petugas | `petugas@pinjamly.test` | `Password123` |
| Peminjam | `peminjam@pinjamly.test` | `Password123` |

---

*Documentation generated for Pinjamly API v1 — 2026-03-30*
