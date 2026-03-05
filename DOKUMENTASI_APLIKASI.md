# 📊 Financial Tracker - Telegram Bot

## Dokumentasi Aplikasi Lengkap

---

## 📑 Daftar Isi

1. [Overview Aplikasi](#1-overview-aplikasi)
2. [Fitur-Fitur Utama](#2-fitur-fitur-utama)
3. [Cara Penggunaan Bot](#3-cara-penggunaan-bot)
4. [Struktur Database](#4-struktur-database)
5. [Flow Aplikasi](#5-flow-aplikasi)
6. [Setup & Deployment](#6-setup--deployment)
7. [Guide Troubleshooting](#7-guide-troubleshooting)
8. [Keamanan & Best Practices](#8-keamanan--best-practices)

---

## 1. Overview Aplikasi

**Financial Tracker** adalah aplikasi Telegram Bot yang dirancang untuk memudahkan pengguna dalam mencatat dan melacak arus keuangan mereka secara real-time. Dengan antarmuka yang user-friendly melalui Telegram, aplikasi ini memungkinkan pengguna untuk mengelola keuangan pribadi mereka dengan mudah.

### Kemampuan Utama:

- ✅ Mencatat pemasukan (income) dengan berbagai kategori
- ✅ Mencatat pengeluaran (expense) dengan kategori terperinci
- ✅ Melihat laporan keuangan dalam berbagai periode (harian, mingguan, bulanan)
- ✅ Melacak riwayat transaksi lengkap
- ✅ Mengelola data transaksi (view, edit, delete)
- ✅ Menerima notifikasi dan alert untuk setiap aksi
- ✅ Sistem state management untuk multi-step flows
- ✅ Web dashboard untuk CRUD management

### Stack Teknologi:

| Komponen | Teknologi |
|----------|-----------|
| **Backend Framework** | Laravel 11 (PHP Framework) |
| **Database** | MySQL 5.7+ |
| **Bot Platform** | Telegram Bot API |
| **Integration** | Webhook dengan ngrok untuk development |
| **ORM** | Eloquent ORM |
| **Language** | PHP 8.2+ |

### Arsitektur Aplikasi:

```
┌─────────────────────────────────────────────────────┐
│            TELEGRAM BOT API                         │
└──────────────────┬──────────────────────────────────┘
                   │
                   │ Webhook Request
                   ↓
┌─────────────────────────────────────────────────────┐
│    TelegramWebhookController                        │
│    ├── Verify webhook secret token                  │
│    └── Pass to TelegramService                      │
└──────────────────┬──────────────────────────────────┘
                   │
                   ↓
┌─────────────────────────────────────────────────────┐
│    TelegramService (755 lines)                      │
│    ├── handleMessage()                              │
│    ├── handleCommand()                              │
│    ├── handleInput()                                │
│    ├── handleCallbackQuery()                        │
│    ├── startAddIncomeFlow()                         │
│    ├── generateReport()                             │
│    └── ... (15+ methods)                            │
└──────────────────┬──────────────────────────────────┘
                   │
                   ↓
┌─────────────────────────────────────────────────────┐
│    Database Operations (Eloquent Models)            │
│    ├── TelegramUser                                 │
│    ├── Transaction                                  │
│    ├── Category                                     │
│    └── Report                                       │
└──────────────────┬──────────────────────────────────┘
                   │
                   ↓
┌─────────────────────────────────────────────────────┐
│    MySQL Database (laporan_uang_masuk)              │
└─────────────────────────────────────────────────────┘
```

---

## 2. Fitur-Fitur Utama

### 2.1 💰 Pencatatan Pemasukan

Fitur ini memungkinkan pengguna untuk mencatat pemasukan dengan mudah. Pengguna dapat memilih kategori dari menu inline buttons yang intuitif, kemudian memasukkan jumlah. Bot akan memberikan konfirmasi dan alert sukses ketika pemasukan berhasil tercatat.

**Kategori Pemasukan Tersedia:**
- 💼 Gaji
- 🎁 Bonus
- 💻 Freelance
- 📈 Investasi
- 🎉 Hadiah

### 2.2 💸 Pencatatan Pengeluaran

Fitur pengeluaran membantu pengguna melacak semua pengeluaran dengan kategori yang lengkap. Setiap pengeluaran dicatat dengan timestamp otomatis untuk audit trail yang akurat.

**Kategori Pengeluaran Tersedia (10 kategori):**
- 🍔 Makanan & Minuman
- 🚗 Transportasi
- 🏠 Tempat Tinggal
- 👕 Fashion & Kecantikan
- 🎬 Hiburan
- 💊 Kesehatan
- 📚 Pendidikan
- 🛒 Belanja
- 💳 Tagihan & Bayaran
- 🎁 Hadiah

### 2.3 📊 Laporan Keuangan

Aplikasi dapat menghasilkan laporan keuangan komprehensif dalam berbagai periode waktu. Laporan mencakup:

- 💰 Total Pemasukan
- 💸 Total Pengeluaran
- 📈 Saldo Bersih (Income - Expense)
- 📊 Rincian per Kategori

**Periode Laporan:**
- 📅 Hari Ini
- 📆 Minggu Ini
- 📊 Bulan Ini

**Contoh Output Laporan:**
```
📊 Laporan Keuangan - Bulan Ini

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
💰 Pemasukan: IDR 5,000,000
💸 Pengeluaran: IDR 2,000,000
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📈 Saldo Bersih: +IDR 3,000,000 ✅
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

📋 Rincian Kategori:
💼 Gaji: IDR 5,000,000
🍔 Makan: IDR 500,000
🚗 Transportasi: IDR 300,000
...
```

### 2.4 📋 Riwayat Transaksi

Pengguna dapat melihat semua transaksi yang telah dicatat sebelumnya dengan detail lengkap:
- Tanggal transaksi
- Kategori
- Jumlah
- Jenis (income/expense)
- Deskripsi (jika ada)

### 2.5 ⚙️ Manajemen Data

Menu manajemen memberikan kontrol penuh untuk mengelola transaksi:
- 📋 Lihat semua data transaksi
- 🔍 Cari transaksi berdasarkan kriteria
- ✏️ Edit transaksi yang sudah tercatat
- 🗑️ Hapus transaksi individual atau bulk
- 📊 Mengelola kategori custom

### 2.6 🎮 Inline Keyboard Menu

Semua menu dilengkapi dengan inline buttons untuk pengalaman pengguna yang optimal:

**Contoh Menu Utama:**
```
👋 Selamat datang di Financial Tracker Bot

[💰 Pemasukan]  [💸 Pengeluaran]
[📊 Laporan]    [📋 Riwayat]
[⚙️ Kelola]     [❓ Bantuan]
```

**Quick Action Menu (Setelah Berhasil Tambah):**
```
✅ Pemasukan berhasil dicatat! (+IDR 1,000,000)

[➕ Tambah Lagi]    [📊 Lihat Laporan]
[📋 Riwayat]       [🏠 Menu Utama]
```

### 2.7 🔔 Alert & Notifikasi System

Bot memberikan feedback yang jelas untuk setiap aksi:

| Icon | Tipe | Deskripsi | Contoh |
|------|------|-----------|---------|
| ✅ | Success | Konfirmasi aksi berhasil | ✅ Pemasukan berhasil dicatat! |
| ❌ | Error | Notifikasi kegagalan | ❌ Gagal menyimpan: DB error |
| ⚠️ | Warning | Peringatan validasi | ⚠️ Jumlah harus positif! |
| ℹ️ | Info | Informasi tambahan | ℹ️ Tidak ada riwayat |

---

## 3. Cara Penggunaan Bot

### 3.1 Memulai Bot

1. Buka Telegram dan cari bot Financial Tracker
2. Klik tombol START atau ketik `/start`
3. Bot akan menampilkan menu utama dengan berbagai opsi

### 3.2 Menambah Pemasukan - Step by Step

**Flow:**
```
Step 1: User ketik /income atau klik button
        ↓
Bot: "Pilih kategori pemasukan:"
[💼 Gaji] [🎁 Bonus] [💻 Freelance] [📈 Investasi] [🎉 Hadiah]
        ↓
Step 2: User klik kategori (misal: Gaji)
        ↓
Bot: "💰 Masukkan jumlah pemasukan (angka saja):"
        ↓
Step 3: User kirim "5000000"
        ↓
Bot: "✅ Pemasukan berhasil dicatat! (+IDR 5,000,000)

     Apa yang ingin Anda lakukan selanjutnya?

     [➕ Tambah Lagi] [📊 Lihat Laporan]
     [📋 Riwayat]     [🏠 Menu Utama]"
```

### 3.3 Menambah Pengeluaran

Proses sama seperti menambah pemasukan, tapi dengan kategori pengeluaran.

### 3.4 Melihat Laporan Keuangan

1. Klik button `📊 Laporan` atau ketik `/report`
2. Bot menampilkan pilihan periode:
   ```
   Pilih periode laporan:

   [📅 Hari Ini]
   [📆 Minggu Ini]
   [📊 Bulan Ini]
   [❌ Batal]
   ```
3. Pilih periode yang diinginkan
4. Bot menampilkan laporan lengkap dengan semua detail

### 3.5 Melihat Riwayat Transaksi

Klik button `📋 Riwayat` atau ketik `/history` untuk melihat daftar semua transaksi.

### 3.6 Mengelola Data

Ketik `/manage` untuk masuk ke menu manajemen data dengan opsi:
- Lihat semua data
- Cari transaksi
- Edit transaksi
- Hapus transaksi
- Kelola kategori

### 3.7 Bantuan

Ketik `/help` untuk melihat daftar lengkap perintah dan penjelasan singkatnya.

### Daftar Lengkap Perintah Bot:

| Perintah | Ikon | Deskripsi |
|----------|------|-----------|
| `/start` | 🏠 | Menu utama |
| `/income` | 💰 | Tambah pemasukan |
| `/expense` | 💸 | Tambah pengeluaran |
| `/report` | 📊 | Lihat laporan |
| `/history` | 📋 | Riwayat transaksi |
| `/list` | 📑 | Lihat semua data |
| `/manage` | ⚙️ | Menu manajemen |
| `/help` | ❓ | Bantuan & panduan |

---

## 4. Struktur Database

### 4.1 Tabel `telegram_users`

Menyimpan informasi setiap user yang terhubung dengan bot Telegram.

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `id` | Integer | Primary Key |
| `telegram_id` | Long Integer | Unique Telegram ID |
| `first_name` | String | Nama depan user |
| `last_name` | String | Nama belakang user |
| `username` | String | Username Telegram |
| `phone_number` | String | Nomor telepon (optional) |
| `currency` | String | Mata uang (default: IDR) |
| `state` | JSON | State management untuk multi-step flow |
| `is_active` | Boolean | Status user aktif |
| `has_full_access` | Boolean | Akses penuh ke fitur |
| `view_mode` | String | Mode tampilan data |
| `created_at` | Timestamp | Waktu pembuatan |
| `updated_at` | Timestamp | Waktu update terakhir |

**Contoh State JSON:**
```json
{
  "action": "add_income",
  "step": 2,
  "category_id": 1
}
```

### 4.2 Tabel `transactions`

Menyimpan setiap transaksi (pemasukan dan pengeluaran) dari setiap user.

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `id` | Integer | Primary Key |
| `telegram_user_id` | Integer | Foreign Key ke telegram_users |
| `category_id` | Integer | Foreign Key ke categories |
| `type` | Enum | `income` atau `expense` |
| `amount` | Decimal(15,2) | Jumlah transaksi |
| `description` | Text | Deskripsi (optional) |
| `photo_path` | String | Path foto (optional) |
| `transaction_date` | Date | Tanggal transaksi |
| `created_at` | Timestamp | Timestamp pembuatan |
| `updated_at` | Timestamp | Timestamp update |

### 4.3 Tabel `categories`

Menyimpan kategori untuk pemasukan dan pengeluaran yang bisa di-customize per user.

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `id` | Integer | Primary Key |
| `telegram_user_id` | Integer | Foreign Key (custom per user) |
| `name` | String | Nama kategori |
| `type` | Enum | `income` atau `expense` |
| `icon` | String | Emoji/icon untuk display |
| `created_at` | Timestamp | Waktu pembuatan |
| `updated_at` | Timestamp | Waktu update |

### 4.4 Tabel `reports`

Menyimpan laporan keuangan yang telah dibuat (untuk audit trail).

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `id` | Integer | Primary Key |
| `telegram_user_id` | Integer | Foreign Key ke telegram_users |
| `period_type` | Enum | `day`, `week`, atau `month` |
| `start_date` | Date | Tanggal mulai periode |
| `end_date` | Date | Tanggal akhir periode |
| `total_income` | Decimal(15,2) | Total pemasukan dalam periode |
| `total_expense` | Decimal(15,2) | Total pengeluaran dalam periode |
| `net_balance` | Decimal(15,2) | Saldo bersih (income - expense) |
| `details` | JSON | Rincian per kategori |
| `created_at` | Timestamp | Waktu pembuatan laporan |

### 4.5 Diagram Relasi Database

```
TelegramUser
├── hasMany → Transaction
├── hasMany → Report
└── hasMany → Category

Category
└── hasMany → Transaction

Transaction
├── belongsTo → TelegramUser
└── belongsTo → Category

Report
└── belongsTo → TelegramUser
```

### 4.6 Struktur File Models

```
app/Models/
├── TelegramUser.php
│   ├── Relationship: hasMany(Transaction)
│   ├── Relationship: hasMany(Report)
│   └── Relationship: hasMany(Category)
│
├── Transaction.php
│   ├── Relationship: belongsTo(TelegramUser)
│   └── Relationship: belongsTo(Category)
│
├── Category.php
│   ├── Relationship: belongsTo(TelegramUser)
│   └── Relationship: hasMany(Transaction)
│
└── Report.php
    └── Relationship: belongsTo(TelegramUser)
```

---

## 5. Flow Aplikasi

### 5.1 Webhook Flow (Alur Umum)

Setiap pesan yang dikirim user mengikuti alur berikut:

```
User mengirim pesan ke bot Telegram
            ↓
Telegram mengirim update ke webhook endpoint
            ↓
TelegramWebhookController menerima & memverifikasi
  - Check X-Telegram-Bot-API-Secret-Token header
  - Validate webhook signature
            ↓
TelegramService.handleUpdate() memproses update
            ↓
Tentukan tipe event:
  ├─ Message?      → handleMessage()
  ├─ Command?      → handleCommand()
  ├─ Callback?     → handleCallbackQuery()
  └─ Plain text?   → handleInput()
            ↓
Jalankan logic yang sesuai
  - Akses/update database jika diperlukan
  - Generate response message
  - Set user state jika multi-step flow
            ↓
Kirim response ke user via Telegram Bot API
            ↓
User menerima pesan dari bot
```

### 5.2 Flow Menambah Pemasukan (Detailed)

```
┌─ STEP 1: Initial ─────────────────────────────────────────┐
│                                                             │
│ User mengirim: /income                                    │
│         ↓                                                  │
│ TelegramService.startAddIncomeFlow()                      │
│   - Set state: {action: 'add_income', step: 1}            │
│   - Query kategori income dari database                   │
│   - Build inline keyboard dengan kategori                │
│   - Send message dengan buttons ke user                  │
│                                                             │
└─────────────────────────────────────────────────────────────┘
                      User melihat buttons
                      User klik kategori
                           ↓
┌─ STEP 2: Category Selection ──────────────────────────────┐
│                                                             │
│ TelegramService.handleCallbackQuery('income_cat_1')       │
│         ↓                                                  │
│ TelegramService.selectIncomeCategory()                    │
│   - Get category dari database (id = 1)                   │
│   - Set state: {action: 'add_income', step: 2,            │
│                 category_id: 1}                           │
│   - Send message: "Masukkan jumlah:"                      │
│                                                             │
└─────────────────────────────────────────────────────────────┘
                   User input jumlah
                   User kirim: 5000000
                           ↓
┌─ STEP 3: Amount Processing ───────────────────────────────┐
│                                                             │
│ TelegramService.handleInput('5000000')                    │
│         ↓                                                  │
│ Check user state → Step 2 dari add_income flow            │
│         ↓                                                  │
│ TelegramService.processAddIncome()                        │
│   - Validate: is_numeric($amount) && $amount > 0          │
│   - Get user state (category_id = 1)                      │
│   - Create Transaction record:                            │
│       INSERT INTO transactions                            │
│       (telegram_user_id, category_id, type, amount,      │
│        transaction_date)                                  │
│   - Clear state (set to null)                             │
│   - sendAlert($chatId, "✅ Berhasil!", 'success')         │
│   - showQuickActions($chatId)                             │
│                                                             │
└─────────────────────────────────────────────────────────────┘
          User melihat success message & quick actions
```

### 5.3 Flow Generate Laporan

```
User klik: 📊 Laporan
        ↓
TelegramService.showReportMenu()
  - Send message dengan pilihan periode
        ↓
[📅 Hari Ini] [📆 Minggu Ini] [📊 Bulan Ini]
        ↓
User klik: "Bulan Ini"
        ↓
TelegramService.handleCallbackQuery('report_month')
        ↓
TelegramService.generateReport('month')
  1. Calculate period dates
  2. Query transactions:
     SELECT * FROM transactions
     WHERE telegram_user_id = ?
     AND type = 'income'
     AND transaction_date BETWEEN ? AND ?

  3. Sum income & expense

  4. Group transactions by category

  5. Create Report record:
     INSERT INTO reports
     (telegram_user_id, period_type, start_date, end_date,
      total_income, total_expense, net_balance, details)

  6. Format report message dengan emojis & struktur

  7. Send to user dengan inline buttons
        ↓
User melihat laporan lengkap
```

### 5.4 State Management Mechanism

Aplikasi menggunakan JSON `state` field untuk tracking multi-step flows:

```
Saat Step 1:
state = {
  "action": "add_income",
  "step": 1
}

Saat Step 2:
state = {
  "action": "add_income",
  "step": 2,
  "category_id": 1
}

Setelah Success:
state = null (cleared)
```

**Bagaimana State Digunakan:**

1. **On Input Received**: Aplikasi cek state untuk tahu:
   - Apa action yang sedang dilakukan?
   - Step berapa user ada?
   - Data apa yang sudah dikumpulkan?

2. **Process Logic**: Berdasarkan state:
   - Step 1: Tampilkan kategori menu
   - Step 2: Tunggu input amount
   - After process: Clear state

3. **State Validation**: Sebelum process:
   - Pastikan state exist untuk flow yang dimulai
   - Pastikan step sesuai dengan input

---

## 6. Setup & Deployment

### 6.1 Prerequisites

- PHP 8.2 atau lebih tinggi
- MySQL Server 5.7 atau lebih tinggi
- Composer (PHP Package Manager)
- Telegram Bot Token (dari @BotFather)
- ngrok (untuk development - webhook tunneling)
- Git (untuk version control)

### 6.2 Setup Database

**Step 1: Create Database**
```bash
mysql -u root -e "CREATE DATABASE laporan_uang_masuk CHARACTER SET utf8mb4;"
```

**Step 2: Update .env**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laporan_uang_masuk
DB_USERNAME=root
DB_PASSWORD=
```

**Step 3: Install Dependencies**
```bash
composer install
```

**Step 4: Generate Application Key**
```bash
php artisan key:generate
```

**Step 5: Run Migrations**
```bash
php artisan migrate
```

**Step 6: Seed Categories**
```bash
php artisan db:seed CategorySeeder
```

### 6.3 Setup Telegram Bot

**Step 1: Create Bot via @BotFather**
1. Buka Telegram
2. Search @BotFather
3. Kirim `/newbot`
4. Follow instruksi:
   - Berikan nama bot (contoh: Financial Tracker Bot)
   - Berikan username unik (contoh: financial_tracker_bot)
5. @BotFather akan memberikan bot token

**Step 2: Update .env**
```env
TELEGRAM_BOT_TOKEN=123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11
TELEGRAM_WEBHOOK_TOKEN=financial_tracker_webhook_2025
APP_URL=https://your_domain_or_ngrok_url
```

**Step 3: Setup Webhook**
```bash
php artisan telegram:setup-webhook
```

Output yang benar:
```
✅ Webhook berhasil dikonfigurasi!
```

### 6.4 Development Setup dengan ngrok

#### Terminal 1 - Jalankan ngrok:
```bash
cd path/to/ngrok
./ngrok http 8000

# Output akan menunjukkan:
# Forwarding https://abc123def4567.ngrok-free.app -> http://localhost:8000
# Jangan close terminal ini!
```

#### Terminal 2 - Jalankan Laravel Server:
```bash
cd /c/laragon/www/laporan_uang_masuk_keluar
php artisan serve --host=0.0.0.0 --port=8000

# Output yang benar:
# Laravel development server started: http://127.0.0.1:8000
# Jangan close terminal ini!
```

#### Terminal 3 - Setup webhook:
```bash
cd /c/laragon/www/laporan_uang_masuk_keluar
APP_URL=https://abc123def4567.ngrok-free.app php artisan telegram:setup-webhook

# Output: ✅ Webhook berhasil dikonfigurasi!
```

### ⚠️ Penting tentang ngrok

- **ngrok free tier generate URL baru setiap restart**
- Jika ngrok di-restart, UPDATE .env dan jalankan setup-webhook lagi
- Format: `APP_URL=https://{ngrok_url}`

### 6.5 Production Deployment

**Checklist Pre-Deployment:**

- [ ] Update .env dengan bot token baru (bukan exposed token dari docs)
- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Gunakan domain valid dengan SSL certificate
- [ ] Setup HTTPS (required untuk webhook)
- [ ] Run: `php artisan config:cache`
- [ ] Run: `php artisan route:cache`
- [ ] Run: `php artisan telegram:setup-webhook`
- [ ] Test webhook dengan curl command
- [ ] Monitor logs: `php artisan pail`
- [ ] Setup database backups
- [ ] Test bot dengan @BotFather account pertama kali

**Production Commands:**
```bash
# Optimize configuration
php artisan config:cache
php artisan route:cache

# Setup webhook
php artisan telegram:setup-webhook

# Monitor logs
php artisan pail
```

---

## 7. Guide Troubleshooting

### 7.1 Bot Tidak Merespons

#### Penyebab 1: Ngrok tidak running
**Solusi:**
- Cek Terminal 1 (ngrok)
- Pastikan ada baris: "Forwarding https://..."
- Jika tidak ada, jalankan ngrok lagi

#### Penyebab 2: Webhook URL salah
**Solusi:**
```bash
# Update APP_URL di .env dengan ngrok URL yang benar
APP_URL=https://abc123def4567.ngrok-free.app

# Jalankan setup webhook lagi
php artisan telegram:setup-webhook
```

#### Penyebab 3: Webhook token mismatch
**Solusi:**
1. Cek TELEGRAM_WEBHOOK_TOKEN di .env
2. Pastikan match dengan yang di-setup
3. Jalankan: `php artisan telegram:setup-webhook`

#### Penyebab 4: Database connection error
**Solusi:**
```bash
# Cek DB credentials
mysql -u root -p
mysql> SELECT COUNT(*) FROM laporan_uang_masuk.telegram_users;

# Atau di terminal
mysql -u root laporan_uang_masuk -e "SELECT COUNT(*) FROM telegram_users;"
```

#### Penyebab 5: Bot token invalid/expired
**Solusi:**
1. Buka @BotFather
2. Pilih bot Anda
3. `/newtoken` atau `/revoke` + `/newtoken`
4. Update TELEGRAM_BOT_TOKEN di .env
5. Test: `php artisan telegram:setup-webhook`

### 7.2 Debugging Webhook

#### Manual webhook test dengan curl:
```bash
curl -X POST http://localhost:8000/api/telegram/webhook \
  -H "X-Telegram-Bot-API-Secret-Token: financial_tracker_webhook_2025" \
  -H "Content-Type: application/json" \
  -d '{
    "update_id": 1,
    "message": {
      "message_id": 1,
      "chat": {"id": 999999},
      "from": {"id": 999999, "first_name": "Test", "is_bot": false},
      "text": "/start"
    }
  }'

# Output yang benar: OK
```

#### Check webhook status di Telegram:
```bash
curl -s https://api.telegram.org/bot{TOKEN}/getWebhookInfo | jq .

# Output yang benar:
# {
#   "ok": true,
#   "result": {
#     "url": "https://your_url/api/telegram/webhook",
#     "has_custom_certificate": false,
#     "pending_update_count": 0
#   }
# }
```

#### Lihat application logs:
```bash
# Real-time logs
php artisan pail

# Atau baca file log
tail -f storage/logs/laravel.log

# Grep untuk errors
grep "ERROR" storage/logs/laravel.log
```

### 7.3 Database Issues

#### Reset database (WARNING: data akan hilang):
```bash
php artisan migrate:reset
php artisan migrate
php artisan db:seed CategorySeeder
```

#### Periksa data di Tinker (REPL Laravel):
```bash
php artisan tinker

>>> App\Models\TelegramUser::all();
>>> App\Models\Transaction::all();
>>> App\Models\Category::all();
>>> App\Models\Report::all();
```

#### Clear cache:
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

### 7.4 Common Error Messages & Solutions

| Error Message | Solusi |
|---------------|--------|
| `SQLSTATE[HY000] Access denied` | Cek DB_USERNAME, DB_PASSWORD di .env |
| `Connection refused` | Pastikan MySQL service running |
| `Class not found` | Run: `composer dump-autoload` |
| `Unauthorized webhook request` | Cek TELEGRAM_WEBHOOK_TOKEN di .env |
| `Invalid bot token` | Regenerate token dari @BotFather |
| `Table 'laporan_uang_masuk.X' doesn't exist` | Run: `php artisan migrate` |
| `Method not found in Model` | Check relasi di Model definition |

---

## 8. Keamanan & Best Practices

### 8.1 Keamanan Webhook

#### 1. Secret Token Verification
```php
// TelegramWebhookController.php
$token = config('services.telegram.webhook_token');
if ($token && $request->header('X-Telegram-Bot-API-Secret-Token') !== $token) {
    return response('Unauthorized', 401);
}
```

Setiap webhook request harus memiliki header dengan token yang sesuai.

#### 2. HTTPS Requirement
- Webhook hanya bekerja dengan HTTPS, bukan HTTP
- Pastikan domain memiliki valid SSL certificate
- Di production, gunakan Let's Encrypt untuk SSL gratis

#### 3. Environment Variables
- Jangan hardcode bot token di code
- Selalu gunakan .env file
- Tambahkan .env ke .gitignore
- Jangan commit .env ke repository

**Aman:**
```env
# .env (di .gitignore)
TELEGRAM_BOT_TOKEN=secret_token_here
```

**Tidak Aman:**
```php
// langsung di code
const BOT_TOKEN = 'secret_token_here';
```

### 8.2 Data Protection

#### 1. Input Validation
Semua input user divalidasi:
```php
// Amount harus numeric dan positif
if (!is_numeric($amount) || $amount <= 0) {
    throw new InvalidInputException('Amount must be positive');
}

// Kategori harus exist di database
$category = Category::findOrFail($categoryId);
```

#### 2. SQL Injection Prevention
Menggunakan Eloquent ORM yang aman:
```php
// ✅ Aman - Eloquent dengan binding
$transactions = Transaction::where('telegram_user_id', $userId)
    ->where('type', 'income')
    ->get();

// ❌ Tidak aman - Raw query concatenation
$sql = "SELECT * FROM transactions WHERE user_id = $userId";
```

#### 3. Rate Limiting
Pertimbangkan menambahkan rate limiting:
```php
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])
    ->middleware('throttle:60,1'); // 60 requests per minute
```

#### 4. Data Privacy
- User data disimpan aman di database
- Jangan share credentials dengan orang lain
- Jika ada breach, segera regenerate bot token
- Regular database backups

### 8.3 Best Practices

#### 1. Gunakan Database Transactions
```php
DB::transaction(function () {
    $transaction = Transaction::create([...]);
    $report = Report::create([...]);
});
```

#### 2. Validate Input di Backend
```php
// Jangan percaya client-side validation
if (!is_numeric($amount) || $amount <= 0) {
    return $this->sendAlert($chatId, "Invalid amount", 'error');
}
```

#### 3. Use Strong Database Passwords
```env
DB_PASSWORD=Strong@Pass123!NotSimple
```

#### 4. Never Expose Secrets
```bash
# ❌ JANGAN
echo "Token: $BOT_TOKEN"
dd($request->all()); // Di production

# ✅ LAKUKAN
Log::info('Transaction processed', ['user_id' => $userId]);
```

#### 5. Regular Backups
```bash
# Backup database
mysqldump -u root -p laporan_uang_masuk > backup_$(date +%Y%m%d_%H%M%S).sql

# Or use automated cron job
0 2 * * * mysqldump -u root -p laporan_uang_masuk > /backups/db_$(date +\%Y\%m\%d).sql
```

#### 6. Keep Dependencies Updated
```bash
# Check for updates
composer outdated

# Update safely
composer update
```

#### 7. Monitor Logs Regularly
```bash
# Check for errors
php artisan pail --filter="ERROR"

# Or tail log file
tail -f storage/logs/laravel.log | grep -i error
```

### 8.4 Monitoring & Maintenance

#### Database Performance
```sql
-- Optimize tables
OPTIMIZE TABLE transactions, reports, categories, telegram_users;

-- Check table sizes
SELECT table_name, ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb
FROM information_schema.tables
WHERE table_schema = 'laporan_uang_masuk';

-- Check slow queries
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 2;
```

#### Security Checklist (Monthly)
- [ ] Check logs untuk suspicious activity
- [ ] Verify webhook still working
- [ ] Test bot commands manually
- [ ] Check database size dan backup
- [ ] Review Laravel version updates
- [ ] Test error handling

#### Backup Strategy
- Daily automatic backups
- Weekly offsite backups
- Test restore procedure monthly
- Keep at least 30 days of backups

---

## 📋 Quick Reference Guide

### Most Important Maintenance Commands
```bash
# Setup webhook (jalankan setiap kali update .env)
php artisan telegram:setup-webhook

# Monitor logs real-time
php artisan pail

# Backup database
mysqldump -u root laporan_uang_masuk > backup_$(date +%Y%m%d).sql

# Clear cache jika ada issue
php artisan cache:clear && php artisan config:clear

# Test webhook
curl -s https://api.telegram.org/bot{TOKEN}/getWebhookInfo | jq .
```

### Files & Locations
- **Bot Logic**: `app/Services/TelegramService.php`
- **Controller**: `app/Http/Controllers/TelegramWebhookController.php`
- **Models**: `app/Models/` (TelegramUser, Transaction, Category, Report)
- **Migrations**: `database/migrations/`
- **Config**: `.env` file
- **Routes**: `routes/api.php`
- **Logs**: `storage/logs/laravel.log`

### Important URLs
- **Webhook**: `POST /api/telegram/webhook`
- **Telegram Bot API**: `https://api.telegram.org/bot{TOKEN}`
- **Webhook Info**: `https://api.telegram.org/bot{TOKEN}/getWebhookInfo`

---

## 📞 Support & Additional Resources

Jika ada masalah:

1. **Check Logs First**
   ```bash
   php artisan pail
   # atau
   tail -f storage/logs/laravel.log
   ```

2. **Test Webhook Manually**
   ```bash
   curl -s https://api.telegram.org/bot{TOKEN}/getWebhookInfo | jq .
   ```

3. **Database Check**
   ```bash
   mysql laporan_uang_masuk -e "SELECT * FROM telegram_users LIMIT 5;"
   ```

4. **Common Issues Documentation**
   - Lihat section 7. Guide Troubleshooting
   - Check file FEATURES.md untuk fitur details
   - Check IMPLEMENTATION_GUIDE.md untuk technical details

---

## 🎉 Kesimpulan

**Financial Tracker Telegram Bot** adalah aplikasi lengkap untuk mengelola keuangan pribadi melalui Telegram. Dengan fitur-fitur komprehensif, antarmuka user-friendly, dan arsitektur yang solid, aplikasi ini memudahkan setiap user melacak transaksi keuangan mereka.

Dokumentasi ini mencakup semua aspek dari penggunaan hingga deployment dan troubleshooting. Untuk informasi lebih detail tentang fitur spesifik, silakan lihat file dokumentasi lainnya.

**Selamat menggunakan Financial Tracker! Happy Tracking! 💰📊**

---

*Dokumentasi Lengkap | Financial Tracker v1.0 | Tanggal: Maret 2026*
