# 🚀 Setup Ngrok untuk Telegram Webhook

## 📋 Langkah-Langkah Setup

### 1️⃣ Download Ngrok
- Pergi ke https://ngrok.com/download
- Download versi sesuai OS Anda (Windows: ngrok-v3-stable-windows-amd64.zip)
- Extract ke folder pilihan Anda

### 2️⃣ Setup Ngrok (Windows)

#### Opsi A: Tanpa Signup (Limited)
```bash
# Buka terminal di folder ngrok
# Jalankan command
ngrok http 8000
```

#### Opsi B: Dengan Signup (Recommended)
1. Signup di https://ngrok.com (gratis)
2. Login ke dashboard https://dashboard.ngrok.com
3. Copy Auth Token Anda
4. Setup auth di ngrok:
```bash
ngrok config add-authtoken YOUR_AUTH_TOKEN
```
5. Jalankan:
```bash
ngrok http 8000
```

### 3️⃣ Dapatkan URL Ngrok
Saat ngrok running, Anda akan melihat:
```
Forwarding   https://abc123xyz.ngrok.io -> http://localhost:8000
```

Salin URL HTTPS: `https://abc123xyz.ngrok.io`

### 4️⃣ Update .env
Edit file `.env` di project folder:
```env
APP_URL=https://abc123xyz.ngrok.io
```

**Contoh:**
```env
APP_URL=https://7f3a-14-102-242-112.ngrok-free.app
TELEGRAM_BOT_TOKEN=8422827512:AAGSlFZdZW3VH3oq1GP8eEXUDqzcBs8KC3Y
TELEGRAM_WEBHOOK_TOKEN=financial_tracker_webhook_2025
```

### 5️⃣ Restart Server
```bash
# Stop server yang lama (jika running)
# Ctrl+C di terminal server

# Jalankan ulang
cd /c/laragon/www/laporan_uang_masuk_keluar
php artisan serve --host=0.0.0.0 --port=8000
```

### 6️⃣ Setup Webhook
```bash
cd /c/laragon/www/laporan_uang_masuk_keluar
php artisan telegram:setup-webhook
```

Output yang berhasil:
```
✅ Webhook berhasil dikonfigurasi!
```

### 7️⃣ Test Bot
Buka Telegram dan ketik `/start` ke bot Anda

---

## 🔄 Jika URL Ngrok Berubah

Setiap kali Anda restart ngrok, URL akan berubah. Solusi:

### Opsi 1: Update Manual
1. Jalankan ngrok: `ngrok http 8000`
2. Salin URL baru
3. Update `.env` dengan URL baru
4. Run: `php artisan telegram:setup-webhook`

### Opsi 2: Gunakan Static Domain (Pro Account)
Upgrade ngrok ke pro account untuk mendapatkan static domain

### Opsi 3: Setup di Real Domain
Jika punya domain, langsung set APP_URL ke domain Anda

---

## 🔍 Troubleshooting

### Error: "Bad Request: bad webhook"
**Solusi:** Pastikan menggunakan HTTPS URL dari ngrok, bukan HTTP

### Bot tidak merespons
**Cek:**
1. Ngrok masih running? Buka http://localhost:4040 untuk cek status
2. Laravel server running? Check di http://localhost:8000
3. Webhook setup berhasil? Lihat pesan di artisan command
4. Logs: `php artisan pail`

### Error: "Unauthorized"
**Solusi:** Cek TELEGRAM_WEBHOOK_TOKEN di .env sesuai dengan yang dikirim

---

## 📝 Checklist

- [ ] Ngrok sudah didownload dan dijalankan
- [ ] URL ngrok ter-copy (HTTPS)
- [ ] .env sudah update dengan URL ngrok
- [ ] Laravel server running (`php artisan serve`)
- [ ] Webhook setup berhasil (`php artisan telegram:setup-webhook`)
- [ ] Bot merespons di Telegram (`/start`)

---

## 🎬 Contoh Full Setup

```bash
# 1. Buka terminal, jalankan ngrok
cd C:\path\to\ngrok
ngrok http 8000

# 2. Di terminal baru, update .env dengan URL dari ngrok
# Edit .env: APP_URL=https://abc123.ngrok-free.app

# 3. Start server
cd /c/laragon/www/laporan_uang_masuk_keluar
php artisan serve --host=0.0.0.0 --port=8000

# 4. Setup webhook (di terminal baru)
php artisan telegram:setup-webhook

# 5. Buka Telegram, ketik /start
```

---

**Selamat! Bot sekarang siap! 🎉**
