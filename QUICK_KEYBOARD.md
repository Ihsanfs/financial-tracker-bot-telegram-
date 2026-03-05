# 🎮 Quick Button Keyboard - Fitur Baru

## 📋 Apa Itu Quick Button Keyboard?

Quick Button Keyboard adalah fitur yang menampilkan tombol cepat di bawah input Telegram, memudahkan user untuk memilih nilai dengan cepat tanpa perlu mengetik angka secara manual.

**Tampilan:**
```
Pilih atau ketik jumlah:

[💲 10K]  [💲 50K]   [💲 100K]
[💲 500K] [💲 1M]    [💲 5M]
[🔄 Custom] [❌ Cancel]
```

---

## 🎯 Fitur Quick Button

### Quick Amount Buttons

User dapat memilih jumlah dengan cepat:
- **💲 10K** → 10,000
- **💲 50K** → 50,000
- **💲 100K** → 100,000
- **💲 500K** → 500,000
- **💲 1M** → 1,000,000
- **💲 5M** → 5,000,000

### Custom Input
- User bisa tetap mengetik jumlah custom
- Contoh: `2500000` atau `75000`
- Bot akan otomatis parse angka tersebut

---

## 📱 Flow Penggunaan

### Step 1: Klik Income/Expense Button
```
User: Click "💰 Pemasukan"
Bot: Tampilkan kategori dengan inline buttons
```

### Step 2: Pilih Kategori
```
User: Click "💼 Gaji"
Bot: Menampilkan quick amount keyboard
```

**Output:**
```
💰 Masukkan jumlah pemasukan

Pilih dari quick buttons atau ketik jumlah:
Contoh: 1000000 atau klik 1M

[💲 10K]  [💲 50K]   [💲 100K]
[💲 500K] [💲 1M]    [💲 5M]
[🔄 Custom] [❌ Cancel]
```

### Step 3a: Klik Quick Button
```
User: Click "💲 1M"
Bot: Simpan transaksi dengan amount 1,000,000
Bot: ✅ Pemasukan berhasil dicatat! (+IDR 1,000,000)
```

### Step 3b: Ketik Custom Amount
```
User: Type "2500000"
Bot: Simpan transaksi dengan amount 2,500,000
Bot: ✅ Pemasukan berhasil dicatat! (+IDR 2,500,000)
```

---

## 🔧 Technical Implementation

### showQuickKeyboard Function

```php
public function showQuickKeyboard(int $chatId, string $type = 'main'): void
{
    $keyboard = match ($type) {
        'quick_amount' => [
            ['💲 10K', '💲 50K', '💲 100K'],
            ['💲 500K', '💲 1M', '💲 5M'],
            ['🔄 Custom', '❌ Cancel']
        ],
        // ... other types
    };

    $replyMarkup = [
        'keyboard' => $keyboard,
        'resize_keyboard' => true,
        'one_time_keyboard' => false,
        'input_field_placeholder' => 'Masukkan jumlah atau pilih quick button'
    ];

    $this->sendMessage($chatId, 'Pilih atau ketik jumlah:', ['reply_markup' => $replyMarkup]);
}
```

### parseQuickAmount Function

```php
protected function parseQuickAmount(string $input): ?float
{
    $input = trim($input);

    // Quick amount mapping
    $quickAmounts = [
        '💲 10K' => 10000,
        '10K' => 10000,
        '💲 50K' => 50000,
        // ... etc
    ];

    // Check if input is quick amount button
    if (isset($quickAmounts[$input])) {
        return $quickAmounts[$input];
    }

    // Check if it's numeric (custom amount)
    if (is_numeric($input) && $input > 0) {
        return (float)$input;
    }

    // Invalid input
    return null;
}
```

---

## 🎮 Keyboard Types

### 1. Main Menu Keyboard
```
[💰 Income]   [💸 Expense]
[📊 Report]   [📋 History]
[⚙️ Manage]   [❓ Help]
```

### 2. Quick Amount Keyboard
```
[💲 10K]   [💲 50K]   [💲 100K]
[💲 500K]  [💲 1M]    [💲 5M]
[🔄 Custom] [❌ Cancel]
```

### 3. Category Quick Keyboard
```
[💼 Gaji]  [🎁 Bonus]  [💻 Freelance]
[📈 Investasi] [🎉 Hadiah]
[🍔 Makan] [🚗 Transport]
[🏠 Rumah] [💡 Utilitas]
```

### 4. Quick Actions Keyboard
```
[➕ Tambah]    [📊 Laporan]
[📋 Riwayat]   [🏠 Menu Utama]
[❌ Batal]
```

---

## 💡 Keuntungan

### Untuk User
✅ **Lebih Cepat** - Hanya klik button, tidak perlu mengetik angka
✅ **Lebih Mudah** - Interface yang intuitif dan visual
✅ **Mobile-Friendly** - Tombol besar mudah diklik di HP
✅ **Flexible** - Bisa custom amount jika perlu

### Untuk Developer
✅ **Easy Maintenance** - Centralized quick amounts di parseQuickAmount()
✅ **Extensible** - Mudah tambah button baru
✅ **Type Safe** - Validasi built-in dalam parseQuickAmount()

---

## 📊 Contoh Flow Lengkap

```
/start
  ↓
Menu dengan inline buttons
  ↓
User: Click "💰 Pemasukan"
  ↓
Kategori dengan inline buttons
  ↓
User: Click "💼 Gaji"
  ↓
Quick amount keyboard muncul:
┌──────────────────────────────────┐
│ Pilih atau ketik jumlah:          │
│                                   │
│ [💲 10K]  [💲 50K]  [💲 100K]   │
│ [💲 500K] [💲 1M]   [💲 5M]     │
│ [🔄 Custom] [❌ Cancel]           │
└──────────────────────────────────┘
  ↓
User: Click "💲 1M" atau Type "2500000"
  ↓
✅ Pemasukan berhasil dicatat! (+IDR 1,000,000)
  ↓
Quick actions buttons
```

---

## 🔄 Menambah Quick Amount Baru

Untuk menambah quick amount baru, edit `parseQuickAmount()`:

```php
$quickAmounts = [
    '💲 10K' => 10000,
    '10K' => 10000,
    '💲 50K' => 50000,
    '50K' => 50000,
    '💲 100K' => 100000,  // Add here
    '100K' => 100000,     // Add here
    // ... existing
];
```

Dan tambah ke keyboard di `showQuickKeyboard()`:

```php
'quick_amount' => [
    ['💲 10K', '💲 50K', '💲 100K'],  // Add here
    ['💲 500K', '💲 1M', '💲 5M'],
    ['🔄 Custom', '❌ Cancel']
]
```

---

## 🎯 Best Practices

1. **Keep it Simple** - Jangan terlalu banyak buttons
2. **Order by Frequency** - Letakkan yang paling sering dipakai di depan
3. **Clear Labels** - Gunakan icon + text untuk clarity
4. **Fallback** - Selalu sediakan custom input option
5. **Mobile First** - Pastikan tombol cukup besar untuk diklik

---

## 📝 Supported Inputs

Bot akan accept:
```
✅ "1M"        → 1,000,000
✅ "💲 1M"     → 1,000,000
✅ "1000000"   → 1,000,000
✅ "2500000"   → 2,500,000

❌ "abc"       → Invalid
❌ "-1000"     → Invalid (negative)
❌ "0"         → Invalid (zero)
```

---

## 🚀 Future Enhancements

Fitur yang bisa ditambahkan:
- [ ] Save frequent amounts untuk quick access
- [ ] Customizable quick amounts per user
- [ ] Currency conversion untuk quick amounts
- [ ] Quick categories dengan inline buttons
- [ ] Smart amount suggestions based on history

---

**Quick Button Keyboard membuat bot lebih user-friendly dan efficient! 🎮**
