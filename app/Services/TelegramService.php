<?php

namespace App\Services;

use App\Models\TelegramUser;
use App\Models\Transaction;
use App\Models\Category;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class TelegramService
{
    protected string $botToken;
    protected string $baseUrl = 'https://api.telegram.org/bot';

    public function __construct()
    {
        $this->botToken = config('services.telegram.bot_token');
    }

    /**
     * Kirim pesan ke user Telegram
     */
    public function sendMessage(int $chatId, string $text, array $replyMarkup = null): void
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if ($replyMarkup) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        Http::post("{$this->baseUrl}{$this->botToken}/sendMessage", $payload);
    }

    /**
     * Edit reply markup (keyboard) pesan yang sudah ada
     */
    public function editMessageReplyMarkup(int $chatId, int $messageId, array $replyMarkup): void
    {
        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'reply_markup' => json_encode($replyMarkup),
        ];

        Http::post("{$this->baseUrl}{$this->botToken}/editMessageReplyMarkup", $payload);
    }

    /**
     * Kirim foto ke user Telegram
     */
    public function sendPhoto(int $chatId, string $photoPath, string $caption = '', array $replyMarkup = null): void
    {
        $payload = [
            'chat_id' => $chatId,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ];

        if ($replyMarkup) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        $fullPath = Storage::disk('public')->path($photoPath);

        Http::attach('photo', file_get_contents($fullPath), basename($fullPath))
            ->post("{$this->baseUrl}{$this->botToken}/sendPhoto", $payload);
    }

    /**
     * Daftarkan list perintah ke tombol 'Menu' Telegram (Samping input chat)
     */
    public function setBotCommands(): void
    {
        $payload = [
            'commands' => json_encode([
                ['command' => 'start', 'description' => '🏠 Menu Utama'],
                ['command' => 'income', 'description' => '💰 Pemasukan'],
                ['command' => 'expense', 'description' => '💸 Pengeluaran'],
                ['command' => 'report', 'description' => '📊 Laporan'],
                ['command' => 'history', 'description' => '📋 Riwayat'],
                ['command' => 'manage', 'description' => '⚙️ Kelola'],
                ['command' => 'help', 'description' => '❓ Bantuan'],
            ])
        ];

        Http::post("{$this->baseUrl}{$this->botToken}/setMyCommands", $payload);
    }

    /**
     * Tampilkan quick button keyboard untuk input
     */
    public function showQuickKeyboard(int $chatId, string $type = 'main', ?string $message = null): void
    {
        $keyboard = match ($type) {
            'main' => [
                ['💰 Pemasukan', '💸 Pengeluaran'],
                ['📊 Laporan', '📋 Riwayat'],
                ['⚙️ Kelola', '❓ Bantuan']
            ],
            'quick_amount' => [
                ['💲 10K', '💲 50K', '💲 100K'],
                ['💲 500K', '💲 1M', '💲 5M'],
                ['🔄 Custom', '❌ Cancel', '🏠 Menu Utama']
            ],
            'category_quick' => [
                ['💼 Gaji', '🎁 Bonus', '💻 Freelance'],
                ['📈 Investasi', '🎉 Hadiah'],
                ['🍔 Makan', '🚗 Transport'],
                ['🏠 Menu Utama', '❌ Cancel']
            ],
            'actions' => [
                ['➕ Tambah', '📊 Laporan'],
                ['📋 Riwayat', '🏠 Menu Utama'],
                ['❌ Batal']
            ],
            default => [
                ['💰 Income', '💸 Expense'],
                ['🏠 Menu Utama']
            ]
        };

        $replyMarkup = [
            'keyboard' => $keyboard,
            'resize_keyboard' => true,
            'one_time_keyboard' => false,
            'input_field_placeholder' => match($type) {
                'quick_amount' => 'Ketik jumlah uang...',
                'category_quick' => 'Pilih kategori...',
                default => 'Pilih menu...'
            }
        ];

        $text = $message ?? match ($type) {
            'main' => '📱 Keyboard Menu Aktif',
            'quick_amount' => '💰 Pilih atau ketik jumlah:',
            'category_quick' => '📂 Pilih kategori:',
            default => 'Silakan pilih:'
        };

        $this->sendMessage(
            $chatId,
            $text,
            ['reply_markup' => $replyMarkup]
        );
    }

    /**
     * Kirim alert/notification
     */
    public function sendAlert(int $chatId, string $message, string $type = 'success'): void
    {
        $icon = match ($type) {
            'success' => '✅',
            'error' => '❌',
            'warning' => '⚠️',
            'info' => 'ℹ️',
            default => '📌'
        };

        $this->sendMessage($chatId, "$icon <b>$message</b>");
    }

    /**
     * Handle webhook dari Telegram
     */
    public function handleUpdate(array $update): void
    {
        // Jika ada message
        if (isset($update['message'])) {
            $this->handleMessage($update['message']);
        }
        // Jika ada callback query (button click)
        elseif (isset($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
        }
    }

    /**
     * Handle message dari user
     */
    protected function handleMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $from = $message['from'];

        // Cari atau buat user Telegram
        $isFirstUser = TelegramUser::count() === 0;
        
        $telegramUser = TelegramUser::firstOrCreate(
            ['telegram_id' => $from['id']],
            [
                'first_name' => $from['first_name'] ?? '',
                'last_name' => $from['last_name'] ?? '',
                'username' => $from['username'] ?? null,
                'is_approved' => $isFirstUser, // User pertama otomatis approved
                'role' => $isFirstUser ? 'superadmin' : 'user', // User pertama otomatis superadmin
            ]
        );

        // Check permission
        if (!$telegramUser->is_approved) {
            $this->sendUnauthorizedMessage($chatId);
            return;
        }

        if (!$telegramUser->is_active) {
            $this->sendDeactivatedMessage($chatId);
            return;
        }

        $state = $telegramUser->state ?? [];

        // Jika user mengirim foto saat step upload bukti atau ganti foto
        if (isset($message['photo']) && isset($state['action']) && 
            ( (in_array($state['action'], ['add_income', 'add_expense']) && ($state['step'] ?? 0) == 4) || $state['action'] === 'replace_photo' )
        ) {
            $this->processPhotoUpload($chatId, $telegramUser, $message['photo'], $state);
            return;
        }

        $text = $message['text'] ?? '';

        // Parsing command dan response
        if (str_starts_with($text, '/')) {
            $this->handleCommand($chatId, $telegramUser, $text);
        } else {
            $this->handleInput($chatId, $telegramUser, $text);
        }
    }

    /**
     * Handle command dari user
     */
    protected function handleCommand(int $chatId, TelegramUser $telegramUser, string $command): void
    {
        $command = trim($command);

        match ($command) {
            '/start' => $this->sendStartMenu($chatId, $telegramUser),
            '/income' => $this->startAddIncomeFlow($chatId, $telegramUser),
            '/expense' => $this->startAddExpenseFlow($chatId, $telegramUser),
            '/report' => $this->showReportMenu($chatId, $telegramUser),
            '/history' => $this->showHistory($chatId, $telegramUser),
            '/help' => $this->sendHelp($chatId),
            '/list' => $this->listTransactions($chatId, $telegramUser),
            '/manage' => $this->showManageMenu($chatId, $telegramUser),
            default => $this->sendMessage($chatId, '❌ Perintah tidak dikenali. Ketik /help untuk bantuan.')
        };
    }

    /**
     * Handle input dari user (non-command)
     */
    protected function handleInput(int $chatId, TelegramUser $telegramUser, string $input): void
    {
        $state = $telegramUser->state ?? [];

        // Cek jika input adalah menu navigasi utama dari reply keyboard
        if ($input === '🏠 Menu Utama' || $input === '❌ Cancel' || $input === '❌ Batal') {
            $telegramUser->update(['state' => null]);
            $this->sendStartMenu($chatId, $telegramUser);
            return;
        }

        // Cek input menu utama lainnya (Jika user sedang tidak dalam state transaksi)
        if (!isset($state['action'])) {
            match ($input) {
                '💰 Pemasukan' => $this->startAddIncomeFlow($chatId, $telegramUser),
                '💸 Pengeluaran' => $this->startAddExpenseFlow($chatId, $telegramUser),
                '📊 Laporan' => $this->showReportMenu($chatId, $telegramUser),
                '📋 Riwayat' => $this->showHistory($chatId, $telegramUser),
                '⚙️ Kelola' => $this->showManageMenu($chatId, $telegramUser),
                '❓ Bantuan' => $this->sendHelp($chatId),
                default => $this->sendMessage($chatId, '⚠️ Silakan gunakan menu atau ketik /start untuk memulai.')
            };
            return;
        }

        match ($state['action'] ?? '') {
            'add_income' => $this->processAddIncome($chatId, $telegramUser, $input, $state),
            'add_expense' => $this->processAddExpense($chatId, $telegramUser, $input, $state),
            'delete_transaction' => $this->processDeleteTransaction($chatId, $telegramUser, $input, $state),
            'search_transaction' => $this->processSearchTransaction($chatId, $telegramUser, $input, $state),
            'edit_transaction' => $this->processEditTransaction($chatId, $telegramUser, $input, $state),
            'report_custom' => $this->processCustomReport($chatId, $telegramUser, $input, $state),
            'add_category' => $this->processAddCategory($chatId, $telegramUser, $input, $state),
            'add_income_date' => $this->handleTransactionDate($chatId, $telegramUser, $input, $state),
            'add_expense_date' => $this->handleTransactionDate($chatId, $telegramUser, $input, $state),
            default => $this->sendMessage($chatId, 'Aksi tidak dikenali, silahkan gunakan menu /start atau /manage untuk memulai navigasi yang benar.')
        };
    }

    protected function sendStartMenu(int $chatId, TelegramUser $telegramUser): void
    {
        $text = "👋 <b>Selamat datang di Financial Tracker By Ichsan</b>\n\n";
        $text .= "Gunakan menu di bawah untuk mengelola keuangan Anda:\n";
        $text .= "📝 Catat Pemasukan/Pengeluaran\n";
        $text .= "🖼️ Lengkap dengan Bukti Foto\n";
        $text .= "📊 Lihat Laporan\n";
        $text .= "📋 Kelola Data\n\n";

        if ($telegramUser->hasFullAccessPermission()) {
            $mode = $telegramUser->view_mode === 'all' ? "🌐 Gabungan Tim" : "👤 Data Pribadi";
            $text .= "👁️ <b>Mode Tampilan:</b> {$mode}\n";
        }

        $keyboard = [
            [
                ['text' => '💰 Pemasukan', 'callback_data' => 'add_income'],
                ['text' => '💸 Pengeluaran', 'callback_data' => 'add_expense']
            ],
            [
                ['text' => '📊 Laporan', 'callback_data' => 'show_report'],
                ['text' => '📋 Riwayat', 'callback_data' => 'show_history']
            ],
            [
                ['text' => '⚙️ Kelola', 'callback_data' => 'manage_menu'],
                ['text' => '❓ Bantuan', 'callback_data' => 'help']
            ]
        ];

        // Tambahkan tombol Manajemen User khusus SuperAdmin di Menu Utama
        if ($telegramUser->isSuperAdmin()) {
            $pendingCount = TelegramUser::where('is_approved', false)->count();
            $label = $pendingCount > 0 ? "👥 User ({$pendingCount} Pending)" : "👥 Manajemen User";
            $keyboard[] = [['text' => $label, 'callback_data' => 'manage_users']];
        }

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
        $this->showQuickKeyboard($chatId, 'main', 'Klik menu di bawah untuk akses cepat:');
        $this->setBotCommands();
    }

    protected function startAddIncomeFlow(int $chatId, TelegramUser $telegramUser): void
    {
        $telegramUser->update(['state' => ['action' => 'add_income', 'step' => 1]]);
        $text = "💰 <b>TAMBAH PEMASUKAN</b>\n\nSilakan pilih kategori:";
        
        $categories = Category::where('type', 'income')
            ->where(function($query) use ($telegramUser) {
                $query->whereNull('telegram_user_id')
                      ->orWhere('telegram_user_id', $telegramUser->id);
            })->get();

        if ($categories->isEmpty()) {
            $this->sendMessage($chatId, "⚠️ Belum ada kategori pemasukan. Silakan hubungi admin atau tambahkan kategori di menu Kelola.");
            $this->sendStartMenu($chatId, $telegramUser);
            return;
        }

        $keyboard = [];
        foreach ($categories as $category) {
            $keyboard[] = [['text' => "{$category->icon} {$category->name}", 'callback_data' => "income_cat_{$category->id}"]];
        }
        $keyboard[] = [['text' => '❌ Batal', 'callback_data' => 'cancel']];
        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function startAddExpenseFlow(int $chatId, TelegramUser $telegramUser): void
    {
        $telegramUser->update(['state' => ['action' => 'add_expense', 'step' => 1]]);
        $text = "💸 <b>TAMBAH PENGELUARAN</b>\n\nSilakan pilih kategori:";

        $categories = Category::where('type', 'expense')
            ->where(function($query) use ($telegramUser) {
                $query->whereNull('telegram_user_id')
                      ->orWhere('telegram_user_id', $telegramUser->id);
            })->get();

        if ($categories->isEmpty()) {
            $this->sendMessage($chatId, "⚠️ Belum ada kategori pengeluaran. Silakan hubungi admin atau tambahkan kategori di menu Kelola.");
            $this->sendStartMenu($chatId, $telegramUser);
            return;
        }

        $keyboard = [];
        foreach ($categories as $category) {
            $keyboard[] = [['text' => "{$category->icon} {$category->name}", 'callback_data' => "expense_cat_{$category->id}"]];
        }
        $keyboard[] = [['text' => '❌ Batal', 'callback_data' => 'cancel']];
        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function showManageMenu(int $chatId, TelegramUser $telegramUser): void
    {
        $text = "⚙️ <b>Menu Manajemen Data</b>\n\n";
        $text .= "Pilih aksi yang ingin dilakukan:\n";

        $keyboard = [
            [['text' => '📋 Lihat Semua Data', 'callback_data' => 'list_all']],
            [['text' => '🔍 Cari Transaksi', 'callback_data' => 'search_trans']],
            [['text' => '✏️ Edit Transaksi', 'callback_data' => 'edit_trans']],
            [['text' => '🗑️ Hapus Transaksi', 'callback_data' => 'delete_trans']],
            [['text' => '📊 Kategori', 'callback_data' => 'manage_cat']],
        ];

        if ($telegramUser->isSuperAdmin()) {
            $keyboard[] = [['text' => '👥 Kelola User', 'callback_data' => 'manage_users']];
        }

        $keyboard[] = [['text' => '◀️ Kembali', 'callback_data' => 'back_start']];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function selectIncomeCategory(int $chatId, TelegramUser $telegramUser, int $categoryId): void
    {
        $telegramUser->update(['state' => ['action' => 'add_income', 'step' => 2, 'category_id' => $categoryId]]);

        $text = "💰 <b>Masukkan JUMLAH pemasukan</b>\n\n";
        $text .= "Pilih nominal atau ketik angka (misal: 100000):";

        $this->showQuickKeyboard($chatId, 'quick_amount', $text);
    }

    protected function selectExpenseCategory(int $chatId, TelegramUser $telegramUser, int $categoryId): void
    {
        $telegramUser->update(['state' => ['action' => 'add_expense', 'step' => 2, 'category_id' => $categoryId]]);

        $text = "💸 <b>Masukkan JUMLAH pengeluaran</b>\n\n";
        $text .= "Pilih nominal atau ketik angka (misal: 50000):";

        $this->showQuickKeyboard($chatId, 'quick_amount', $text);
    }

    protected function processAddIncome(int $chatId, TelegramUser $telegramUser, string $input, array $state): void
    {
        $step = $state['step'] ?? 1;

        if ($step == 2) {
            $amount = $this->parseQuickAmount($input);
            if ($amount === null) {
                $this->sendAlert($chatId, 'Jumlah harus berupa angka positif!', 'error');
                return;
            }

            $telegramUser->update(['state' => [
                'action' => 'add_income',
                'step' => 3,
                'category_id' => $state['category_id'],
                'amount' => $amount
            ]]);

            $text = "📝 <b>DESKRIPSI</b>\n\nApakah Anda ingin menambahkan deskripsi untuk pemasukan ini?";
            $keyboard = [
                [['text' => '✅ Iya, Tulis Deskripsi', 'callback_data' => 'desc_confirm_yes']],
                [['text' => '❌ Tidak, Lanjut', 'callback_data' => 'desc_confirm_no']]
            ];
            $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
        } elseif ($step == 3) {
            $description = $input;
            $telegramUser->update(['state' => array_merge($state, ['step' => 4, 'description' => $description])]);

            $text = "📷 <b>BUKTI TRANSAKSI</b>\n\nApakah Anda memiliki foto bukti pemasukan?";
            $keyboard = [
                [['text' => '✅ Iya, Kirim Foto', 'callback_data' => 'upload_photo_yes']],
                [['text' => '❌ Tidak, Lanjut', 'callback_data' => 'upload_photo_no']]
            ];
            $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
        }
    }

    protected function processAddExpense(int $chatId, TelegramUser $telegramUser, string $input, array $state): void
    {
        $step = $state['step'] ?? 1;

        if ($step == 2) {
            $amount = $this->parseQuickAmount($input);
            if ($amount === null) {
                $this->sendAlert($chatId, 'Jumlah harus berupa angka positif!', 'error');
                return;
            }

            $telegramUser->update(['state' => [
                'action' => 'add_expense',
                'step' => 3,
                'category_id' => $state['category_id'],
                'amount' => $amount
            ]]);

            $text = "📝 <b>DESKRIPSI</b>\n\nApakah Anda ingin menambahkan deskripsi untuk pengeluaran ini?\n\ncontoh : beli bakso, nasi padang, nasi goreng, minuman, dll\n\n";
            $keyboard = [
                [['text' => '✅ Iya, Tulis Deskripsi', 'callback_data' => 'desc_confirm_yes']],
                [['text' => '❌ Tidak, Lanjut', 'callback_data' => 'desc_confirm_no']]
            ];
            $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
        } elseif ($step == 3) {
            $description = $input;
            $telegramUser->update(['state' => array_merge($state, ['step' => 4, 'description' => $description])]);

            $text = "📷 <b>BUKTI TRANSAKSI</b>\n\nApakah Anda memiliki foto bukti pengeluaran?";
            $keyboard = [
                [['text' => '✅ Iya, Kirim Foto', 'callback_data' => 'upload_photo_yes']],
                [['text' => '❌ Tidak, Lanjut', 'callback_data' => 'upload_photo_no']]
            ];
            $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
        }
    }

    protected function skipDescription(int $chatId, TelegramUser $telegramUser, array $state): void
    {
        $state['description'] = '';
        $state['step'] = 4;
        $telegramUser->update(['state' => $state]);

        $text = "📷 <b>BUKTI TRANSAKSI</b>\n\nApakah Anda memiliki foto bukti " . ($state['action'] === 'add_income' ? 'pemasukan' : 'pengeluaran') . "?";
        $keyboard = [
            [['text' => '✅ Iya, Kirim Foto', 'callback_data' => 'upload_photo_yes']],
            [['text' => '❌ Tidak, Lanjut', 'callback_data' => 'upload_photo_no']]
        ];
        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function askTransactionDate(int $chatId, TelegramUser $telegramUser, array $state): void
    {
        $state['action'] = $state['action'] . '_date';
        $state['step'] = 5;
        $telegramUser->update(['state' => $state]);

        $text = "🗓️ <b>TANGGAL TRANSAKSI</b>\n\nKapan transaksi ini dilakukan?";
        $keyboard = [
            [['text' => '📅 Hari Ini (' . now()->format('d/m/Y') . ')', 'callback_data' => 'date_today']],
            [['text' => '🗓️ Pilih Tanggal Lain (Ketik)', 'callback_data' => 'date_custom']]
        ];
        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function handleTransactionDate(int $chatId, TelegramUser $telegramUser, string $input, array $state): void
    {
        try {
            $date = Carbon::createFromFormat('d/m/Y', $input)->toDateString();
            $this->finalizeTransaction($chatId, $telegramUser, array_merge($state, ['transaction_date' => $date]));
        } catch (\Exception $e) {
            $this->sendMessage($chatId, "⚠️ Format tanggal salah! Gunakan DD/MM/YYYY (Contoh: 05/03/2026):");
        }
    }

    protected function processPhotoUpload(int $chatId, TelegramUser $telegramUser, array $photo, array $state): void
    {
        // Ambil foto kualitas tertinggi (biasanya elemen terakhir)
        $fileId = end($photo)['file_id'];
        
        // Dapatkan file path dari Telegram API
        $response = Http::get("{$this->baseUrl}{$this->botToken}/getFile", ['file_id' => $fileId]);
        $filePath = $response->json('result.file_path');
        
        // Download file
        $fileUrl = "https://api.telegram.org/file/bot{$this->botToken}/{$filePath}";
        $fileContents = file_get_contents($fileUrl);
        
        // Simpan ke storage local
        $fileName = 'transactions/' . time() . '_' . $fileId . '.jpg';
        Storage::disk('public')->put($fileName, $fileContents);
        
        if (($state['action'] ?? '') === 'replace_photo') {
            $transaction = Transaction::find($state['transaction_id']);
            if ($transaction) {
                // Hapus foto lama jika ada
                if ($transaction->photo_path) {
                    Storage::disk('public')->delete($transaction->photo_path);
                }
                $transaction->update(['photo_path' => $fileName]);
                $this->sendAlert($chatId, "Foto bukti berhasil diperbarui untuk transaksi #{$transaction->id}!", 'success');
            }
            $telegramUser->update(['state' => null]);
            $this->showManageMenu($chatId, $telegramUser);
            return;
        }

        $state['photo_path'] = $fileName;
        $this->askTransactionDate($chatId, $telegramUser, $state);
    }

    protected function finalizeTransaction(int $chatId, TelegramUser $telegramUser, array $state): void
    {
        try {
            $transactionDate = $state['transaction_date'] ?? now()->toDateString();
            
            // Cek apakah ini pemasukan atau pengeluaran (berdasarkan prefix action)
            $type = str_starts_with($state['action'] ?? '', 'add_income') ? 'income' : 'expense';

            $transaction = Transaction::create([
                'telegram_user_id' => $telegramUser->id,
                'category_id' => $state['category_id'],
                'type' => $type,
                'amount' => $state['amount'],
                'description' => $state['description'] ?? '',
                'photo_path' => $state['photo_path'] ?? null,
                'transaction_date' => $transactionDate
            ]);

            $category = Category::find($state['category_id']);
            $telegramUser->update(['state' => null]);

            $typeLabel = $transaction->type === 'income' ? '📥 Pemasukan' : '📤 Pengeluaran';
            $successMsg = "<b>✅ BERHASIL DICATAT</b>\n\n";
            $successMsg .= " Jenis: {$typeLabel}\n";
            $successMsg .= "📦 Kategori: {$category->icon} {$category->name}\n";
            $successMsg .= "💰 Total: {$telegramUser->currency} " . number_format($transaction->amount, 0) . "\n";
            $successMsg .= "📝 Keterangan: " . ($transaction->description ?: '-') . "\n";
            $successMsg .= "📷 Bukti: " . ($transaction->photo_path ? 'Ada' : 'Tidak ada' ) . "\n";
            $successMsg .= "📅 Tanggal: " . Carbon::parse($transactionDate)->format('d/m/Y');

            $this->sendMessage($chatId, $successMsg);
            $this->showQuickActions($chatId, $telegramUser);
        } catch (\Exception $e) {
            $this->sendAlert($chatId, "Gagal menyimpan: " . $e->getMessage(), 'error');
            $this->sendStartMenu($chatId, $telegramUser);
        }
    }

    protected function showQuickActions(int $chatId, TelegramUser $telegramUser): void
    {
        $keyboard = [
            [
                ['text' => '➕ Tambah Lagi', 'callback_data' => 'add_more'],
                ['text' => '📊 Lihat Laporan', 'callback_data' => 'show_report']
            ],
            [
                ['text' => '📋 Riwayat', 'callback_data' => 'show_history'],
                ['text' => '🏠 Menu Utama', 'callback_data' => 'back_start']
            ]
        ];

        $this->sendMessage($chatId, "Apa yang ingin Anda lakukan selanjutnya?", ['inline_keyboard' => $keyboard]);
    }

    protected function showReportMenu(int $chatId, TelegramUser $telegramUser): void
    {
        $text = "📊 <b>Menu Laporan Keuangan</b>\n\n";
        $text .= "Pilih periode laporan yang ingin dilihat:";

        $keyboard = [
            [
                ['text' => '📅 Hari Ini', 'callback_data' => 'report_today'],
                ['text' => '📅 Minggu Ini', 'callback_data' => 'report_week']
            ],
            [['text' => '📅 Bulan Ini', 'callback_data' => 'report_month']],
            [['text' => '🗓️ Rentang Tanggal', 'callback_data' => 'report_custom']],
        ];

        if ($telegramUser->hasFullAccessPermission()) {
            if ($telegramUser->view_mode === 'all') {
                $keyboard[] = [['text' => '👤 Switch ke Data Pribadi', 'callback_data' => 'toggle_view_personal']];
            } else {
                $keyboard[] = [['text' => '🌐 Switch ke Gabungan Tim', 'callback_data' => 'toggle_view_all']];
            }
        } elseif (!$telegramUser->has_full_access) {
            $keyboard[] = [['text' => '🔓 Request Full Access (All Users)', 'callback_data' => 'request_full_access']];
        }

        $keyboard[] = [['text' => '🏠 Menu Utama', 'callback_data' => 'back_start']];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function showHistory(int $chatId, TelegramUser $telegramUser): void
    {
        $query = Transaction::with(['category', 'telegramUser'])
            ->orderBy('created_at', 'desc')
            ->limit(10);

        if (!$telegramUser->canSeeAllTransactions()) {
            $query->where('telegram_user_id', $telegramUser->id);
        }

        $transactions = $query->get();

        if ($transactions->isEmpty()) {
            $this->sendMessage($chatId, "📌 Belum ada riwayat transaksi.");
            return;
        }

        $accessLabel = $telegramUser->canSeeAllTransactions() ? " (🌐 ALL DATA)" : "";
        $text = "📋 <b>Riwayat 10 Transaksi Terakhir{$accessLabel}</b>\n\n";
        $this->sendMessage($chatId, $text);

        foreach ($transactions as $idx => $t) {
            $typeIcon = $t->type === 'income' ? '📥' : '📤';
            $userBy = $telegramUser->canSeeAllTransactions() ? " [By: " . ($t->telegramUser->first_name ?: 'User') . "]" : "";
            
            $text = ($idx + 1) . ". <b>{$t->category->icon} {$t->category->name}</b>{$userBy}\n";
            $text .= "   {$typeIcon} " . number_format($t->amount, 0) . " | " . ($t->description ?: '-') . "\n";
            $text .= "   📅 " . $t->transaction_date->format('d/m/Y') . "\n";
            
            $keyboard = null;
            if ($t->photo_path) {
                $keyboard = [
                    'inline_keyboard' => [
                        [['text' => '🖼️ Lihat Bukti Foto', 'callback_data' => "view_photo_{$t->id}"]]
                    ]
                ];
            }
            
            $this->sendMessage($chatId, $text, $keyboard);
        }
    }

    protected function listTransactionsForAction(int $chatId, TelegramUser $telegramUser, string $actionType): void
    {
        $transactions = $telegramUser->transactions()
            ->with('category')
            ->orderBy('created_at', 'desc')
            ->limit(8)
            ->get();

        if ($transactions->isEmpty()) {
            $this->sendMessage($chatId, "📌 Tidak ada data untuk di{$actionType}.");
            return;
        }

        $text = "Pilih data yang ingin Anda " . ($actionType === 'edit' ? 'edit' : 'hapus') . ":\n";
        $keyboard = [];

        foreach ($transactions as $t) {
            $label = ($t->type === 'income' ? '📥' : '📤') . " " . number_format($t->amount, 0) . " (" . $t->category->name . ")";
            $callback = ($actionType === 'edit' ? 'exec_edit_' : 'exec_del_') . $t->id;
            $keyboard[] = [['text' => $label, 'callback_data' => $callback]];
        }

        $keyboard[] = [['text' => '⌨️ Masukkan ID Manual', 'callback_data' => $actionType . '_manual']];
        $keyboard[] = [['text' => '◀️ Kembali', 'callback_data' => 'manage_menu']];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function initiateManualInput(int $chatId, TelegramUser $telegramUser, string $type): void
    {
        $telegramUser->update(['state' => ['action' => $type . '_transaction', 'step' => 1]]);
        $this->sendMessage($chatId, "🔢 Silakan ketik **ID Transaksi** yang ingin di" . ($type === 'edit' ? 'edit' : 'hapus') . ":");
    }

    protected function startSearchTransaction(int $chatId, TelegramUser $telegramUser): void
    {
        $telegramUser->update(['state' => ['action' => 'search_transaction', 'step' => 1]]);
        $this->sendMessage($chatId, "🔍 <b>Pencarian Data</b>\n\nKetik kata kunci pencarian (bisa Nama Kategori, Jumlah, atau ID):");
    }

    protected function startEditTransaction(int $chatId, TelegramUser $telegramUser): void
    {
        $this->listTransactionsForAction($chatId, $telegramUser, 'edit');
    }

    protected function startDeleteTransaction(int $chatId, TelegramUser $telegramUser): void
    {
        $this->listTransactionsForAction($chatId, $telegramUser, 'delete');
    }

    protected function initiateEditById(int $chatId, TelegramUser $telegramUser, int $id): void
    {
        $transaction = Transaction::find($id);
        if (!$transaction || $transaction->telegram_user_id !== $telegramUser->id) {
            $this->sendAlert($chatId, "Data tidak ditemukan atau bukan milik Anda!", 'error');
            return;
        }

        $telegramUser->update(['state' => ['action' => 'edit_transaction', 'step' => 2, 'transaction_id' => $id]]);

        $text = "✏️ <b>EDIT DATA #{$id}</b>\n\n";
        $text .= "Detail saat ini:\n";
        $text .= "💰 Jumlah: " . number_format($transaction->amount, 0) . "\n";
        $text .= "📝 Ket: " . ($transaction->description ?: '-') . "\n";
        $text .= "📷 Foto: " . ($transaction->photo_path ? "✅ Ada" : "❌ Tidak Ada") . "\n\n";
        $text .= "Silakan ketik **JUMLAH BARU** (Angka saja):";

        $keyboard = [
            [['text' => '📷 Ganti Foto', 'callback_data' => "edit_photo_{$id}"]]
        ];
        
        if ($transaction->photo_path) {
            $keyboard[] = [['text' => '🗑️ Hapus Foto Bukti', 'callback_data' => "del_photo_{$id}"]];
        }

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function initiateDeleteById(int $chatId, TelegramUser $telegramUser, int $id): void
    {
        $transaction = Transaction::find($id);
        if (!$transaction || $transaction->telegram_user_id !== $telegramUser->id) {
            $this->sendAlert($chatId, "Data tidak ditemukan!", 'error');
            return;
        }

        $text = "🗑️ <b>KONFIRMASI HAPUS #{$id}</b>\n\n";
        $text .= "Kategori: {$transaction->category->name}\n";
        $text .= "Jumlah: " . number_format($transaction->amount, 0) . "\n";
        $text .= "Tanggal: " . $transaction->transaction_date->format('d/m/Y') . "\n\n";
        $text .= "❓ Apakah Anda yakin ingin menghapus data ini?";

        $keyboard = [
            [['text' => '✅ Ya, Hapus!', 'callback_data' => 'confirm_del_' . $id]],
            [['text' => '❌ Batal', 'callback_data' => 'manage_menu']]
        ];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function finalDeleteExecute(int $chatId, TelegramUser $telegramUser, int $id): void
    {
        $transaction = Transaction::find($id);
        if ($transaction && $transaction->telegram_user_id === $telegramUser->id) {
            if ($transaction->photo_path) {
                Storage::disk('public')->delete($transaction->photo_path);
            }
            $transaction->delete();
            $this->sendAlert($chatId, "Data #{$id} berhasil dihapus!", 'success');
        }
        $this->showManageMenu($chatId, $telegramUser);
    }

    protected function processSearchTransaction(int $chatId, TelegramUser $telegramUser, string $input, array $state): void
    {
        $results = Transaction::where('telegram_user_id', $telegramUser->id)
            ->where(function ($query) use ($input) {
                $query->where('description', 'like', "%{$input}%")
                    ->orWhere('amount', 'like', "%{$input}%")
                    ->orWhere('id', $input)
                    ->orWhereHas('category', function ($q) use ($input) {
                        $q->where('name', 'like', "%{$input}%");
                    });
            })
            ->with('category')
            ->limit(5)
            ->get();

        if ($results->isEmpty()) {
            $this->sendMessage($chatId, "🔍 Tidak ditemukan data untuk keyword: '{$input}'");
        } else {
            $text = "🔍 <b>Hasil Pencarian:</b>\n\n";
            foreach ($results as $t) {
                $text .= "<b>ID: #{$t->id}</b> | " . ($t->type === 'income' ? '📥' : '📤') . "\n";
                $text .= "📦 {$t->category->name}: " . number_format($t->amount, 0) . "\n";
                $text .= "📅 " . $t->transaction_date->format('d/m/Y') . "\n━━━━━━━━━━━━\n";
            }
            $this->sendMessage($chatId, $text);
        }

        $telegramUser->update(['state' => null]);
        $this->showManageMenu($chatId, $telegramUser);
    }

    protected function processEditTransaction(int $chatId, TelegramUser $telegramUser, string $input, array $state): void
    {
        $step = $state['step'] ?? 1;

        if ($step == 1) { // Input ID manual
            $id = (int)$input;
            $this->initiateEditById($chatId, $telegramUser, $id);
        } elseif ($step == 2) { // Input amount baru
            $amount = $this->parseQuickAmount($input);
            if ($amount === null) {
                $this->sendMessage($chatId, "⚠️ Jumlah harus angka!");
                return;
            }

            $transaction = Transaction::find($state['transaction_id']);
            if ($transaction) {
                $transaction->update(['amount' => $amount]);
                $this->sendAlert($chatId, "Data #{$state['transaction_id']} berhasil diperbarui!", 'success');
            }

            $telegramUser->update(['state' => null]);
            $this->showManageMenu($chatId, $telegramUser);
        }
    }

    protected function processDeleteTransaction(int $chatId, TelegramUser $telegramUser, string $input, array $state): void
    {
        $id = (int)$input;
        $this->initiateDeleteById($chatId, $telegramUser, $id);
        $telegramUser->update(['state' => null]);
    }

    protected function parseQuickAmount(string $input): ?float
    {
        $input = strtoupper(str_replace(['💲', ' ', '.', ','], '', $input));

        if (str_ends_with($input, 'K')) {
            return (float)substr($input, 0, -1) * 1000;
        }
        if (str_ends_with($input, 'M')) {
            return (float)substr($input, 0, -1) * 1000000;
        }

        return is_numeric($input) ? (float)$input : null;
    }

    protected function listTransactions(int $chatId, TelegramUser $telegramUser): void
    {
        $query = Transaction::with(['category', 'telegramUser'])
            ->orderBy('created_at', 'desc')
            ->limit(15);

        if (!$telegramUser->canSeeAllTransactions()) {
            $query->where('telegram_user_id', $telegramUser->id);
        }

        $transactions = $query->get();

        if ($transactions->isEmpty()) {
            $this->sendAlert($chatId, 'Tidak ada transaksi', 'info');
            $this->sendStartMenu($chatId, $telegramUser);
            return;
        }

        $accessLabel = $telegramUser->canSeeAllTransactions() ? " (🌐 ALL DATA)" : "";
        $text = "📋 <b>Semua Transaksi{$accessLabel}</b>\n\n";

        foreach ($transactions as $idx => $transaction) {
            $icon = $transaction->type === 'income' ? '💰' : '💸';
            $symbol = $transaction->type === 'income' ? '+' : '-';
            $userBy = $telegramUser->canSeeAllTransactions() ? " [By: " . ($transaction->telegramUser->first_name ?: 'User') . "]" : "";
            
            $text .= "<b>ID: {$transaction->id}</b> {$icon} {$transaction->category->icon} {$transaction->category->name}{$userBy}\n";
            $text .= "{$symbol} {$telegramUser->currency} " . number_format($transaction->amount, 0) . "\n";
            if ($transaction->description) {
                $text .= "📝 {$transaction->description}\n";
            }
            if ($transaction->photo_path) {
                $text .= "📷 Bukti dilampirkan\n";
            }
            $text .= "📅 {$transaction->transaction_date->format('d/m/Y')}\n";
            $text .= "━━━━━━━━━━━━━━━━\n";
        }

        $text .= "\n📌 Gunakan /manage untuk edit atau hapus transaksi";
        $this->sendMessage($chatId, $text);
    }

    protected function getTransactionsForReport(TelegramUser $user, Carbon $start, Carbon $end)
    {
        $query = Transaction::with(['category', 'telegramUser'])
            ->whereBetween('transaction_date', [$start, $end]);

        if (!$user->canSeeAllTransactions()) {
            $query->where('telegram_user_id', $user->id);
        }

        return $query->get();
    }

    protected function handleRequestFullAccess(int $chatId, TelegramUser $user): void
    {
        $superAdmin = TelegramUser::where('role', 'superadmin')->first();
        
        if ($superAdmin) {
            $text = "🔔 <b>REQUEST FULL ACCESS</b>\n\n";
            $text .= "User <b>{$user->full_name}</b> (@{$user->username}) meminta akses penuh untuk melihat seluruh transaksi.\n\n";
            $text .= "Ingin menyetujui?";

            $keyboard = [
                [['text' => '✅ Berikan Akses', 'callback_data' => "user_grant_full_{$user->id}"]],
                [['text' => '⚙️ Kelola User', 'callback_data' => "user_manage_view_{$user->id}"]]
            ];

            $this->sendMessage($superAdmin->telegram_id, $text, ['inline_keyboard' => $keyboard]);
        }

        $this->sendMessage($chatId, "✅ Permintaan akses penuh telah dikirim ke Super Admin. Mohon tunggu persetujuan.");
    }

    protected function changeViewMode(int $chatId, TelegramUser $user, string $mode): void
    {
        $user->update(['view_mode' => $mode]);
        $label = $mode === 'all' ? "Gabungan Seluruh Tim" : "Data Pribadi Saja";
        
        $this->sendAlert($chatId, "Berhasil diubah ke mode: {$label}", 'success');
        $this->showReportMenu($chatId, $user);
    }

    protected function sendHelp(int $chatId): void
    {
        $text = "❓ <b>Bantuan & Panduan Penggunaan</b>\n\n";
        $text .= "<b>📌 Perintah Utama:</b>\n";
        $text .= "/start - 🏠 Menu utama\n";
        $text .= "/income - 💰 Tambah pemasukan\n";
        $text .= "/expense - 💸 Tambah pengeluaran\n";
        $text .= "/report - 📊 Lihat laporan\n";
        $text .= "/history - 📋 Riwayat transaksi\n";
        $text .= "/list - 📑 Lihat semua data\n";
        $text .= "/manage - ⚙️ Kelola data (edit/hapus)\n\n";

        $this->sendMessage($chatId, $text);
    }

    protected function handleCallbackQuery(array $callbackQuery): void
    {
        $chatId = $callbackQuery['from']['id'];
        $data = $callbackQuery['data'];
        $callbackQueryId = $callbackQuery['id'];

        $telegramUser = TelegramUser::where('telegram_id', $chatId)->first();
        if (!$telegramUser) {
            return;
        }

        // Check permission
        if (!$telegramUser->is_approved) {
            $this->sendUnauthorizedMessage($chatId);
            Http::post("{$this->baseUrl}{$this->botToken}/answerCallbackQuery", [
                'callback_query_id' => $callbackQueryId,
                'text' => '❌ Akses Ditolak'
            ]);
            return;
        }

        if (!$telegramUser->is_active) {
            $this->sendDeactivatedMessage($chatId);
            Http::post("{$this->baseUrl}{$this->botToken}/answerCallbackQuery", [
                'callback_query_id' => $callbackQueryId,
                'text' => '❌ Akun Nonaktif'
            ]);
            return;
        }

        $state = $telegramUser->state ?? [];

        if (str_starts_with($data, 'cal_')) {
            $this->handleCalendarCallback($chatId, $telegramUser, $data, $callbackQuery['message']['message_id'] ?? null);
            Http::post("{$this->baseUrl}{$this->botToken}/answerCallbackQuery", ['callback_query_id' => $callbackQueryId]);
            return;
        }

        match (true) {
            $data === 'add_income' => $this->startAddIncomeFlow($chatId, $telegramUser),
            $data === 'add_expense' => $this->startAddExpenseFlow($chatId, $telegramUser),
            $data === 'add_more' => $this->showQuickSelectMenu($chatId, $telegramUser),
            $data === 'show_report' => $this->showReportMenu($chatId, $telegramUser),
            $data === 'show_history' => $this->showHistory($chatId, $telegramUser),
            $data === 'help' => $this->sendHelp($chatId),
            $data === 'list_all' => $this->listTransactions($chatId, $telegramUser),
            $data === 'search_trans' => $this->startSearchTransaction($chatId, $telegramUser),
            $data === 'edit_trans' => $this->startEditTransaction($chatId, $telegramUser),
            $data === 'delete_trans' => $this->startDeleteTransaction($chatId, $telegramUser),
            $data === 'manage_cat' => $this->showCategoryMenu($chatId, $telegramUser),
            str_starts_with($data, 'cat_list_') => $this->listCategoriesByType($chatId, $telegramUser, substr($data, 9)),
            str_starts_with($data, 'cat_add_') => $this->startAddCategoryFlow($chatId, $telegramUser, substr($data, 8)),
            str_starts_with($data, 'cat_delete_') => $this->deleteCategory($chatId, $telegramUser, (int)substr($data, 11)),
            $data === 'manage_menu' => $this->showManageMenu($chatId, $telegramUser),
            $data === 'back_start' => $this->sendStartMenu($chatId, $telegramUser),
            str_starts_with($data, 'income_cat_') => $this->selectIncomeCategory($chatId, $telegramUser, (int)substr($data, 11)),
            str_starts_with($data, 'expense_cat_') => $this->selectExpenseCategory($chatId, $telegramUser, (int)substr($data, 12)),
            $data === 'report_today' => $this->generateReport($chatId, $telegramUser, 'today'),
            $data === 'report_week' => $this->generateReport($chatId, $telegramUser, 'week'),
            $data === 'report_month' => $this->generateReport($chatId, $telegramUser, 'month'),
            $data === 'report_custom' => $this->initiateCustomReport($chatId, $telegramUser),
            $data === 'cancel' => $this->sendStartMenu($chatId, $telegramUser),
            str_starts_with($data, 'print_struk_') => $this->handlePrintStruk($chatId, $telegramUser, substr($data, 12)),
            $data === 'desc_confirm_yes' => $this->sendMessage($chatId, "📝 Silakan ketik deskripsi singkat Anda sekarang:"),
            $data === 'desc_confirm_no' => $this->skipDescription($chatId, $telegramUser, $state),
            $data === 'upload_photo_yes' => $this->sendMessage($chatId, "📸 Silakan kirimkan foto bukti Anda sekarang:"),
            $data === 'upload_photo_no' => $this->askTransactionDate($chatId, $telegramUser, $state),
            $data === 'date_today' => $this->finalizeTransaction($chatId, $telegramUser, array_merge($state, ['transaction_date' => now()->toDateString()])),
            $data === 'date_custom' => $this->sendMessage($chatId, "🗓️ <b>Pilih Tanggal Transaksi</b>", [
                'inline_keyboard' => $this->renderCalendarKeyboard('add_trans_date', (int)now()->year, (int)now()->month)
            ]),
            str_starts_with($data, 'exec_edit_') => $this->initiateEditById($chatId, $telegramUser, (int)substr($data, 10)),
            str_starts_with($data, 'exec_del_') => $this->initiateDeleteById($chatId, $telegramUser, (int)substr($data, 9)),
            $data === 'confirm_del_' . (int)substr($data, 12) => $this->finalDeleteExecute($chatId, $telegramUser, (int)substr($data, 12)),
            $data === 'edit_manual' => $this->initiateManualInput($chatId, $telegramUser, 'edit'),
            $data === 'delete_manual' => $this->initiateManualInput($chatId, $telegramUser, 'delete'),
            str_starts_with($data, 'view_photo_') => $this->viewPhoto($chatId, (int)substr($data, 11)),
            str_starts_with($data, 'del_photo_') => $this->deletePhoto($chatId, (int)substr($data, 10)),
            str_starts_with($data, 'edit_photo_') => $this->startReplacePhotoFlow($chatId, $telegramUser, (int)substr($data, 11)),
            $data === 'manage_users' => $this->manageUsers($chatId, $telegramUser),
            str_starts_with($data, 'user_approve_') => $this->handleUserAction($chatId, $telegramUser, 'approve', (int)substr($data, 13)),
            str_starts_with($data, 'user_reject_') => $this->handleUserAction($chatId, $telegramUser, 'reject', (int)substr($data, 12)),
            str_starts_with($data, 'user_make_admin_') => $this->handleUserAction($chatId, $telegramUser, 'make_admin', (int)substr($data, 16)),
            str_starts_with($data, 'user_make_user_') => $this->handleUserAction($chatId, $telegramUser, 'make_user', (int)substr($data, 15)),
            str_starts_with($data, 'user_manage_view_') => $this->handleUserAction($chatId, $telegramUser, 'manage_view', (int)substr($data, 17)),
            str_starts_with($data, 'user_activate_') => $this->handleUserAction($chatId, $telegramUser, 'activate', (int)substr($data, 14)),
            str_starts_with($data, 'user_deactivate_') => $this->handleUserAction($chatId, $telegramUser, 'deactivate', (int)substr($data, 16)),
            str_starts_with($data, 'user_perm_del_') => $this->handleUserAction($chatId, $telegramUser, 'perm_del', (int)substr($data, 14)),
            $data === 'toggle_view_personal' => $this->changeViewMode($chatId, $telegramUser, 'personal'),
            $data === 'toggle_view_all' => $this->changeViewMode($chatId, $telegramUser, 'all'),
            $data === 'request_full_access' => $this->handleRequestFullAccess($chatId, $telegramUser),
            str_starts_with($data, 'user_grant_full_') => $this->handleUserAction($chatId, $telegramUser, 'grant_full', (int)substr($data, 16)),
            str_starts_with($data, 'user_revoke_full_') => $this->handleUserAction($chatId, $telegramUser, 'revoke_full', (int)substr($data, 17)),
            default => null
        };

        Http::post("{$this->baseUrl}{$this->botToken}/answerCallbackQuery", ['callback_query_id' => $callbackQueryId]);
    }

    protected function showQuickSelectMenu(int $chatId, TelegramUser $telegramUser): void
    {
        $text = "Tambah transaksi apa?\n\n";
        $keyboard = [
            [
                ['text' => '💰 Pemasukan', 'callback_data' => 'add_income'],
                ['text' => '💸 Pengeluaran', 'callback_data' => 'add_expense']
            ],
            [['text' => '🏠 Menu Utama', 'callback_data' => 'back_start']]
        ];
        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function generateReport(int $chatId, TelegramUser $telegramUser, string $period): void
    {
        $now = Carbon::now();
        $periodStart = match ($period) {
            'today' => $now->copy()->startOfDay(),
            'week' => $now->copy()->startOfWeek(),
            'month' => $now->copy()->startOfMonth(),
            default => $now->copy()->startOfMonth()
        };
        $periodEnd = match ($period) {
            'today' => $now->copy()->endOfDay(),
            'week' => $now->copy()->endOfWeek(),
            'month' => $now->copy()->endOfMonth(),
            default => $now->copy()->endOfMonth()
        };

        $transactions = $this->getTransactionsForReport($telegramUser, $periodStart, $periodEnd);

        $totalIncome = $transactions->where('type', 'income')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $netBalance = $totalIncome - $totalExpense;

        $periodLabel = match ($period) {
            'today' => 'Hari Ini',
            'week' => 'Minggu Ini',
            'month' => 'Bulan Ini'
        };

        $accessLabel = $telegramUser->canSeeAllTransactions() ? " (🌐 FULL ACCESS)" : "";
        $text = "📊 <b>LAPORAN KEUANGAN - {$periodLabel}{$accessLabel}</b>\n";
        $text .= "📅 " . $periodStart->format('d M') . " - " . $periodEnd->format('d M Y') . "\n";
        $text .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        $text .= "📥 <b>TOTAL PEMASUKAN:</b>\n💰 " . number_format($totalIncome, 0) . "\n\n";

        if ($totalIncome > 0) {
            $text .= "<b>List Pemasukan:</b>\n";
            foreach ($transactions->where('type', 'income') as $t) {
                $userTag = $telegramUser->canSeeAllTransactions() ? " [By: " . ($t->telegramUser->first_name ?: 'User') . "]" : "";
                $text .= "- {$t->category->name}: " . number_format($t->amount, 0) . "{$userTag} (" . ($t->description ?: 'no desc') . ")\n";
            }
            $text .= "\n";
        }

        $text .= "📤 <b>TOTAL PENGELUARAN:</b>\n💰 " . number_format($totalExpense, 0) . "\n\n";

        if ($totalExpense > 0) {
            $text .= "<b>List Pengeluaran:</b>\n";
            foreach ($transactions->where('type', 'expense') as $t) {
                $userTag = $telegramUser->canSeeAllTransactions() ? " [By: " . ($t->telegramUser->first_name ?: 'User') . "]" : "";
                $text .= "- {$t->category->name}: " . number_format($t->amount, 0) . "{$userTag} (" . ($t->description ?: 'no desc') . ")\n";
            }
            $text .= "\n";
        }

        $text .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $text .= ($netBalance >= 0 ? "📈 <b>SALDO BERSIH (Pemasukan - Pengeluaran):</b>\n✅ +" : "📉 <b>SALDO BERSIH (Pemasukan - Pengeluaran):</b>\n❌ -") . number_format(abs($netBalance), 0) . "\n";

        $keyboard = [
            [['text' => '🖼️ Cetak Gambar Struk', 'callback_data' => 'print_struk_' . $periodStart->format('Ymd') . '_' . $periodEnd->format('Ymd')]],
            [['text' => '📋 Lihat Riwayat', 'callback_data' => 'show_history']],
            [['text' => '🏠 Menu Utama', 'callback_data' => 'back_start']]
        ];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function viewPhoto(int $chatId, int $transactionId): void
    {
        $transaction = Transaction::find($transactionId);
        if ($transaction && $transaction->photo_path) {
            $caption = "🖼️ <b>Bukti Foto Transaksi #{$transaction->id}</b>\n";
            $caption .= "📦 Kategori: {$transaction->category->name}\n";
            $caption .= "💰 Jumlah: " . number_format($transaction->amount, 0);
            
            $this->sendPhoto($chatId, $transaction->photo_path, $caption);
        } else {
            $this->sendMessage($chatId, "⚠️ Foto tidak ditemukan.");
        }
    }

    protected function deletePhoto(int $chatId, int $transactionId): void
    {
        $transaction = Transaction::find($transactionId);
        if ($transaction && $transaction->photo_path) {
            Storage::disk('public')->delete($transaction->photo_path);
            $transaction->update(['photo_path' => null]);
            $this->sendAlert($chatId, "Foto bukti berhasil dihapus.", 'success');
        }
    }

    protected function startReplacePhotoFlow(int $chatId, TelegramUser $telegramUser, int $transactionId): void
    {
        $telegramUser->update(['state' => [
            'action' => 'replace_photo',
            'transaction_id' => $transactionId,
            'step' => 1
        ]]);
        $this->sendMessage($chatId, "📸 Silakan kirimkan **FOTO BUKTI BARU** untuk transaksi #{$transactionId}:");
    }

    protected function initiateCustomReport(int $chatId, TelegramUser $telegramUser): void
    {
        $telegramUser->update(['state' => [
            'action' => 'report_custom',
            'step' => 1
        ]]);
        
        $this->sendMessage($chatId, "🗓️ <b>Pilih TANGGAL MULAI Laporan</b>", [
            'inline_keyboard' => $this->renderCalendarKeyboard('report_start', (int)now()->year, (int)now()->month)
        ]);
    }

    protected function processCustomReport(int $chatId, TelegramUser $telegramUser, string $input, array $state): void
    {
        $step = $state['step'] ?? 1;

        try {
            if ($step == 1) {
                $startDate = Carbon::createFromFormat('d/m/Y', $input)->startOfDay();
                
                if ($startDate->isFuture()) {
                    $this->sendMessage($chatId, "⚠️ Maaf, tanggal yang Anda pilih melebihi tanggal hari ini. Silakan masukkan kembali tanggal mulai:");
                    return;
                }

                $telegramUser->update(['state' => [
                    'action' => 'report_custom',
                    'step' => 2,
                    'start_date' => $startDate->toDateString()
                ]]);
                $this->sendMessage($chatId, "🗓️ Sip! Sekarang ketik **TANGGAL SELESAI** (Format: DD/MM/YYYY):");
            } elseif ($step == 2) {
                $startDate = Carbon::parse($state['start_date']);
                $endDate = Carbon::createFromFormat('d/m/Y', $input)->endOfDay();

                if ($endDate->isFuture()) {
                    $this->sendMessage($chatId, "⚠️ Maaf, tanggal yang Anda pilih melebihi tanggal hari ini. Silakan masukkan kembali tanggal selesai:");
                    return;
                }
                
                if ($endDate->lt($startDate)) {
                    $this->sendMessage($chatId, "⚠️ Tanggal selesai tidak boleh lebih awal dari tanggal mulai! Silakan ulangi tanggal selesai:");
                    return;
                }

                $telegramUser->update(['state' => null]);
                $this->generateReportWithCustomRange($chatId, $telegramUser, $startDate, $endDate);
            }
        } catch (\Exception $e) {
            $this->sendMessage($chatId, "⚠️ Format tanggal salah! Gunakan DD/MM/YYYY (Contoh: 01/03/2026):");
        }
    }

    protected function generateReportWithCustomRange(int $chatId, TelegramUser $telegramUser, Carbon $start, Carbon $end): void
    {
        $transactions = $this->getTransactionsForReport($telegramUser, $start, $end);

        $totalIncome = $transactions->where('type', 'income')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $netBalance = $totalIncome - $totalExpense;

        $accessLabel = $telegramUser->canSeeAllTransactions() ? " (🌐 FULL ACCESS)" : "";
        $text = "📊 <b>LAPORAN KEUANGAN CUSTOM{$accessLabel}</b>\n";
        $text .= "📅 " . $start->format('d/m/Y') . " - " . $end->format('d/m/Y') . "\n";
        $text .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        $text .= "📥 <b>TOTAL PEMASUKAN:</b>\n💰 " . number_format($totalIncome, 0) . "\n\n";

        if ($totalIncome > 0) {
            $text .= "<b>List Pemasukan:</b>\n";
            foreach ($transactions->where('type', 'income') as $t) {
                $text .= "- {$t->category->name}: " . number_format($t->amount, 0) . " (" . ($t->description ?: 'no desc') . ")\n";
            }
            $text .= "\n";
        }

        $text .= "📤 <b>TOTAL PENGELUARAN:</b>\n💰 " . number_format($totalExpense, 0) . "\n\n";

        if ($totalExpense > 0) {
            $text .= "<b>List Pengeluaran:</b>\n";
            foreach ($transactions->where('type', 'expense') as $t) {
                $text .= "- {$t->category->name}: " . number_format($t->amount, 0) . " (" . ($t->description ?: 'no desc') . ")\n";
            }
            $text .= "\n";
        }

        $text .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $text .= ($netBalance >= 0 ? "📈 <b>SALDO BERSIH:</b>\n✅ +" : "📉 <b>SALDO BERSIH:</b>\n❌ -") . number_format(abs($netBalance), 0) . "\n";

        $keyboard = [
            [['text' => '🖼️ Cetak Gambar Struk', 'callback_data' => 'print_struk_' . $start->format('Ymd') . '_' . $end->format('Ymd')]],
            [['text' => '🏠 Menu Utama', 'callback_data' => 'back_start']]
        ];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function renderCalendarKeyboard(string $action, int $year, int $month): array
    {
        $carbon = Carbon::createFromDate($year, $month, 1);
        $monthName = $carbon->translatedFormat('F Y');
        
        $prevMonth = $carbon->copy()->subMonth();
        $nextMonth = $carbon->copy()->addMonth();

        $keyboard = [];

        // Row 1: Month and Year
        $keyboard[] = [
            ['text' => $monthName, 'callback_data' => 'calendar_ignore']
        ];

        // Row 2: Day Headers
        $keyboard[] = [
            ['text' => 'Su', 'callback_data' => 'calendar_ignore'],
            ['text' => 'Mo', 'callback_data' => 'calendar_ignore'],
            ['text' => 'Tu', 'callback_data' => 'calendar_ignore'],
            ['text' => 'We', 'callback_data' => 'calendar_ignore'],
            ['text' => 'Th', 'callback_data' => 'calendar_ignore'],
            ['text' => 'Fr', 'callback_data' => 'calendar_ignore'],
            ['text' => 'Sa', 'callback_data' => 'calendar_ignore']
        ];

        // Days
        $daysInMonth = $carbon->daysInMonth;
        $firstDayOfWeek = $carbon->dayOfWeek; // 0 (Sun) to 6 (Sat)
        
        $row = array_fill(0, $firstDayOfWeek, ['text' => ' ', 'callback_data' => 'calendar_ignore']);
        
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $row[] = ['text' => (string)$day, 'callback_data' => "cal_s_{$action}_{$year}_{$month}_{$day}"];
            
            if (count($row) === 7) {
                $keyboard[] = $row;
                $row = [];
            }
        }

        if (!empty($row)) {
            $keyboard[] = array_pad($row, 7, ['text' => ' ', 'callback_data' => 'calendar_ignore']);
        }

        // Navigation Row
        $keyboard[] = [
            ['text' => '⬅️', 'callback_data' => "cal_n_{$action}_{$prevMonth->year}_{$prevMonth->month}"],
            ['text' => '🏠', 'callback_data' => 'back_start'],
            ['text' => '➡️', 'callback_data' => "cal_n_{$action}_{$nextMonth->year}_{$nextMonth->month}"]
        ];

        return $keyboard;
    }

    protected function handleCalendarCallback(int $chatId, TelegramUser $user, string $data, ?int $messageId = null): void
    {
        $parts = explode('_', $data);
        $type = $parts[1]; // 's' (select) or 'n' (nav)

        if ($type === 'n') {
            $month = (int)array_pop($parts);
            $year = (int)array_pop($parts);
            $action = implode('_', array_slice($parts, 2));

            if ($messageId) {
                $this->editMessageReplyMarkup($chatId, $messageId, [
                    'inline_keyboard' => $this->renderCalendarKeyboard($action, $year, $month)
                ]);
            }
            return;
        }

        if ($type === 's') {
            $day = (int)array_pop($parts);
            $month = (int)array_pop($parts);
            $year = (int)array_pop($parts);
            $action = implode('_', array_slice($parts, 2));

            $selectedDate = Carbon::createFromDate($year, $month, $day);
            $state = $user->state ?? [];

            if ($selectedDate->isFuture()) {
                $this->sendMessage($chatId, "⚠️ Maaf, tanggal yang Anda pilih melebihi tanggal hari ini.");
                return;
            }

            if ($action === 'report_start') {
                $user->update(['state' => [
                    'action' => 'report_custom',
                    'step' => 2,
                    'start_date' => $selectedDate->toDateString()
                ]]);
                
                $this->sendMessage($chatId, "✅ Tanggal Mulai: <b>" . $selectedDate->format('d/m/Y') . "</b>\n\n🗓️ Sekarang pilih **TANGGAL SELESAI** untuk laporan:", [
                    'inline_keyboard' => $this->renderCalendarKeyboard('report_end', (int)$year, (int)$month)
                ]);
            } elseif ($action === 'report_end') {
                $startDateStr = $state['start_date'] ?? null;
                if (!$startDateStr) {
                    $this->sendMessage($chatId, "⚠️ Terjadi kesalahan, silakan mulai ulang laporan custom.");
                    return;
                }

                $startDate = Carbon::parse($startDateStr);
                $endDate = Carbon::parse($selectedDate)->endOfDay();

                if ($endDate->lt($startDate)) {
                    $this->sendMessage($chatId, "⚠️ Tanggal selesai tidak boleh sebelum tanggal mulai! Silakan pilih kembali tanggal selesai:", [
                        'inline_keyboard' => $this->renderCalendarKeyboard('report_end', (int)$year, (int)$month)
                    ]);
                    return;
                }

                $user->update(['state' => null]);
                $this->generateReportWithCustomRange($chatId, $user, $startDate, $endDate);
            } elseif ($action === 'add_trans_date') {
                if (empty($state)) {
                    $this->sendMessage($chatId, "⚠️ Sesi transaksi berakhir. Silakan ulangi pencatatan.");
                    return;
                }
                $this->finalizeTransaction($chatId, $user, array_merge($state, ['transaction_date' => $selectedDate]));
            }
        }
    }

    protected function handlePrintStruk(int $chatId, TelegramUser $user, string $range): void
    {
        $dates = explode('_', $range);
        if (count($dates) === 2) {
            $start = Carbon::createFromFormat('Ymd', $dates[0])->startOfDay();
            $end = Carbon::createFromFormat('Ymd', $dates[1])->endOfDay();
            
            $this->exportReportToImage($chatId, $user, $start, $end);
        }
    }

    protected function exportReportToImage(int $chatId, TelegramUser $user, Carbon $start, Carbon $end): void
    {
        $transactions = $this->getTransactionsForReport($user, $start, $end);

        $incomeList = $transactions->where('type', 'income');
        $expenseList = $transactions->where('type', 'expense');
        $totalIncome = $incomeList->sum('amount');
        $totalExpense = $expenseList->sum('amount');
        $net = $totalIncome - $totalExpense;

        $width = 450;
        $rowHeight = 30;
        $headerHeight = 150;
        $footerHeight = 80;
        $contentHeight = ($incomeList->count() + $expenseList->count() + 5) * $rowHeight;
        $height = $headerHeight + $contentHeight + $footerHeight;

        $image = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 40, 40, 40);
        $gray = imagecolorallocate($image, 220, 220, 220);
        $green = imagecolorallocate($image, 34, 139, 34);
        $red = imagecolorallocate($image, 178, 34, 34);

        imagefill($image, 0, 0, $white);

        // Menggunakan font Roboto yang baru didownload
        $font = storage_path('app/fonts/Roboto-Regular.ttf');
        
        // Header
        $userLabel = $user->canSeeAllTransactions() ? "Seluruh Tim (Full Access)" : ($user->first_name ?: 'User');
        imagettftext($image, 18, 0, 40, 50, $black, $font, "STRUK LAPORAN KEUANGAN");
        imagettftext($image, 12, 0, 40, 80, $black, $font, "User: " . $userLabel);
        imagettftext($image, 10, 0, 40, 105, $black, $font, "Periode: " . $start->format('d/m/Y') . " - " . $end->format('d/m/Y'));
        imageline($image, 30, 130, $width - 30, 130, $black);

        $y = 160;

        // Income
        imagettftext($image, 12, 0, 40, $y, $green, $font, "PEMASUKAN");
        $y += 30;
        foreach ($incomeList as $t) {
            $userBy = $user->canSeeAllTransactions() ? " [" . ($t->telegramUser->first_name ?: 'U') . "]" : "";
            imagettftext($image, 10, 0, 50, $y, $black, $font, "- " . $t->category->name . $userBy);
            imagettftext($image, 10, 0, $width - 150, $y, $black, $font, number_format($t->amount, 0));
            $y += 25;
        }
        $y += 10;
        imagettftext($image, 10, 0, 40, $y, $black, $font, "Total Pemasukan:");
        imagettftext($image, 11, 0, $width - 150, $y, $green, $font, "Rp " . number_format($totalIncome, 0));
        
        $y += 40;
        imageline($image, 40, $y - 15, $width - 40, $y - 15, $gray);

        // Expense
        imagettftext($image, 12, 0, 40, $y, $red, $font, "PENGELUARAN");
        $y += 30;
        foreach ($expenseList as $t) {
            $userBy = $user->canSeeAllTransactions() ? " [" . ($t->telegramUser->first_name ?: 'U') . "]" : "";
            imagettftext($image, 10, 0, 50, $y, $black, $font, "- " . $t->category->name . $userBy);
            imagettftext($image, 10, 0, $width - 150, $y, $black, $font, number_format($t->amount, 0));
            $y += 25;
        }
        $y += 10;
        imagettftext($image, 10, 0, 40, $y, $black, $font, "Total Pengeluaran:");
        imagettftext($image, 11, 0, $width - 150, $y, $red, $font, "Rp " . number_format($totalExpense, 0));

        $y += 50;
        imageline($image, 30, $y - 20, $width - 30, $y - 20, $black);
        imagettftext($image, 13, 0, 40, $y + 10, $black, $font, "SALDO BERSIH:");
        $netColor = $net >= 0 ? $green : $red;
        imagettftext($image, 15, 0, $width - 170, $y + 10, $netColor, $font, ($net >= 0 ? "+" : "-") . " Rp " . number_format(abs($net), 0));

        // Footer
        // imagettftext($image, 9, 0, $width / 2 - 80, $height - 30, $black, $font, "Generated Financial Tracker Bot By IC");

        $fileName = 'reports/struk_' . time() . '.png';
        if (!Storage::disk('public')->exists('reports')) {
            Storage::disk('public')->makeDirectory('reports');
        }
        
        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        Storage::disk('public')->put($fileName, $imageData);
        imagedestroy($image);

        $this->sendPhoto($chatId, $fileName, "🖼️ <b>Struk Laporan Keuangan</b>\nPeriode: {$start->format('d/m/Y')} - {$end->format('d/m/Y')}");
    }

    protected function sendUnauthorizedMessage(int $chatId): void
    {
        $text = "🚫 <b>AKSES DITOLAK</b>\n\n";
        $text .= "Maaf, akun Anda belum disetujui untuk menggunakan bot ini.\n";
        $text .= "Silakan hubungi administrator Ichsan untuk mendapatkan izin akses.\n\n";
        $text .= "ID Anda: <code>{$chatId}</code>";
        
        $this->sendMessage($chatId, $text);
    }

    protected function manageUsers(int $chatId, TelegramUser $admin): void
    {
        if (!$admin->isSuperAdmin()) {
            $this->sendMessage($chatId, "⚠️ Hanya Super Admin yang dapat mengelola user.");
            return;
        }

        $users = TelegramUser::where('id', '!=', $admin->id)->orderBy('is_approved', 'asc')->get();
        
        if ($users->isEmpty()) {
            $this->sendMessage($chatId, "ℹ️ Belum ada user lain di database.");
            return;
        }

        $text = "👥 <b>Manajemen User</b>\n\n";
        $text .= "Klik nama user untuk mengelola:\n";

        $keyboard = [];
        foreach ($users as $user) {
            $status = "⏳";
            if ($user->is_approved) {
                $status = $user->is_active ? "✅" : "🚫";
            }
            
            $roleLabel = $user->role === 'admin' ? " [ADMIN]" : "";
            $name = $user->full_name ?: ($user->username ?: 'User #'.$user->telegram_id);
            
            $text .= "{$status} {$name}{$roleLabel}\n";
            
            $keyboard[] = [['text' => "⚙️ Kelola {$name}", 'callback_data' => "user_manage_view_{$user->id}"]];
        }

        $keyboard[] = [['text' => '◀️ Kembali', 'callback_data' => 'manage_menu']];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function handleUserAction(int $chatId, TelegramUser $admin, string $action, int $targetUserId): void
    {
        if (!$admin->isSuperAdmin()) {
            $this->sendMessage($chatId, "⚠️ Hanya Super Admin yang dapat mengelola user.");
            return;
        }

        $targetUser = TelegramUser::find($targetUserId);
        if (!$targetUser) {
            $this->sendMessage($chatId, "❌ User tidak ditemukan.");
            return;
        }

        switch ($action) {
            case 'manage_view':
                $this->showUserDetailMenu($chatId, $targetUser);
                break;
            case 'approve':
                $targetUser->update(['is_approved' => true]);
                $this->sendMessage($chatId, "✅ User <b>{$targetUser->full_name}</b> telah disetujui.");
                $this->sendMessage($targetUser->telegram_id, "🎉 Selamat! Akun Anda telah disetujui oleh Admin. Silakan ketik /start untuk memulai.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'reject':
                $name = $targetUser->full_name;
                $targetUser->delete();
                $this->sendMessage($chatId, "🗑️ User <b>{$name}</b> telah dihapus dari sistem.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'make_admin':
                $targetUser->update(['role' => 'admin']);
                $this->sendMessage($chatId, "⭐ <b>{$targetUser->full_name}</b> sekarang adalah ADMIN.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'make_user':
                $targetUser->update(['role' => 'user']);
                $this->sendMessage($chatId, "👤 <b>{$targetUser->full_name}</b> sekarang adalah USER biasa.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'grant_full':
                $targetUser->update(['has_full_access' => true]);
                $this->sendMessage($chatId, "🔓 <b>{$targetUser->full_name}</b> sekarang memiliki FULL ACCESS ke seluruh data.");
                $this->sendMessage($targetUser->telegram_id, "🔓 Admin telah memberikan Anda FULL ACCESS untuk melihat seluruh data transaksi.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'revoke_full':
                $targetUser->update(['has_full_access' => false]);
                $this->sendMessage($chatId, "🔒 Akses penuh <b>{$targetUser->full_name}</b> telah dicabut.");
                $this->sendMessage($targetUser->telegram_id, "🔒 Admin telah mencabut akses penuh Anda. Sekarang Anda hanya bisa melihat data pribadi Anda.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'activate':
                $targetUser->update(['is_active' => true]);
                $this->sendMessage($chatId, "✅ Akun <b>{$targetUser->full_name}</b> telah DIAKTIFKAN.");
                $this->sendMessage($targetUser->telegram_id, "🔓 Akun Anda telah diaktifkan kembali oleh Admin.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'deactivate':
                $targetUser->update(['is_active' => false]);
                $this->sendMessage($chatId, "🚫 Akun <b>{$targetUser->full_name}</b> telah DINONAKTIFKAN.");
                $this->sendMessage($targetUser->telegram_id, "🔒 Akun Anda telah dinonaktifkan oleh Admin.");
                $this->manageUsers($chatId, $admin);
                break;
            case 'perm_del':
                $name = $targetUser->full_name;
                $targetUser->delete();
                $this->sendMessage($chatId, "🗑️ User <b>{$name}</b> telah dihapus secara permanen.");
                $this->manageUsers($chatId, $admin);
                break;
        }
    }

    protected function showUserDetailMenu(int $chatId, TelegramUser $targetUser): void
    {
        $statusText = "⏳ Menunggu Persetujuan";
        if ($targetUser->is_approved) {
            $statusText = $targetUser->is_active ? "✅ Aktif" : "🚫 Nonaktif";
        }

        $text = "👤 <b>Detail User</b>\n\n";
        $text .= "Nama: {$targetUser->full_name}\n";
        $text .= "Username: @{$targetUser->username}\n";
        $text .= "ID Telegram: <code>{$targetUser->telegram_id}</code>\n";
        $text .= "Role: " . strtoupper($targetUser->role) . "\n";
        $text .= "Akses Data: " . ($targetUser->has_full_access ? "🌐 Seluruh Transaksi" : "👤 Data Pribadi") . "\n";
        $text .= "Status: {$statusText}\n";

        $keyboard = [];
        
        if (!$targetUser->is_approved) {
            $keyboard[] = [
                ['text' => '✅ Approve User', 'callback_data' => "user_approve_{$targetUser->id}"],
                ['text' => '❌ Reject', 'callback_data' => "user_reject_{$targetUser->id}"]
            ];
        } else {
            // Role Management
            if ($targetUser->role === 'user') {
                $keyboard[] = [['text' => '⭐ Jadikan Admin', 'callback_data' => "user_make_admin_{$targetUser->id}"]];
            } else {
                $keyboard[] = [['text' => '👤 Jadikan User Biasa', 'callback_data' => "user_make_user_{$targetUser->id}"]];
            }

            // Access Management
            if (!$targetUser->isSuperAdmin()) {
                if ($targetUser->has_full_access) {
                    $keyboard[] = [['text' => '🔒 Cabut Akses Penuh', 'callback_data' => "user_revoke_full_{$targetUser->id}"]];
                } else {
                    $keyboard[] = [['text' => '🔓 Berikan Akses Penuh', 'callback_data' => "user_grant_full_{$targetUser->id}"]];
                }
            }

            // Status Management
            if ($targetUser->is_active) {
                $keyboard[] = [['text' => '� Nonaktifkan User', 'callback_data' => "user_deactivate_{$targetUser->id}"]];
            } else {
                $keyboard[] = [['text' => '🔓 Aktifkan Kembali', 'callback_data' => "user_activate_{$targetUser->id}"]];
            }

            $keyboard[] = [['text' => '🗑️ Hapus Permanen', 'callback_data' => "user_perm_del_{$targetUser->id}"]];
        }

        $keyboard[] = [['text' => '◀️ Kembali ke List', 'callback_data' => 'manage_users']];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    // --- CATEGORY MANAGEMENT ---

    protected function showCategoryMenu(int $chatId, TelegramUser $user): void
    {
        $text = "📂 <b>Manajemen Kategori</b>\n\n";
        $text .= "Pilih jenis kategori yang ingin dikelola:";

        $keyboard = [
            [['text' => '📥 Kategori Pemasukan', 'callback_data' => 'cat_list_income']],
            [['text' => '📤 Kategori Pengeluaran', 'callback_data' => 'cat_list_expense']],
            [['text' => '◀️ Kembali ke Kelola', 'callback_data' => 'manage_menu']]
        ];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function listCategoriesByType(int $chatId, TelegramUser $user, string $type): void
    {
        $typeLabel = $type === 'income' ? 'Pemasukan' : 'Pengeluaran';
        $categories = Category::where('type', $type)
            ->where(function($q) use ($user) {
                $q->whereNull('telegram_user_id')->orWhere('telegram_user_id', $user->id);
            })->get();

        $text = "📋 <b>Daftar Kategori {$typeLabel}</b>\n\n";
        
        $keyboard = [];
        foreach ($categories as $cat) {
            $isGlobal = is_null($cat->telegram_user_id);
            $ownerLabel = $isGlobal ? " (Bawaan)" : "";
            $text .= "{$cat->icon} {$cat->name}{$ownerLabel}\n";
            
            // Hanya user yang buat yang bisa hapus, atau superadmin bisa hapus apa saja?
            // Untuk saat ini: user hanya bisa hapus miliknya sendiri.
            if (!$isGlobal) {
                $keyboard[] = [['text' => "🗑️ Hapus {$cat->icon} {$cat->name}", 'callback_data' => "cat_delete_{$cat->id}"]];
            }
        }

        $keyboard[] = [['text' => "➕ Tambah Kategori {$typeLabel}", 'callback_data' => "cat_add_{$type}"]];
        $keyboard[] = [['text' => '◀️ Kembali', 'callback_data' => 'manage_cat']];

        $this->sendMessage($chatId, $text, ['inline_keyboard' => $keyboard]);
    }

    protected function startAddCategoryFlow(int $chatId, TelegramUser $user, string $type): void
    {
        $user->update(['state' => [
            'action' => 'add_category',
            'type' => $type,
            'step' => 1
        ]]);

        $typeLabel = $type === 'income' ? '📥 PEMASUKAN' : '📤 PENGELUARAN';
        $this->sendMessage($chatId, "✨ <b>TAMBAH KATEGORI {$typeLabel}</b>\n\nSilakan ketik **NAMA** kategori baru:");
    }

    protected function processAddCategory(int $chatId, TelegramUser $user, string $input, array $state): void
    {
        $step = $state['step'] ?? 1;

        if ($step == 1) {
            $user->update(['state' => array_merge($state, [
                'step' => 2,
                'name' => $input
            ])]);
            $this->sendMessage($chatId, "Sip! Nama kategori: <b>{$input}</b>.\n\nSekarang kirimkan 1 **ICON/EMOJI** untuk kategori ini:");
        } elseif ($step == 2) {
            // Kita anggap input adalah icon/emoji
            Category::create([
                'telegram_user_id' => $user->id,
                'name' => $state['name'],
                'type' => $state['type'],
                'icon' => $input
            ]);

            $user->update(['state' => null]);
            $this->sendMessage($chatId, "✅ Kategori <b>{$state['name']}</b> berhasil ditambahkan!", [
                'inline_keyboard' => [[['text' => '📂 Kembali ke Kategori', 'callback_data' => 'cat_list_' . $state['type']]]]
            ]);
        }
    }

    protected function deleteCategory(int $chatId, TelegramUser $user, int $categoryId): void
    {
        $category = Category::find($categoryId);
        if (!$category) {
            $this->sendMessage($chatId, "⚠️ Kategori tidak ditemukan.");
            return;
        }

        if ($category->telegram_user_id !== $user->id && !$user->isSuperAdmin()) {
            $this->sendMessage($chatId, "🚫 Anda tidak memiliki akses untuk menghapus kategori ini.");
            return;
        }

        $name = $category->name;
        $type = $category->type;
        $category->delete();

        $this->sendMessage($chatId, "🗑️ Kategori <b>{$name}</b> berhasil dihapus.", [
            'inline_keyboard' => [[['text' => '◀️ Kembali', 'callback_data' => 'cat_list_' . $type ]]]
        ]);
    }
}
