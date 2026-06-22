# API Test — Laravel 13 + Sanctum

REST API sederhana untuk manajemen task dengan autentikasi token menggunakan **Laravel Sanctum**. Project ini menggunakan Laravel 13, PHP 8.3+, dan SQLite sebagai default database.

---

## Daftar Isi

- [Prasyarat](#prasyarat)
- [Setup dari Clone sampai Jalan](#setup-dari-clone-sampai-jalan)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Migrasi Database](#migrasi-database)
- [Menjalankan Server](#menjalankan-server)
- [Setup Laravel Sanctum (Middleware)](#setup-laravel-sanctum-middleware)
- [Daftar Endpoint](#daftar-endpoint)
- [Contoh Penggunaan API](#contoh-penggunaan-api)
- [Troubleshooting](#troubleshooting)

---

## Prasyarat

Pastikan环境 (environment) lokal kamu sudah terinstall:

| Tool         | Versi Minimum | Cek Versi         |
| ------------ | ------------- | ----------------- |
| PHP          | 8.3           | `php -v`          |
| Composer     | 2.x           | `composer -V`     |
| Node.js      | 20.x          | `node -v`         |
| npm          | 10.x          | `npm -v`          |
| SQLite       | 3.x           | `sqlite3 --version` |
| Git          | latest        | `git --version`   |

### Ekstensi PHP yang dibutuhkan

```
php-sqlite3, php-mbstring, php-xml, php-curl, php-zip, php-bcmath
```

Cek dengan:

```bash
php -m | grep -iE 'sqlite|mbstring|xml|curl|zip|bcmath'
```

---

## Setup dari Clone sampai Jalan

### 1. Clone Repository

```bash
git clone <URL_REPOSITORY_KAMU> api-test
cd api-test
```

### 2. Install Dependency PHP

```bash
composer install
```

### 3. Install Dependency Node (opsional, untuk Vite/asset build)

```bash
npm install
npm run build
```

> **Catatan:** Project ini adalah **pure API** (tidak butuh frontend). Step `npm` boleh dilewati kalau tidak ada perubahan asset.

### 4. Copy File Environment

```bash
cp .env.example .env
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Buat File Database SQLite

Karena default `DB_CONNECTION=sqlite`, file database harus dibuat manual:

```bash
touch database/database.sqlite
```

### 7. Jalankan Migrasi

```bash
php artisan migrate
```

Perintah ini akan membuat tabel:

- `users`
- `password_reset_tokens`
- `sessions`
- `cache`, `cache_locks`
- `jobs`, `job_batches`, `failed_jobs`
- `tasks`
- `personal_access_tokens` ← **wajib untuk Sanctum**

### 8. Jalankan Server

```bash
php artisan serve
```

Server jalan di: **http://localhost:8000**

Cek health check endpoint:

```bash
curl http://localhost:8000/up
```

Kalau dapat response HTTP/1.1 200 OK, server sudah jalan. 🎉

---

## Konfigurasi Environment

File `.env` yang penting untuk Sanctum API:

```env
APP_NAME=API-Test
APP_ENV=local
APP_KEY=base64:xxxxx...   # di-generate otomatis oleh key:generate
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=sqlite
# DB_DATABASE sudah otomatis absolute_path dari database/database.sqlite

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Sanctum — biarkan default untuk API murni
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,127.0.0.1,127.0.0.1:8000
```

---

## Setup Laravel Sanctum (Middleware)

Sanctum di project ini sudah terinstall dan dikonfigurasi. Berikut penjelasan step-by-step apa saja yang sudah/harus dilakukan.

### ✅ Yang Sudah Dilakukan di Project Ini

#### a. Install Package via Composer

Package `laravel/sanctum` sudah ada di `composer.json`:

```json
"require": {
    "php": "^8.3",
    "laravel/framework": "^13.8",
    "laravel/sanctum": "^4.3"
}
```

Kalau install manual di project baru:

```bash
composer require laravel/sanctum
php artisan install:api
```

> `install:api` akan otomatis publish config Sanctum, menjalankan migration `personal_access_tokens`, dan mendaftarkan middleware.

#### b. User Model sudah pakai Trait `HasApiTokens`

File `app/Models/User.php`:

```php
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;
    // ...
}
```

Trait ini ngasih method `createToken()`, `tokens()`, dll.

#### c. Tabel `personal_access_tokens` sudah ada

Dibuat via migration `2026_06_22_145321_create_personal_access_tokens_table.php`. Cek:

```bash
sqlite3 database/database.sqlite ".tables"
```

Harus ada `personal_access_tokens` di daftar.

#### d. Route API sudah diproteksi `auth:sanctum`

Lihat `routes/api.php`:

```php
Route::group(['prefix' => 'tasks'], function () {
    Route::post('/',    [TaskController::class, 'createTask'])->middleware('auth:sanctum');
    Route::get('/',     [TaskController::class, 'getTasks'])->middleware('auth:sanctum');
    Route::put('/{id}', [TaskController::class, 'updateTask'])->middleware('auth:sanctum');
    Route::delete('/{id}', [TaskController::class, 'deleteTask'])->middleware('auth:sanctum');
});
```

#### e. Exception untuk API selalu render JSON

Di `bootstrap/app.php`:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) => $request->is('api/*'),
    );
})
```

Jadi kalau token invalid, response-nya JSON, bukan HTML 401 page.

---

### 🔐 Alur Autentikasi Sanctum

#### 1️⃣ Register user baru

```http
POST /api/register
Content-Type: application/json

{
  "name": "Budi",
  "email": "budi@mail.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

Response:

```json
{
  "message": "Berhasil membuat akun",
  "user": { "id": 1, "name": "Budi", "email": "budi@mail.com", "role": "user" }
}
```

#### 2️⃣ Login untuk dapat token

```http
POST /api/login
Content-Type: application/json

{
  "email": "budi@mail.com",
  "password": "password123"
}
```

Response:

```json
{
  "message": "Login berhasil",
  "access_token": "1|abcdefghijklmnop...",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "Budi", "email": "budi@mail.com", "role": "user" }
}
```

Simpan `access_token` — ini yang dipakai untuk request berikutnya.

#### 3️⃣ Kirim token via header `Authorization`

Setiap request ke endpoint yang diproteksi `auth:sanctum`, kirim header:

```
Authorization: Bearer <access_token>
Accept: application/json
```

> **Penting:** tambahkan `Accept: application/json` agar Laravel return JSON 401 (bukan redirect ke halaman login) kalau token invalid.

---

### 🛡️ Cara Pakai Middleware `auth:sanctum`

#### Opsi A — Protek Per-Route (yang dipakai project ini)

```php
Route::get('/profile', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
```

#### Opsi B — Protek Group Route

```php
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/tasks', [TaskController::class, 'createTask']);
    Route::get('/tasks',  [TaskController::class, 'getTasks']);
});
```

#### Opsi C — Custom Middleware dengan Alias (sudah dipakai)

Project ini punya `App\Http\Middleware\AuthMiddleware` (alias `role`) yang cek role user:

```php
// app/Http/Middleware/AuthMiddleware.php
public function handle(Request $request, Closure $next, $role): Response
{
    $user = $request->user();
    if (!$user || $user->role !== $role) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }
    return $next($request);
}
```

Didaftarkan di `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => AuthMiddleware::class,
    ]);
})
```

Pemakaian di route:

```php
Route::delete('/tasks/{id}', [TaskController::class, 'deleteTask'])
    ->middleware(['auth:sanctum', 'role:admin']);
```

---

### 🧹 Cara Pakai di Controller

Ambil user yang sedang login dari request:

```php
public function getTasks(Request $request)
{
    $user = $request->user();   // ← null kalau tidak terautentikasi
    return response()->json(['tasks' => $user->tasks]);
}
```

Buat token baru (misal di endpoint login):

```php
$token = $user->createToken('nama-device')->plainTextToken;
```

Hapus token saat logout:

```php
$request->user()->currentAccessToken()->delete();
```

---

## Daftar Endpoint

Base URL: `http://localhost:8000/api`

| Method | Endpoint        | Auth           | Deskripsi                       |
| ------ | --------------- | -------------- | ------------------------------- |
| POST   | `/register`     | -              | Register user baru              |
| POST   | `/login`        | -              | Login & dapatkan token          |
| POST   | `/tasks`        | `auth:sanctum` | Buat task baru                  |
| GET    | `/tasks`        | `auth:sanctum` | Ambil semua task user           |
| PUT    | `/tasks/{id}`   | `auth:sanctum` | Update task berdasarkan id      |
| DELETE | `/tasks/{id}`   | `auth:sanctum` | Hapus task berdasarkan id       |
| GET    | `/up`           | -              | Health check                    |

---

## Contoh Penggunaan API

### Pakai cURL

```bash
# 1. Register
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Budi","email":"budi@mail.com","password":"password123","password_confirmation":"password123"}'

# 2. Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"budi@mail.com","password":"password123"}'

# Simpan token ke variable
TOKEN="1|abcdefghijklmnop..."

# 3. Get Tasks
curl -X GET http://localhost:8000/api/tasks \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# 4. Create Task
curl -X POST http://localhost:8000/api/tasks \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"title":"Belajar Sanctum","description":"Setup middleware"}'
```

### Pakai HTTPie (alternatif)

```bash
http POST localhost:8000/api/login email=budi@mail.com password=password123
http localhost:8000/api/tasks Authorization:"Bearer $TOKEN"
```

---

## Troubleshooting

### ❌ `SQLSTATE[HY000] [14] unable to open database file`

Database SQLite belum dibuat:

```bash
touch database/database.sqlite
php artisan migrate
```

### ❌ `Route [login] not defined` saat hit endpoint tanpa token

Tambahkan header `Accept: application/json` di setiap request, atau pastikan `bootstrap/app.php` sudah punya:

```php
$exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));
```

### ❌ Token invalid / `Unauthenticated`

- Pastikan header-nya: `Authorization: Bearer <token>` (huruf B besar, ada spasi)
- Pastikan token masih ada di tabel `personal_access_tokens`
- Cek masa berlaku token di `config/sanctum.php` → `'expiration'`

### ❌ `Class "Laravel\Sanctum\HasApiTokens" not found`

```bash
composer require laravel/sanctum
php artisan install:api
```

### ❌ Port 8000 sudah dipakai

```bash
php artisan serve --port=8080
```

---

## License

Project ini untuk pembelajaran. Bebas dipakai dan dimodifikasi.
