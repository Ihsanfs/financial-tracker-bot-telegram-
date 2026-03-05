#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Generate PDF Documentation for Financial Tracker Telegram Bot
"""

from reportlab.lib.pagesizes import letter, A4
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import inch, cm
from reportlab.lib.enums import TA_CENTER, TA_LEFT, TA_JUSTIFY
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, PageBreak, Table, TableStyle, Image
from reportlab.lib import colors
from reportlab.pdfgen import canvas
from datetime import datetime
import os

class NumberedCanvas(canvas.Canvas):
    def __init__(self, *args, **kwargs):
        canvas.Canvas.__init__(self, *args, **kwargs)
        self._saved_state = None

    def showPage(self):
        self._saved_state = dict(self.__dict__)
        self._startPage()

    def save(self):
        num_pages = self._pageNumber
        if self._saved_state:
            self.__dict__.update(self._saved_state)
        for page_num in range(1, num_pages + 1):
            self._pageNumber = page_num
            self.draw_page_decorations(page_num, num_pages)
        canvas.Canvas.save(self)

    def draw_page_decorations(self, page_num, total_pages):
        # Footer dengan nomor halaman
        self.setFont("Helvetica", 9)
        self.drawRightString(7.5*inch, 0.5*inch, f"Page {page_num} of {total_pages}")
        # Line
        self.line(0.5*inch, 0.6*inch, 7.5*inch, 0.6*inch)

def generate_pdf():
    output_path = "DOKUMENTASI_APLIKASI.pdf"
    doc = SimpleDocTemplate(output_path, pagesize=A4, topMargin=0.75*inch, bottomMargin=0.75*inch)
    story = []

    # Get styles
    styles = getSampleStyleSheet()

    # Custom styles
    title_style = ParagraphStyle(
        'CustomTitle',
        parent=styles['Heading1'],
        fontSize=28,
        textColor=colors.HexColor('#1a5490'),
        spaceAfter=12,
        alignment=TA_CENTER,
        fontName='Helvetica-Bold'
    )

    heading1_style = ParagraphStyle(
        'CustomHeading1',
        parent=styles['Heading1'],
        fontSize=16,
        textColor=colors.HexColor('#1a5490'),
        spaceAfter=10,
        spaceBefore=12,
        fontName='Helvetica-Bold'
    )

    heading2_style = ParagraphStyle(
        'CustomHeading2',
        parent=styles['Heading2'],
        fontSize=13,
        textColor=colors.HexColor('#2c7ab8'),
        spaceAfter=8,
        spaceBefore=10,
        fontName='Helvetica-Bold'
    )

    body_style = ParagraphStyle(
        'CustomBody',
        parent=styles['BodyText'],
        fontSize=10,
        alignment=TA_JUSTIFY,
        spaceAfter=8,
        leading=14
    )

    # Title Page
    story.append(Spacer(1, 1.5*inch))
    story.append(Paragraph("📊 Financial Tracker", title_style))
    story.append(Paragraph("Telegram Bot", title_style))
    story.append(Spacer(1, 0.3*inch))
    story.append(Paragraph("Dokumentasi Aplikasi Lengkap", styles['Normal']))
    story.append(Spacer(1, 0.2*inch))
    story.append(Paragraph(f"<b>Tanggal:</b> {datetime.now().strftime('%d %B %Y')}", styles['Normal']))
    story.append(Spacer(1, 1*inch))

    # Table of contents style
    story.append(Paragraph("<b>Daftar Isi</b>", heading1_style))
    story.append(Spacer(1, 0.2*inch))

    toc_items = [
        "1. Overview Aplikasi",
        "2. Fitur-Fitur Utama",
        "3. Cara Penggunaan Bot",
        "4. Struktur Database",
        "5. Flow Aplikasi",
        "6. Setup & Deployment",
        "7. Guide Troubleshooting",
        "8. Keamanan & Best Practices"
    ]

    for item in toc_items:
        story.append(Paragraph(item, body_style))

    story.append(PageBreak())

    # 1. Overview
    story.append(Paragraph("1. Overview Aplikasi", heading1_style))
    story.append(Paragraph("""
    <b>Financial Tracker</b> adalah aplikasi Telegram Bot yang dirancang untuk memudahkan pengguna
    dalam mencatat dan melacak arus keuangan mereka secara real-time. Dengan antarmuka yang user-friendly
    melalui Telegram, aplikasi ini memungkinkan pengguna untuk:
    """, body_style))

    overview_items = [
        "✅ Mencatat pemasukan (income) dengan berbagai kategori",
        "✅ Mencatat pengeluaran (expense) dengan kategori terperinci",
        "✅ Melihat laporan keuangan dalam berbagai periode (harian, mingguan, bulanan)",
        "✅ Melacak riwayat transaksi lengkap",
        "✅ Mengelola data transaksi (view, edit, delete)",
        "✅ Menerima notifikasi dan alert untuk setiap aksi"
    ]

    for item in overview_items:
        story.append(Paragraph(item, body_style))

    story.append(Spacer(1, 0.2*inch))
    story.append(Paragraph("<b>Stack Teknologi:</b>", heading2_style))

    tech_data = [
        ["Backend", "Laravel 11 (PHP Framework)"],
        ["Database", "MySQL"],
        ["Bot Platform", "Telegram Bot API"],
        ["Integration", "Webhook dengan ngrok untuk development"],
        ["Model Driven", "Eloquent ORM dengan relationships"]
    ]

    tech_table = Table(tech_data, colWidths=[2*inch, 3.5*inch])
    tech_table.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (0, -1), colors.HexColor('#e6f0f7')),
        ('TEXTCOLOR', (0, 0), (-1, -1), colors.black),
        ('ALIGN', (0, 0), (-1, -1), 'LEFT'),
        ('FONTNAME', (0, 0), (0, -1), 'Helvetica-Bold'),
        ('FONTSIZE', (0, 0), (-1, -1), 9),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
        ('GRID', (0, 0), (-1, -1), 1, colors.grey)
    ]))
    story.append(tech_table)

    story.append(PageBreak())

    # 2. Fitur-Fitur Utama
    story.append(Paragraph("2. Fitur-Fitur Utama", heading1_style))

    # Feature 1
    story.append(Paragraph("2.1 💰 Pencatatan Pemasukan", heading2_style))
    story.append(Paragraph("""
    Fitur ini memungkinkan pengguna untuk mencatat pemasukan dengan mudah melalui bot Telegram.
    Pengguna dapat memilih kategori pemasukan dari menu inline buttons yang tersedia, kemudian
    memasukkan jumlah pemasukan. Bot akan memberikan konfirmasi dan alert sukses ketika pemasukan
    berhasil tercatat.
    """, body_style))

    story.append(Paragraph("<b>Kategori Pemasukan Tersedia:</b>", heading2_style))
    income_cats = ["💼 Gaji", "🎁 Bonus", "💻 Freelance", "📈 Investasi", "🎉 Hadiah"]
    for cat in income_cats:
        story.append(Paragraph(cat, body_style))

    # Feature 2
    story.append(Paragraph("2.2 💸 Pencatatan Pengeluaran", heading2_style))
    story.append(Paragraph("""
    Fitur pengeluaran membantu pengguna melacak semua pengeluaran mereka dengan kategori yang
    lengkap. Setiap pengeluaran yang dicatat akan disimpan dengan timestamp otomatis.
    """, body_style))

    story.append(Paragraph("<b>Kategori Pengeluaran Tersedia:</b>", heading2_style))
    expense_cats = [
        "🍔 Makanan & Minuman", "🚗 Transportasi", "🏠 Tempat Tinggal",
        "👕 Fashion & Kecantikan", "🎬 Hiburan", "💊 Kesehatan",
        "📚 Pendidikan", "🛒 Belanja", "💳 Tagihan & Bayaran", "🎁 Hadiah"
    ]
    for cat in expense_cats:
        story.append(Paragraph(cat, body_style))

    # Feature 3
    story.append(Paragraph("2.3 📊 Laporan Keuangan", heading2_style))
    story.append(Paragraph("""
    Aplikasi dapat menghasilkan laporan keuangan komprehensif dalam berbagai periode waktu.
    Laporan mencakup total pemasukan, pengeluaran, saldo bersih, dan rincian per kategori.
    """, body_style))

    # Feature 4
    story.append(Paragraph("2.4 📋 Riwayat Transaksi", heading2_style))
    story.append(Paragraph("""
    Pengguna dapat melihat semua transaksi yang telah dicatat sebelumnya dengan detail lengkap
    termasuk tanggal, kategori, jumlah, dan jenis transaksi.
    """, body_style))

    # Feature 5
    story.append(Paragraph("2.5 ⚙️ Manajemen Data", heading2_style))
    story.append(Paragraph("""
    Menu manajemen data memberikan kontrol penuh kepada pengguna untuk mengelola transaksi mereka:
    """, body_style))
    management_items = [
        "🔍 Cari transaksi berdasarkan kriteria",
        "✏️ Edit transaksi yang sudah tercatat",
        "🗑️ Hapus transaksi individual atau bulk",
        "📊 Mengelola kategori custom"
    ]
    for item in management_items:
        story.append(Paragraph(item, body_style))

    # Feature 6
    story.append(Paragraph("2.6 🎮 Inline Keyboard Menu", heading2_style))
    story.append(Paragraph("""
    Semua menu dilengkapi dengan inline buttons untuk pengalaman pengguna yang lebih intuitif.
    Pengguna tidak perlu mengetik perintah, cukup klik button yang tersedia.
    """, body_style))

    # Feature 7
    story.append(Paragraph("2.7 🔔 Alert & Notifikasi", heading2_style))
    story.append(Paragraph("""
    Bot memberikan feedback yang jelas untuk setiap aksi:
    """, body_style))

    alert_types = [
        ["✅", "Success Alert", "Konfirmasi aksi berhasil"],
        ["❌", "Error Alert", "Notifikasi kegagalan dengan detail"],
        ["⚠️", "Warning Alert", "Peringatan validasi input"],
        ["ℹ️", "Info Alert", "Informasi tambahan"]
    ]

    alert_table = Table(alert_types, colWidths=[0.5*inch, 1.5*inch, 2.8*inch])
    alert_table.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#d9e8f5')),
        ('TEXTCOLOR', (0, 0), (-1, -1), colors.black),
        ('ALIGN', (0, 0), (-1, -1), 'LEFT'),
        ('FONTSIZE', (0, 0), (-1, -1), 9),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
        ('GRID', (0, 0), (-1, -1), 1, colors.grey)
    ]))
    story.append(alert_table)

    story.append(PageBreak())

    # 3. Cara Penggunaan Bot
    story.append(Paragraph("3. Cara Penggunaan Bot", heading1_style))

    story.append(Paragraph("3.1 Memulai Bot", heading2_style))
    story.append(Paragraph("""
    <b>Langkah 1:</b> Buka Telegram dan cari bot Financial Tracker atau kunjungi link yang diberikan.<br/>
    <b>Langkah 2:</b> Klik tombol START atau ketik /start<br/>
    <b>Langkah 3:</b> Bot akan menampilkan menu utama dengan berbagai opsi
    """, body_style))

    story.append(Paragraph("3.2 Menambah Pemasukan", heading2_style))
    income_steps = [
        "1. Klik button '💰 Tambah Pemasukan' atau ketik /income",
        "2. Pilih kategori pemasukan dari menu yang ditampilkan",
        "3. Masukkan jumlah pemasukan (angka saja)",
        "4. Tekan Enter atau kirim pesan",
        "5. Bot akan menampilkan konfirmasi dan alert sukses",
        "6. Klik 'Tambah Lagi' untuk menambah lagi atau pilihan lainnya"
    ]
    for step in income_steps:
        story.append(Paragraph(step, body_style))

    story.append(Paragraph("3.3 Menambah Pengeluaran", heading2_style))
    expense_steps = [
        "1. Klik button '💸 Tambah Pengeluaran' atau ketik /expense",
        "2. Pilih kategori pengeluaran dari menu",
        "3. Masukkan jumlah pengeluaran",
        "4. Tekan Enter",
        "5. Tunggu konfirmasi dari bot",
        "6. Pilih aksi selanjutnya dari quick action menu"
    ]
    for step in expense_steps:
        story.append(Paragraph(step, body_style))

    story.append(Paragraph("3.4 Melihat Laporan Keuangan", heading2_style))
    report_steps = [
        "1. Klik button '📊 Laporan' atau ketik /report",
        "2. Pilih periode: 'Hari Ini', 'Minggu Ini', atau 'Bulan Ini'",
        "3. Bot akan menampilkan laporan dengan format:",
        "   • Total Pemasukan",
        "   • Total Pengeluaran",
        "   • Saldo Bersih",
        "   • Rincian per Kategori"
    ]
    for step in report_steps:
        story.append(Paragraph(step, body_style))

    story.append(Paragraph("3.5 Melihat Riwayat Transaksi", heading2_style))
    story.append(Paragraph("""
    Klik button '📋 Riwayat' atau ketik /history untuk melihat daftar lengkap semua transaksi
    yang telah dicatat sebelumnya.
    """, body_style))

    story.append(Paragraph("3.6 Mengelola Data", heading2_style))
    story.append(Paragraph("""
    Akses menu manajemen dengan ketik /manage untuk mendapatkan opsi lengkap pengelolaan data
    termasuk view, search, edit, dan delete transaksi.
    """, body_style))

    story.append(Paragraph("3.7 Perintah Bantuan", heading2_style))
    story.append(Paragraph("""
    Ketik /help untuk melihat daftar semua perintah yang tersedia dan penjelasan singkatnya.
    """, body_style))

    story.append(PageBreak())

    # 4. Struktur Database
    story.append(Paragraph("4. Struktur Database", heading1_style))

    story.append(Paragraph("4.1 Tabel telegram_users", heading2_style))
    story.append(Paragraph("""
    Menyimpan informasi setiap user yang terhubung dengan bot Telegram.
    """, body_style))

    users_fields = [
        ["id", "Primary Key", "Integer"],
        ["telegram_id", "Unique Telegram ID", "Long Integer"],
        ["first_name", "Nama depan user", "String"],
        ["last_name", "Nama belakang user", "String"],
        ["username", "Username Telegram", "String"],
        ["phone_number", "Nomor telepon", "String"],
        ["currency", "Mata uang (default: IDR)", "String"],
        ["state", "JSON - State management", "JSON"],
        ["is_active", "Status user aktif", "Boolean"],
        ["has_full_access", "Akses penuh", "Boolean"],
        ["view_mode", "Mode tampilan", "String"],
        ["created_at", "Waktu pembuatan", "Timestamp"],
        ["updated_at", "Waktu update terakhir", "Timestamp"]
    ]

    users_table = Table(users_fields, colWidths=[1.5*inch, 2.5*inch, 1.5*inch])
    users_table.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#d9e8f5')),
        ('TEXTCOLOR', (0, 0), (-1, -1), colors.black),
        ('ALIGN', (0, 0), (-1, -1), 'LEFT'),
        ('FONTNAME', (0, 0), (-1, 0), 'Helvetica-Bold'),
        ('FONTSIZE', (0, 0), (-1, -1), 9),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
        ('GRID', (0, 0), (-1, -1), 1, colors.grey)
    ]))
    story.append(users_table)

    story.append(Spacer(1, 0.2*inch))
    story.append(Paragraph("4.2 Tabel transactions", heading2_style))
    story.append(Paragraph("""
    Menyimpan setiap transaksi (pemasukan dan pengeluaran) dari setiap user.
    """, body_style))

    transactions_fields = [
        ["id", "Primary Key", "Integer"],
        ["telegram_user_id", "Foreign Key ke users", "Integer"],
        ["category_id", "Foreign Key ke categories", "Integer"],
        ["type", "income / expense", "String"],
        ["amount", "Jumlah transaksi", "Decimal(15,2)"],
        ["description", "Deskripsi optional", "Text"],
        ["photo_path", "Path foto (optional)", "String"],
        ["transaction_date", "Tanggal transaksi", "Date"],
        ["created_at", "Timestamp pembuatan", "Timestamp"],
        ["updated_at", "Timestamp update", "Timestamp"]
    ]

    trans_table = Table(transactions_fields, colWidths=[1.5*inch, 2.5*inch, 1.5*inch])
    trans_table.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#d9e8f5')),
        ('TEXTCOLOR', (0, 0), (-1, -1), colors.black),
        ('ALIGN', (0, 0), (-1, -1), 'LEFT'),
        ('FONTNAME', (0, 0), (-1, 0), 'Helvetica-Bold'),
        ('FONTSIZE', (0, 0), (-1, -1), 9),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
        ('GRID', (0, 0), (-1, -1), 1, colors.grey)
    ]))
    story.append(trans_table)

    story.append(Spacer(1, 0.2*inch))
    story.append(Paragraph("4.3 Tabel categories", heading2_style))
    story.append(Paragraph("""
    Menyimpan kategori untuk pemasukan dan pengeluaran.
    """, body_style))

    categories_fields = [
        ["id", "Primary Key", "Integer"],
        ["telegram_user_id", "Foreign Key (custom per user)", "Integer"],
        ["name", "Nama kategori", "String"],
        ["type", "income / expense", "String"],
        ["icon", "Emoji/icon", "String"],
        ["created_at", "Timestamp", "Timestamp"],
        ["updated_at", "Timestamp", "Timestamp"]
    ]

    cat_table = Table(categories_fields, colWidths=[1.5*inch, 2.5*inch, 1.5*inch])
    cat_table.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#d9e8f5')),
        ('TEXTCOLOR', (0, 0), (-1, -1), colors.black),
        ('ALIGN', (0, 0), (-1, -1), 'LEFT'),
        ('FONTNAME', (0, 0), (-1, 0), 'Helvetica-Bold'),
        ('FONTSIZE', (0, 0), (-1, -1), 9),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
        ('GRID', (0, 0), (-1, -1), 1, colors.grey)
    ]))
    story.append(cat_table)

    story.append(Spacer(1, 0.2*inch))
    story.append(Paragraph("4.4 Tabel reports", heading2_style))
    story.append(Paragraph("""
    Menyimpan laporan keuangan yang telah dibuat (untuk audit trail dan tracking).
    """, body_style))

    reports_fields = [
        ["id", "Primary Key", "Integer"],
        ["telegram_user_id", "Foreign Key ke users", "Integer"],
        ["period_type", "day / week / month", "String"],
        ["start_date", "Tanggal mulai periode", "Date"],
        ["end_date", "Tanggal akhir periode", "Date"],
        ["total_income", "Total pemasukan", "Decimal(15,2)"],
        ["total_expense", "Total pengeluaran", "Decimal(15,2)"],
        ["net_balance", "Saldo bersih", "Decimal(15,2)"],
        ["details", "JSON - Rincian per kategori", "JSON"],
        ["created_at", "Timestamp", "Timestamp"]
    ]

    rep_table = Table(reports_fields, colWidths=[1.5*inch, 2.5*inch, 1.5*inch])
    rep_table.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#d9e8f5')),
        ('TEXTCOLOR', (0, 0), (-1, -1), colors.black),
        ('ALIGN', (0, 0), (-1, -1), 'LEFT'),
        ('FONTNAME', (0, 0), (-1, 0), 'Helvetica-Bold'),
        ('FONTSIZE', (0, 0), (-1, -1), 9),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
        ('GRID', (0, 0), (-1, -1), 1, colors.grey)
    ]))
    story.append(rep_table)

    story.append(Spacer(1, 0.2*inch))
    story.append(Paragraph("4.5 Diagram Relasi Database", heading2_style))
    story.append(Paragraph("""
    <b>TelegramUser</b><br/>
    ├── hasMany → Transaction<br/>
    ├── hasMany → Report<br/>
    └── hasMany → Category<br/>
    <br/>
    <b>Category</b><br/>
    └── hasMany → Transaction<br/>
    <br/>
    <b>Transaction</b><br/>
    ├── belongsTo → TelegramUser<br/>
    └── belongsTo → Category<br/>
    <br/>
    <b>Report</b><br/>
    └── belongsTo → TelegramUser
    """, body_style))

    story.append(PageBreak())

    # 5. Flow Aplikasi
    story.append(Paragraph("5. Flow Aplikasi", heading1_style))

    story.append(Paragraph("5.1 Flow Umum Aplikasi", heading2_style))
    story.append(Paragraph("""
    <b>Webhook Flow:</b><br/>
    1. User mengirim pesan ke bot di Telegram<br/>
    2. Telegram mengirim update ke webhook (API endpoint)<br/>
    3. TelegramWebhookController menerima request<br/>
    4. TelegramService memproses update<br/>
    5. Service menjalankan logic yang sesuai<br/>
    6. Database diupdate jika diperlukan<br/>
    7. Response dikirim kembali ke user via Telegram API
    """, body_style))

    story.append(Paragraph("5.2 Flow Tambah Pemasukan", heading2_style))
    story.append(Paragraph("""
    <b>Step 1: User memilih 'Tambah Pemasukan'</b><br/>
    • User state di-set: {action: 'add_income', step: 1}<br/>
    • Bot menampilkan menu kategori pemasukan<br/>
    <br/>
    <b>Step 2: User memilih kategori</b><br/>
    • User state di-set: {action: 'add_income', step: 2, category_id: X}<br/>
    • Bot meminta input jumlah<br/>
    <br/>
    <b>Step 3: User input jumlah</b><br/>
    • Validasi input (harus numeric, positif)<br/>
    • Create Transaction record di database<br/>
    • State di-clear<br/>
    • Kirim alert sukses<br/>
    • Tampilkan quick action menu
    """, body_style))

    story.append(Paragraph("5.3 Flow Generate Laporan", heading2_style))
    story.append(Paragraph("""
    <b>Step 1: User meminta laporan</b><br/>
    • Bot menampilkan menu pilihan periode<br/>
    <br/>
    <b>Step 2: User memilih periode</b><br/>
    • Query database untuk transactions dalam periode<br/>
    • Group by kategori<br/>
    • Calculate: total income, total expense, net balance<br/>
    <br/>
    <b>Step 3: Generate dan kirim laporan</b><br/>
    • Create Report record untuk audit trail<br/>
    • Format laporan dengan rincian per kategori<br/>
    • Kirim ke user dengan inline buttons untuk aksi lanjutan
    """, body_style))

    story.append(Paragraph("5.4 State Management", heading2_style))
    story.append(Paragraph("""
    Aplikasi menggunakan JSON state field di TelegramUser untuk tracking multi-step flows:<br/>
    <br/>
    <b>Contoh State:</b><br/>
    {<br/>
    &nbsp;&nbsp;"action": "add_income",<br/>
    &nbsp;&nbsp;"step": 2,<br/>
    &nbsp;&nbsp;"category_id": 1<br/>
    }<br/>
    <br/>
    Saat user input diterima, service memeriksa state untuk menentukan aksi berikutnya.
    """, body_style))

    story.append(PageBreak())

    # 6. Setup & Deployment
    story.append(Paragraph("6. Setup & Deployment", heading1_style))

    story.append(Paragraph("6.1 Prerequisite", heading2_style))
    prereqs = [
        "• PHP 8.2 atau lebih tinggi",
        "• MySQL Server",
        "• Composer (PHP Package Manager)",
        "• Telegram Bot Token (dari @BotFather)",
        "• ngrok (untuk development - webhook tunneling)",
        "• Git (untuk version control)"
    ]
    for prereq in prereqs:
        story.append(Paragraph(prereq, body_style))

    story.append(Paragraph("6.2 Setup Database", heading2_style))
    story.append(Paragraph("""
    <b>1. Create database:</b><br/>
    mysql -u root -e "CREATE DATABASE laporan_uang_masuk CHARACTER SET utf8mb4;"<br/>
    <br/>
    <b>2. Update .env:</b><br/>
    DB_CONNECTION=mysql<br/>
    DB_HOST=127.0.0.1<br/>
    DB_PORT=3306<br/>
    DB_DATABASE=laporan_uang_masuk<br/>
    DB_USERNAME=root<br/>
    DB_PASSWORD=<br/>
    <br/>
    <b>3. Run migrations:</b><br/>
    php artisan migrate<br/>
    <br/>
    <b>4. Seed categories:</b><br/>
    php artisan db:seed CategorySeeder
    """, body_style))

    story.append(Paragraph("6.3 Setup Telegram Bot", heading2_style))
    story.append(Paragraph("""
    <b>1. Buat bot via @BotFather di Telegram:</b><br/>
    • Kirim /newbot<br/>
    • Follow instruksi untuk membuat bot baru<br/>
    • Dapatkan bot token<br/>
    <br/>
    <b>2. Update .env:</b><br/>
    TELEGRAM_BOT_TOKEN=your_bot_token_here<br/>
    TELEGRAM_WEBHOOK_TOKEN=your_secret_webhook_token<br/>
    APP_URL=https://your_ngrok_url<br/>
    <br/>
    <b>3. Setup webhook:</b><br/>
    php artisan telegram:setup-webhook
    """, body_style))

    story.append(Paragraph("6.4 Development Setup dengan ngrok", heading2_style))
    story.append(Paragraph("""
    <b>Terminal 1 - Jalankan ngrok:</b><br/>
    cd path/to/ngrok<br/>
    ./ngrok http 8000<br/>
    <br/>
    <b>Terminal 2 - Jalankan Laravel Server:</b><br/>
    cd /path/to/project<br/>
    php artisan serve --host=0.0.0.0 --port=8000<br/>
    <br/>
    <b>Terminal 3 - Setup webhook:</b><br/>
    php artisan telegram:setup-webhook<br/>
    <br/>
    <b>Catatan:</b> ngrok URL akan berubah setiap restart. Update .env dan jalankan setup-webhook lagi.
    """, body_style))

    story.append(Paragraph("6.5 Production Deployment", heading2_style))
    story.append(Paragraph("""
    <b>Checklist:</b><br/>
    ✅ Update .env dengan bot token baru<br/>
    ✅ Set APP_ENV=production<br/>
    ✅ Set APP_DEBUG=false<br/>
    ✅ Gunakan domain yang valid (bukan ngrok)<br/>
    ✅ Setup SSL/HTTPS certificate<br/>
    ✅ Run: php artisan config:cache<br/>
    ✅ Run: php artisan route:cache<br/>
    ✅ Run: php artisan telegram:setup-webhook<br/>
    ✅ Monitor logs dengan: php artisan pail
    """, body_style))

    story.append(PageBreak())

    # 7. Troubleshooting
    story.append(Paragraph("7. Guide Troubleshooting", heading1_style))

    story.append(Paragraph("7.1 Bot Tidak Merespons", heading2_style))
    story.append(Paragraph("""
    <b>Penyebab Umum & Solusi:</b><br/>
    <br/>
    <b>1. Ngrok tidak running</b><br/>
    Solusi: Pastikan terminal ngrok tetap terbuka dan running<br/>
    <br/>
    <b>2. Webhook URL salah</b><br/>
    Solusi: Run php artisan telegram:setup-webhook setelah update APP_URL<br/>
    <br/>
    <b>3. Webhook token mismatch</b><br/>
    Solusi: Update TELEGRAM_WEBHOOK_TOKEN di .env dan setup-webhook lagi<br/>
    <br/>
    <b>4. Database connection error</b><br/>
    Solusi: Cek DB credentials di .env dan pastikan MySQL running<br/>
    <br/>
    <b>5. Bot token expired/invalid</b><br/>
    Solusi: Dapatkan bot token baru dari @BotFather
    """, body_style))

    story.append(Paragraph("7.2 Debugging Webhook", heading2_style))
    story.append(Paragraph("""
    <b>1. Manual webhook test dengan curl:</b><br/>
    curl -X POST http://localhost:8000/api/telegram/webhook \\<br/>
    &nbsp;&nbsp;-H "X-Telegram-Bot-API-Secret-Token: webhook_token" \\<br/>
    &nbsp;&nbsp;-H "Content-Type: application/json" \\<br/>
    &nbsp;&nbsp;-d '{...json payload...}'<br/>
    <br/>
    <b>2. Check webhook status via Telegram API:</b><br/>
    curl -s https://api.telegram.org/bot{TOKEN}/getWebhookInfo | jq .<br/>
    <br/>
    <b>3. Lihat logs:</b><br/>
    php artisan pail<br/>
    tail -f storage/logs/laravel.log
    """, body_style))

    story.append(Paragraph("7.3 Database Issues", heading2_style))
    story.append(Paragraph("""
    <b>1. Reset migrations:</b><br/>
    php artisan migrate:reset<br/>
    php artisan migrate<br/>
    php artisan db:seed<br/>
    <br/>
    <b>2. Check data di Tinker:</b><br/>
    php artisan tinker<br/>
    >>> App\\Models\\TelegramUser::all();<br/>
    >>> App\\Models\\Transaction::all();<br/>
    <br/>
    <b>3. Clear cache:</b><br/>
    php artisan cache:clear<br/>
    php artisan config:clear
    """, body_style))

    story.append(PageBreak())

    # 8. Keamanan & Best Practices
    story.append(Paragraph("8. Keamanan & Best Practices", heading1_style))

    story.append(Paragraph("8.1 Keamanan Webhook", heading2_style))
    story.append(Paragraph("""
    <b>1. Secret Token Verification</b><br/>
    Setiap webhook request dari Telegram harus memiliki header X-Telegram-Bot-API-Secret-Token
    yang sesuai. Aplikasi melakukan verifikasi ini sebelum memproses request.<br/>
    <br/>
    <b>2. HTTPS Requirement</b><br/>
    Webhook hanya bekerja dengan HTTPS, bukan HTTP. Pastikan domain Anda memiliki SSL certificate yang valid.<br/>
    <br/>
    <b>3. Environment Variables</b><br/>
    Jangan hardcode bot token atau credentials di source code. Gunakan .env file dan jangan commit ke repo.
    """, body_style))

    story.append(Paragraph("8.2 Data Protection", heading2_style))
    story.append(Paragraph("""
    <b>1. Input Validation</b><br/>
    Semua input user divalidasi sebelum disimpan ke database. Amount harus numeric dan positif.<br/>
    <br/>
    <b>2. SQL Injection Prevention</b><br/>
    Menggunakan Eloquent ORM yang melakukan parameter binding otomatis, mencegah SQL injection.<br/>
    <br/>
    <b>3. Rate Limiting</b><br/>
    Pertimbangkan menambahkan rate limiting untuk mencegah abuse.<br/>
    <br/>
    <b>4. Data Privacy</b><br/>
    User data disimpan dengan aman di database. Jangan share credentials dengan orang lain.
    """, body_style))

    story.append(Paragraph("8.3 Best Practices", heading2_style))
    best_practices = [
        "✅ Selalu gunakan transactions untuk operasi penting",
        "✅ Validate semua input dari user",
        "✅ Gunakan encryption untuk data sensitif jika diperlukan",
        "✅ Regular backup database",
        "✅ Monitor error logs secara berkala",
        "✅ Update dependencies dan frameworks secara regular",
        "✅ Jangan expose bot token atau webhook secret",
        "✅ Gunakan strong passwords untuk database",
        "✅ Test webhook sebelum production",
        "✅ Document semua custom modifications"
    ]
    for practice in best_practices:
        story.append(Paragraph(practice, body_style))

    story.append(Paragraph("8.4 Monitoring & Maintenance", heading2_style))
    story.append(Paragraph("""
    <b>1. Regular Backups</b><br/>
    Buat backup database secara regular. Minim 1x per hari atau sesuai kebutuhan.<br/>
    <br/>
    <b>2. Log Monitoring</b><br/>
    Monitor application logs untuk mendeteksi errors dan anomalies:<br/>
    php artisan pail<br/>
    <br/>
    <b>3. Database Maintenance</b><br/>
    Optimize tables secara berkala untuk memastikan performance optimal:<br/>
    OPTIMIZE TABLE transactions, reports, categories, telegram_users;<br/>
    <br/>
    <b>4. Update Dependencies</b><br/>
    Jalankan composer update secara berkala untuk security patches:
    <br/>
    composer update
    """, body_style))

    story.append(PageBreak())

    # Penutup
    story.append(Spacer(1, 1*inch))
    story.append(Paragraph("Kesimpulan", heading1_style))
    story.append(Paragraph("""
    <b>Financial Tracker Telegram Bot</b> adalah solusi lengkap untuk mengelola keuangan pribadi
    melalui Telegram. Dengan fitur-fitur yang komprehensif dan antarmuka yang user-friendly,
    aplikasi ini memudahkan pengguna untuk melacak setiap transaksi keuangan mereka.<br/>
    <br/>
    Dokumentasi ini mencakup semua aspek aplikasi mulai dari cara penggunaan hingga deployment
    dan troubleshooting. Untuk pertanyaan lebih lanjut atau bantuan teknis, silakan merujuk ke
    dokumentasi dalam project atau hubungi tim development.<br/>
    <br/>
    <b>Selamat menggunakan Financial Tracker! Happy Tracking! 💰📊</b>
    """, body_style))

    story.append(Spacer(1, 0.5*inch))
    story.append(Paragraph(f"<i>Dokumentasi dibuat: {datetime.now().strftime('%d %B %Y %H:%M:%S')}</i>", styles['Normal']))

    # Build PDF
    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"✅ PDF Documentation berhasil dibuat: {output_path}")
    return output_path

if __name__ == "__main__":
    generate_pdf()
