# 🚀 Implementation Guide - Aplikasi Pencatatan Keuangan

## 📂 Struktur File yang Dibuat

### 1. Database Migrations
```
database/migrations/
├── 2025_03_05_000001_create_categories_table.php
├── 2025_03_05_000002_create_telegram_users_table.php
├── 2025_03_05_000003_create_transactions_table.php
└── 2025_03_05_000004_create_reports_table.php
```

**Penjelasan:**
- **categories**: Menyimpan kategori income/expense dengan emoji
- **telegram_users**: Menyimpan profil user Telegram yang connect ke bot
- **transactions**: Setiap pemasukan/pengeluaran user
- **reports**: Ringkasan laporan keuangan per periode

### 2. Models
```
app/Models/
├── TelegramUser.php    // User Telegram dengan relasi ke transactions & reports
├── Category.php        // Kategori dengan relasi ke transactions
├── Transaction.php     // Transaksi dengan relasi ke user & category
└── Report.php         // Laporan dengan relasi ke user
```

### 3. Services
```
app/Services/
└── TelegramService.php (755 lines)
    ├── handleUpdate()            - Main webhook handler
    ├── handleMessage()           - Process text message
    ├── handleCommand()           - Process /command
    ├── handleInput()             - Process regular text input
    ├── handleCallbackQuery()     - Process button clicks
    ├── startAddIncomeFlow()      - Flow untuk tambah pemasukan
    ├── startAddExpenseFlow()     - Flow untuk tambah pengeluaran
    ├── selectIncomeCategory()    - Pilih kategori pemasukan
    ├── selectExpenseCategory()   - Pilih kategori pengeluaran
    ├── processAddIncome()        - Process input pemasukan
    ├── processAddExpense()       - Process input pengeluaran
    ├── generateReport()          - Generate & kirim laporan
    ├── showHistory()             - Tampilkan riwayat transaksi
    ├── showReportMenu()          - Tampilkan menu laporan
    ├── sendStartMenu()           - Tampilkan menu utama
    ├── sendHelp()               - Tampilkan bantuan
    └── sendMessage()            - Wrapper untuk send Telegram message
```

### 4. Controllers
```
app/Http/Controllers/
└── TelegramWebhookController.php
    └── handle()  - Receive & verify webhook
```

### 5. Routes
```
routes/api.php
POST /telegram/webhook  → TelegramWebhookController@handle
```

### 6. Seeders
```
database/seeders/
├── CategorySeeder.php       - Seed 15 kategori default
└── DatabaseSeeder.php       - Main seeder (updated)
```

### 7. Console Commands
```
app/Console/Commands/
└── SetupTelegramWebhook.php
    └── telegram:setup-webhook  - Command untuk setup webhook
```

### 8. Configuration
```
config/services.php (updated)
- Added: telegram.bot_token
- Added: telegram.webhook_token
```

### 9. Environment
```
.env (updated)
- DB_CONNECTION=mysql
- DB_DATABASE=laporan_uang_masuk
- TELEGRAM_BOT_TOKEN=...
- TELEGRAM_WEBHOOK_TOKEN=...
```

---

## 🔄 Flow Aplikasi

### 1. Inisialisasi Bot

```
User: /start di Telegram
        ↓
TelegramWebhookController.handle()
        ↓
TelegramService.handleUpdate()
        ↓
TelegramService.handleMessage()
        ↓
TelegramService.handleCommand('start')
        ↓
TelegramService.sendStartMenu()  → Tampilkan menu
```

### 2. Flow Tambah Pemasukan

```
User: Click "💰 Tambah Pemasukan"
        ↓
TelegramService.handleCallbackQuery('add_income')
        ↓
TelegramService.startAddIncomeFlow()
   - Update state: {action: 'add_income', step: 1}
   - Tampilkan kategori
        ↓
User: Click kategori (misal: Gaji)
        ↓
TelegramService.handleCallbackQuery('income_cat_1')
        ↓
TelegramService.selectIncomeCategory()
   - Update state: {action: 'add_income', step: 2, category_id: 1}
   - Minta input jumlah
        ↓
User: Kirim "5000000"
        ↓
TelegramService.handleInput()
        ↓
TelegramService.processAddIncome()
   - Validate jumlah (harus numeric)
   - Create Transaction record
   - Clear state
   - Kirim konfirmasi
```

### 3. Flow Generate Laporan

```
User: Click "📊 Laporan"
        ↓
TelegramService.handleCallbackQuery('show_report')
        ↓
TelegramService.showReportMenu()
   - Tampilkan pilihan: Hari ini / Minggu / Bulan
        ↓
User: Click "Bulan ini"
        ↓
TelegramService.handleCallbackQuery('report_month')
        ↓
TelegramService.generateReport('month')
   - Query transactions dalam periode
   - Calculate total income, expense, net balance
   - Group by kategori
   - Create Report record
   - Kirim laporan ke user
```

---

## 💾 Data Model Relationships

```
TelegramUser
├── hasMany → Transaction
│               ├── belongsTo → Category
│               └── type: income|expense
└── hasMany → Report

Category
└── hasMany → Transaction

Transaction
├── belongsTo → TelegramUser
└── belongsTo → Category

Report
└── belongsTo → TelegramUser
```

---

## 🎯 Fitur Detail

### User State Management
TelegramUser.state digunakan untuk track state user dalam flow:
```json
{
  "action": "add_income|add_expense",
  "step": 1|2,
  "category_id": 1
}
```

Contoh flow dengan state:
1. **Step 1**: User memilih aksi (add income/expense)
   - state: {action: 'add_income', step: 1}

2. **Step 2**: User memilih kategori
   - state: {action: 'add_income', step: 2, category_id: 1}

3. **Step 3**: User input jumlah → transaksi tercatat → state cleared

### Report Generation
Setiap kali user request report:
1. Query semua transactions dalam periode
2. Group by kategori
3. Calculate totals
4. Save ke table reports (untuk audit trail)
5. Send ke user

---

## 🧪 Testing Manual

### 1. Test Webhook
```bash
curl -X POST http://localhost:8000/api/telegram/webhook \
  -H "X-Telegram-Bot-API-Secret-Token: YOUR_SECRET" \
  -H "Content-Type: application/json" \
  -d '{
    "message": {
      "chat": {"id": 123456},
      "from": {"id": 123456, "first_name": "Test"},
      "text": "/start"
    }
  }'
```

### 2. Test dengan Artisan Tinker
```bash
php artisan tinker

# List semua users
App\Models\TelegramUser::all();

# Get user dengan ID
App\Models\TelegramUser::find(1);

# List kategori
App\Models\Category::all();

# Get transaksi user
App\Models\TelegramUser::find(1)->transactions;

# Get laporan
App\Models\Report::where('telegram_user_id', 1)->get();
```

---

## 📊 Database Queries Penting

### Get user summary
```php
$user = TelegramUser::with([
    'transactions',
    'reports'
])->find($userId);
```

### Get transactions dengan category
```php
$transactions = Transaction::with('category')
    ->where('telegram_user_id', $userId)
    ->orderBy('transaction_date', 'desc')
    ->get();
```

### Get monthly report data
```php
$income = Transaction::where([
    ['telegram_user_id', $userId],
    ['type', 'income'],
    ['transaction_date', '>=', $start],
    ['transaction_date', '<=', $end]
])->sum('amount');

$expense = Transaction::where([
    ['telegram_user_id', $userId],
    ['type', 'expense'],
    ['transaction_date', '>=', $start],
    ['transaction_date', '<=', $end]
])->sum('amount');
```

---

## 🔐 Security Implementation

### 1. Webhook Verification
```php
// TelegramWebhookController.php
$token = config('services.telegram.webhook_token');
if ($token && $request->header('X-Telegram-Bot-API-Secret-Token') !== $token) {
    return response('Unauthorized', 401);
}
```

### 2. Environment Variables
Semua credential disimpan di `.env`:
- TELEGRAM_BOT_TOKEN
- TELEGRAM_WEBHOOK_TOKEN
- DB credentials

### 3. Input Validation
- Numeric check untuk amount: `is_numeric($input)`
- State validation dalam flow

---

## 🚀 Deployment Checklist

- [ ] Update `.env` dengan bot token baru
- [ ] Set proper `APP_URL`
- [ ] Set `APP_ENV=production`
- [ ] Run: `php artisan config:cache`
- [ ] Run: `php artisan route:cache`
- [ ] Setup SSL/HTTPS
- [ ] Setup webhook: `php artisan telegram:setup-webhook`
- [ ] Monitor logs: `php artisan pail`

---

## 📈 Enhancement Ideas

Fitur yang bisa ditambahkan di masa depan:
1. **Budget Planning** - Set budget limit per kategori
2. **Recurring Transactions** - Otomatis add transaksi bulanan
3. **Export Data** - Export laporan ke CSV/PDF
4. **Notifications** - Alert ketika budget limit tercapai
5. **Multiple Currencies** - Support multi currency
6. **Shared Budget** - Family/group budget tracking
7. **Prediction** - Forecast spending based on history
8. **Analytics Dashboard** - Web UI untuk analytics

---

**Dokumentasi lengkap siap untuk digunakan! 🎉**
