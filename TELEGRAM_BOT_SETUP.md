# 📊 Setup Telegram Bot - Aplikasi Pencatatan Keuangan

## 🎯 Ringkasan Sistem

Aplikasi ini memungkinkan Anda untuk mencatat pemasukan dan pengeluaran melalui Telegram bot, dengan fitur lengkap termasuk:
- ✅ Pencatatan pemasukan/pengeluaran
- 📊 Laporan keuangan otomatis
- 📋 Riwayat transaksi
- 💰 Tracking saldo per kategori

---

## ⚠️ PENTING: KEAMANAN TOKEN

Token Telegram bot yang telah diberikan di awal sudah **EXPOSED** dan harus segera diregenerasi.

### Cara Meregenerasi Token:
1. Buka Telegram dan cari **BotFather** (@BotFather)
2. Ketik `/start` lalu pilih bot Anda
3. Pilih `/revoke` untuk membatalkan token lama
4. Pilih `/newtoken` untuk membuat token baru
5. Salin token baru dan simpan dengan aman

---

## 🚀 Setup Awal

### 1️⃣ Install Dependencies
```bash
composer install
```

### 2️⃣ Setup Environment Variable
Edit file `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laporan_uang_masuk
DB_USERNAME=root
DB_PASSWORD=

TELEGRAM_BOT_TOKEN=YOUR_NEW_BOT_TOKEN_HERE
TELEGRAM_WEBHOOK_TOKEN=YOUR_SECRET_WEBHOOK_TOKEN
```

**Contoh:**
```env
TELEGRAM_BOT_TOKEN=8422827512:AAGSlFZdZW3VH3oq1GP8eEXUDqzcBs8KC3Y
TELEGRAM_WEBHOOK_TOKEN=my_super_secret_webhook_token_12345
```

### 3️⃣ Setup Database
Database sudah dibuat dan migrations sudah dijalankan. Jika perlu reset:
```bash
php artisan migrate:fresh --seed
```

### 4️⃣ Setup Webhook URL

#### Opsi A: Menggunakan Ngrok (untuk testing local)
1. Download [Ngrok](https://ngrok.com/download)
2. Jalankan: `ngrok http 8000`
3. Copy URL yang di-generate (misal: `https://abc123.ngrok.io`)
4. Set webhook dengan menjalankan:
```bash
php artisan telegram:setup-webhook
```

#### Opsi B: Domain Production (untuk production)
Jika sudah punya domain, ubah `APP_URL` di `.env`:
```env
APP_URL=https://yourdomain.com
```

Kemudian jalankan:
```bash
php artisan telegram:setup-webhook
```

### 5️⃣ Jalankan Development Server
```bash
php artisan serve
```

---

## 📱 Testing Bot

1. Buka Telegram bot Anda
2. Ketik `/start` untuk memulai
3. Pilih menu sesuai kebutuhan

### Perintah Tersedia:
- `/start` - Tampilkan menu utama
- `/income` - Tambah pemasukan
- `/expense` - Tambah pengeluaran
- `/report` - Lihat laporan keuangan
- `/history` - Lihat riwayat 10 transaksi terakhir
- `/help` - Tampilkan bantuan

---

## 🗄️ Struktur Database

### Tabel: `telegram_users`
Menyimpan informasi user Telegram
```
- id: ID unik
- telegram_id: ID dari Telegram (unique)
- first_name: Nama depan
- last_name: Nama belakang
- username: Username Telegram
- currency: Mata uang (default: IDR)
- state: Menyimpan state sementara user
```

### Tabel: `categories`
Kategori pemasukan/pengeluaran
```
- id: ID unik
- name: Nama kategori (Gaji, Makan, etc)
- type: income atau expense
- icon: Emoji/icon untuk tampilan
```

**Kategori Default:**
- **Pemasukan**: Gaji, Bonus, Freelance, Investasi, Hadiah
- **Pengeluaran**: Makan, Transportasi, Tempat Tinggal, Hiburan, Belanja, Utilitas, Internet, Kesehatan, Pendidikan, Lainnya

### Tabel: `transactions`
Menyimpan setiap transaksi
```
- id: ID unik
- telegram_user_id: ID user yang melakukan transaksi
- category_id: Kategori transaksi
- type: income atau expense
- amount: Jumlah uang (decimal)
- description: Deskripsi (opsional)
- transaction_date: Tanggal transaksi
```

### Tabel: `reports`
Laporan keuangan bulanan/mingguan
```
- id: ID unik
- telegram_user_id: ID user
- period_start: Tanggal mulai periode
- period_end: Tanggal akhir periode
- total_income: Total pemasukan
- total_expense: Total pengeluaran
- net_balance: Saldo bersih (income - expense)
- category_breakdown: Rincian per kategori (JSON)
```

---

## 🔧 Struktur Aplikasi

### Models
- **TelegramUser** - Model user Telegram
- **Category** - Model kategori
- **Transaction** - Model transaksi
- **Report** - Model laporan

### Services
- **TelegramService** (`app/Services/TelegramService.php`) - Semua logic Telegram bot
  - `handleUpdate()` - Main entry point dari webhook
  - `handleMessage()` - Handle text messages
  - `handleCommand()` - Handle /command
  - `handleCallbackQuery()` - Handle button clicks
  - `generateReport()` - Generate laporan

### Controllers
- **TelegramWebhookController** - Menerima webhook dari Telegram

### Routes
- **POST /api/telegram/webhook** - Webhook endpoint

---

## 💡 Fitur Lengkap

### 1. Tambah Pemasukan
```
User: /income
Bot: Tampilkan kategori pemasukan
User: Pilih kategori (misalnya: Gaji)
Bot: Minta input jumlah
User: Masukkan jumlah (misal: 5000000)
Bot: Transaksi tercatat
```

### 2. Tambah Pengeluaran
```
User: /expense
Bot: Tampilkan kategori pengeluaran
User: Pilih kategori
Bot: Minta input jumlah
User: Masukkan jumlah
Bot: Transaksi tercatat
```

### 3. Lihat Laporan
Laporan tersedia untuk:
- 📅 Hari ini
- 📆 Minggu ini
- 📊 Bulan ini

Laporan menampilkan:
- Total pemasukan
- Total pengeluaran
- Saldo bersih
- Rincian per kategori

### 4. Riwayat Transaksi
Menampilkan 10 transaksi terakhir dengan detail:
- Kategori + icon
- Nominal
- Tanggal

---

## 🔐 Security Best Practices

1. **Token Security**
   - Jangan share token di public repository
   - Simpan di `.env` dan add `.env` ke `.gitignore`
   - Gunakan `TELEGRAM_WEBHOOK_TOKEN` untuk verify webhook origin

2. **Database Security**
   - Gunakan strong password untuk MySQL
   - Backup database secara berkala
   - Jangan expose database credentials

3. **API Security**
   - Webhook URL hanya terima POST request
   - Verify secret token dari Telegram sebelum proses

---

## 🐛 Troubleshooting

### Error: "Database file at path does not exist"
**Solusi**: Pastikan database sudah dibuat:
```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS laporan_uang_masuk;"
php artisan migrate
```

### Error: "TELEGRAM_BOT_TOKEN tidak dikonfigurasi"
**Solusi**: Update `.env` dengan token yang valid dari BotFather

### Bot tidak menerima pesan
**Solusi**:
1. Pastikan webhook URL sudah di-setup: `php artisan telegram:setup-webhook`
2. Cek logs: `php artisan pail`
3. Verify ngrok/domain URL aktif dan accessible

### Laporan tidak muncul dengan benar
**Solusi**:
1. Pastikan ada transaksi untuk periode yang diminta
2. Cek timezone di `.env`: `APP_TIMEZONE=Asia/Jakarta` (untuk Indonesia)

---

## 📝 Contoh SQL Queries

### Dapatkan semua transaksi user hari ini
```sql
SELECT t.*, c.name as category, c.icon
FROM transactions t
JOIN categories c ON t.category_id = c.id
WHERE DATE(t.transaction_date) = CURDATE()
ORDER BY t.created_at DESC;
```

### Hitung total pemasukan dan pengeluaran bulan ini
```sql
SELECT
  SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
  SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
  SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as net_balance
FROM transactions
WHERE MONTH(transaction_date) = MONTH(CURDATE())
AND YEAR(transaction_date) = YEAR(CURDATE());
```

### Rincian pengeluaran per kategori bulan ini
```sql
SELECT c.name, c.icon, SUM(t.amount) as total
FROM transactions t
JOIN categories c ON t.category_id = c.id
WHERE t.type = 'expense'
AND MONTH(t.transaction_date) = MONTH(CURDATE())
GROUP BY c.id
ORDER BY total DESC;
```

---

## 📞 Support

Jika ada masalah atau pertanyaan:
1. Cek logs: `php artisan pail`
2. Review kode di `app/Services/TelegramService.php`
3. Cek dokumentasi Telegram Bot API: https://core.telegram.org/bots/api

---

**Happy budgeting! 💰**
