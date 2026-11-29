# Stockroom — Inventory & Gudang (Laravel 12 + MCP Architecture)

Sistem manajemen inventaris dan pergudangan modern **Stockroom**, dibangun menggunakan framework **Laravel**, terstruktur rapi dengan memisahkan logika bisnis dari Controller ke **Service Layer**, serta dilengkapi dukungan **Model Context Protocol (MCP)** untuk integrasi AI Agent (Claude, Cursor, ChatGPT, dll).

---

## 🏛️ Arsitektur Sistem

Proyek ini dirancang mengikuti best practices arsitektur berlapis (*Layered Architecture*):

```
┌────────────────────────────────────────────────────────────────────────┐
│                        Entry Points & Delivery                         │
├───────────────────────────────┬────────────────────────────────────────┤
│   HTTP Web / REST API Layer   │       AI / MCP Server Layer            │
│   (Controllers di app/Http)   │       (Servers, Tools di app/Mcp)      │
│   - AuthController            │       - StockroomServer                │
│   - WarehouseController       │       - GetInventorySummaryTool        │
│   - InventoryController       │       - SearchInventoryTool            │
│   - ClientController          │       - RecordIncomingItemTool         │
│   - InvoiceController         │       - UpdateItemStatusTool           │
│   - StocktakeController       │       - RecordStocktakeTool            │
│   - DashboardController       │       - ListClientsTool / CreateInvoice│
└───────────────┬───────────────┴────────────────────┬───────────────────┘
                │ (Dependency Injection)             │ (Dependency Injection)
                ▼                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│                        SERVICE LAYER (Logic)                           │
│                        (Semua di app/Services)                         │
├────────────────────────────────────────────────────────────────────────┤
│ • AuthService: Registrasi, autentikasi, token Sanctum, profil          │
│ • WarehouseService: Manajemen gudang aktif, multi-workspace            │
│ • InventoryService: Pengadaan barang masuk, stok, filter, CSV export   │
│ • ClientService: Data klien & peminjaman barang                        │
│ • InvoiceService: Pembuatan nomor invoice otomatis & penagihan         │
│ • StocktakeService: Rekonsiliasi stok fisik (Stock Opname) & selisih   │
│ • DashboardService: Agregasi metrik KPI, distribusi stok, notifikasi   │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│                     DATABASE / ELOQUENT MODELS                         │
│                           (app/Models)                                 │
├────────────────────────────────────────────────────────────────────────┤
│ Warehouse, Item, ItemHistory, Client, Invoice, Stocktake, Activity, User│
└────────────────────────────────────────────────────────────────────────┘
```

> **Catatan Penting:** Sesuai instruksi, **Controller dibuat sangat tipis (Thin Controller)** hanya untuk menangani validasi request dan format response HTTP. Semua aturan bisnis (*business logic*) dieksekusi di dalam **Service Layer**. MCP Tools juga menginjeksi Service yang sama persis sehingga tidak ada duplikasi kode.

---

## 🤖 Penerapan Model Context Protocol (MCP)

Sistem ini menerapkan paket resmi `laravel/mcp`:
* **Server:** `App\Mcp\Servers\StockroomServer`
* **Route:** `/mcp/stockroom` (didaftarkan di [`routes/ai.php`](routes/ai.php))
* **Tools (`app/Mcp/Tools/`):**
  1. `GetInventorySummaryTool`: Mengambil ringkasan stok gudang, grafik status, dan alert operasional.
  2. `SearchInventoryTool`: Pencarian barang berdasarkan nama, serial number, sumber, kategori, atau status.
  3. `RecordIncomingItemTool`: Pencatatan penerimaan barang baru ke gudang.
  4. `UpdateItemStatusTool`: Pembaruan status ketersediaan atau jumlah unit barang.
  5. `RecordStocktakeTool`: Pencatatan hasil pemeriksaan fisik (Stock Opname) dan pencatatan selisih.
  6. `ListClientsTool`: Menampilkan daftar client dan unit barang yang sedang dipinjam.
  7. `CreateInvoiceTool`: Pembuatan faktur penagihan client.
* **Resources (`app/Mcp/Resources/`):**
  - `InventoryResource`: Mengekspos resource URI `stockroom://inventory` sebagai konteks baca AI.
* **Prompts (`app/Mcp/Prompts/`):**
  - `WarehouseAuditPrompt`: Template prompt untuk AI agent melakukan audit stok dan identifikasi barang rusak.

---

## 🎨 Tampilan Frontend

Frontend disesuaikan 100% dari desain yang sudah ada:
- **Tampilan Utama:** Dilayani melalui Blade view [`resources/views/stockroom.blade.php`](resources/views/stockroom.blade.php) pada route `/`.
- **Fitur Frontend:**
  - Ringkasan / Dashboard dengan kartu KPI, grafik status inventaris, jam WIB real-time, aktivitas terbaru.
  - Barang Masuk (Penerimaan barang dengan upload dokumentasi foto).
  - Daftar Inventory lengkap dengan pencarian real-time, filter kategori, status, dan export CSV.
  - Manajemen Client & tracking barang yang dipinjam.
  - Pembuatan dan pemantauan Invoice penagihan.
  - Stock Opname dengan penghitungan selisih stok otomatis (*real-time difference check*).
  - Multi-Workspace gudang (Gudang Utama, Gudang Jember, Gudang Banyuwangi).
  - Autentikasi Pengguna & Profil Administrator.

---

## 🚀 Cara Menjalankan

### 1. Kebutuhan Sistem
- PHP >= 8.2 (Disarankan PHP 8.3+)
- Composer
- Ekstensi SQLite / PDO SQLite

### 2. Instalasi & Migrasi Database
Database SQLite lokal sudah disiapkan dan diisi data awal (*seed*):
```bash
# Jalankan migrasi dan seeder
php artisan migrate --seed
```

Sistem menyediakan **2 Role Pengguna** secara default:
1. **Administrator (Akses Penuh):**
   - **Email:** `admin@stockroom.id`
   - **Kata Sandi:** `password123`
   - **Hak Akses:** Mengelola seluruh fitur (Inventory, Client, Penagihan Invoice, Stock Opname, Multi-Gudang).

2. **Operator (Operasional & Opname):**
   - **Email:** `operator@stockroom.id`
   - **Kata Sandi:** `password123`
   - **Hak Akses:** Pencatatan Barang Masuk, Stock Opname (pemeriksaan fisik stok), dan pemantauan ketersediaan barang. Fitur penagihan invoice & penambahan client dibatasi khusus untuk Administrator.

### 3. Menjalankan Server Web
```bash
php artisan serve
```
Buka browser di: **http://127.0.0.1:8000**

### 4. Menjalankan Pengujian Otomatis (Automated Tests)
Semua unit & feature test untuk Controller, Service, dan MCP Tools dapat diverifikasi dengan:
```bash
php artisan test
```

---

## 📂 Struktur Direktori Utama

```
app/
├── Http/
│   └── Controllers/
│       ├── AuthController.php
│       ├── ClientController.php
│       ├── DashboardController.php
│       ├── InventoryController.php
│       ├── InvoiceController.php
│       ├── StocktakeController.php
│       ├── WarehouseController.php
│       └── WebController.php
├── Mcp/
│   ├── Prompts/
│   │   └── WarehouseAuditPrompt.php
│   ├── Resources/
│   │   └── InventoryResource.php
│   ├── Servers/
│   │   └── StockroomServer.php
│   └── Tools/
│       ├── CreateInvoiceTool.php
│       ├── GetInventorySummaryTool.php
│       ├── ListClientsTool.php
│       ├── RecordIncomingItemTool.php
│       ├── RecordStocktakeTool.php
│       ├── SearchInventoryTool.php
│       └── UpdateItemStatusTool.php
├── Models/
│   ├── Activity.php
│   ├── Client.php
│   ├── Invoice.php
│   ├── Item.php
│   ├── ItemHistory.php
│   ├── Stocktake.php
│   ├── User.php
│   └── Warehouse.php
└── Services/
    ├── AuthService.php
    ├── ClientService.php
    ├── DashboardService.php
    ├── InventoryService.php
    ├── InvoiceService.php
    ├── StocktakeService.php
    └── WarehouseService.php
```
