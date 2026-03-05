# 🚀 RUN BOT - Langkah Demi Langkah

## PENTING: Ngrok harus Running!

Jika bot tidak merespons, kemungkinan besar ngrok tidak running.

---

## 📋 Setup Singkat (Terminal Baru)

### Terminal 1: Jalankan Ngrok
```bash
# Masuk ke folder ngrok Anda
cd C:\path\to\ngrok

# Jalankan ngrok
ngrok http 8000

# Anda akan melihat output:
# Forwarding   https://abc123.ngrok-free.app -> http://localhost:8000
# Forwarding   http://abc123.ngrok-free.app  -> http://localhost:8000
```

**PENTING:** Jangan close terminal ini! Ngrok harus terus running.

---

### Terminal 2: Jalankan Laravel Server
```bash
cd /c/laragon/www/laporan_uang_masuk_keluar

# Jalankan server
php artisan serve --host=0.0.0.0 --port=8000
```

**Output yang benar:**
```
Laravel development server started: http://127.0.0.1:8000
[2026-03-05 09:00:00] 127.0.0.1:12345 GET /
```

**PENTING:** Jangan close terminal ini! Server harus terus running.

---

### Terminal 3: Setup Webhook (Jalankan sekali saja)
```bash
cd /c/laragon/www/laporan_uang_masuk_keluar

# Setup webhook ke Telegram
php artisan telegram:setup-webhook

# Output yang benar:
# ✅ Webhook berhasil dikonfigurasi!
```

---

## ✅ Verifikasi Semuanya Berjalan

### Check 1: Ngrok Running
- Lihat Terminal 1
- Seharusnya ada baris: `Forwarding https://...`

### Check 2: Laravel Running
- Lihat Terminal 2
- Seharusnya ada: `Laravel development server started`
- Buka browser: http://localhost:8000
- Seharusnya tidak error

### Check 3: Webhook Setup
- Buka Terminal 3 output
- Seharusnya ada: `✅ Webhook berhasil dikonfigurasi!`

### Check 4: Database
```bash
# Di terminal baru
mysql -u root laporan_uang_masuk -e "SELECT COUNT(*) FROM telegram_users;"

# Output: 3 (atau berapa user yang sudah test)
```

---

## 🎯 Test Bot di Telegram

1. **Buka Telegram**
2. **Search bot Anda** (atau gunakan link t.me/your_bot_name)
3. **Ketik: `/start`**
4. **Tunggu 2-3 detik**
5. **Bot akan merespons dengan menu**

### Expected Response:
```
👋 Selamat datang di Financial Tracker Bot

[💰 Tambah Pemasukan]
[💸 Tambah Pengeluaran]
[📊 Laporan] [📋 Riwayat]
[❓ Bantuan]
```

---

## ❌ Jika Bot Tidak Merespons

### Debug Step 1: Cek Ngrok
```bash
# Di terminal ngrok, lihat apakah ada request dari Telegram
# Seharusnya ada baris:
# POST /api/telegram/webhook   200
```

### Debug Step 2: Cek Laravel
```bash
# Di terminal Laravel, lihat apakah ada error
# Seharusnya ada baris seperti:
# [2026-03-05 09:00:00] 127.0.0.1:12345 POST api/telegram/webhook 200 0.25ms
```

### Debug Step 3: Cek Database
```bash
# Jalankan di terminal baru
mysql -u root laporan_uang_masuk -e "SELECT * FROM telegram_users;"

# Setiap kali Anda kirim pesan ke bot, user baru akan muncul di sini
```

### Debug Step 4: Cek Webhook Setup di Telegram
```bash
# Jalankan curl command ini:
curl -s https://api.telegram.org/bot8422827512:AAGSlFZdZW3VH3oq1GP8eEXUDqzcBs8KC3Y/getWebhookInfo | jq .

# Output harus menunjukkan:
# "url": "https://b809-36-83-122-110.ngrok-free.app/api/telegram/webhook"
# "has_custom_certificate": false
# "pending_update_count": 0
```

### Debug Step 5: Manual Webhook Test
```bash
# Simulasi webhook request dari Telegram:
curl -X POST http://localhost:8000/api/telegram/webhook \
  -H "Content-Type: application/json" \
  -H "X-Telegram-Bot-API-Secret-Token: financial_tracker_webhook_2025" \
  -d '{
    "update_id": 1,
    "message": {
      "message_id": 1,
      "chat": {"id": 999999},
      "from": {"id": 999999, "first_name": "Test", "is_bot": false},
      "text": "/start"
    }
  }'

# Harus return: OK
# Dan user dengan ID 999999 akan muncul di database
```

---

## 📝 Checklist

- [ ] Ngrok running (Terminal 1)
- [ ] Laravel server running (Terminal 2)
- [ ] Webhook setup done (Terminal 3 output shows ✅)
- [ ] Browser test: http://localhost:8000 ✅
- [ ] Database has users: mysql check ✅
- [ ] Telegram bot responds to /start ✅

---

## 🔄 Setiap Kali Ngrok URL Berubah

Ngrok free tier akan generate URL baru setiap kali restart. Jika Anda restart ngrok:

1. **Salin URL ngrok yang baru**
2. **Update .env:**
   ```env
   APP_URL=https://new_ngrok_url
   ```
3. **Run webhook setup:**
   ```bash
   php artisan telegram:setup-webhook
   ```

---

## 🎉 Bot Sudah Siap!

Sekarang Anda bisa:
- ✅ Mencatat pemasukan
- ✅ Mencatat pengeluaran
- ✅ Melihat laporan keuangan
- ✅ Melihat riwayat transaksi

**Happy tracking! 💰**
