<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemHistory;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Users (2 Roles: Administrator & Operator)
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@stockroom.id'],
            [
                'name' => 'Pengguna Admin',
                'password' => Hash::make('password123'),
                'role' => 'Administrator',
            ]
        );

        $operatorUser = User::firstOrCreate(
            ['email' => 'operator@stockroom.id'],
            [
                'name' => 'Budi Operator',
                'password' => Hash::make('password123'),
                'role' => 'Operator',
            ]
        );

        // 2. Warehouses
        $mainWarehouse = Warehouse::firstOrCreate(
            ['slug' => 'jakarta'],
            [
                'name' => 'Gudang Utama',
                'location' => 'Surabaya, Jawa Timur',
                'is_active' => true,
            ]
        );

        $jemberWarehouse = Warehouse::firstOrCreate(
            ['slug' => 'jember'],
            [
                'name' => 'Gudang Jember',
                'location' => 'Jember, Jawa Timur',
                'is_active' => false,
            ]
        );

        $banyuwangiWarehouse = Warehouse::firstOrCreate(
            ['slug' => 'banyuwangi'],
            [
                'name' => 'Gudang Banyuwangi',
                'location' => 'Banyuwangi, Jawa Timur',
                'is_active' => false,
            ]
        );

        // 3. Clients
        $client1 = Client::firstOrCreate(
            ['email' => 'halo@ruangkreatif.id'],
            [
                'name' => 'PT Ruang Kreatif',
                'phone' => '+62 812-3456-7890',
                'address' => 'Jakarta Selatan',
                'status' => 'Aktif',
            ]
        );

        $client2 = Client::firstOrCreate(
            ['email' => 'admin@teknusantara.id'],
            [
                'name' => 'CV Teknologi Nusantara',
                'phone' => '+62 811-2233-4455',
                'address' => 'Bandung',
                'status' => 'Aktif',
            ]
        );

        $client3 = Client::firstOrCreate(
            ['email' => 'kontak@karyadigital.id'],
            [
                'name' => 'Studio Karya Digital',
                'phone' => '+62 813-9988-7766',
                'address' => 'Yogyakarta',
                'status' => 'Aktif',
            ]
        );

        // 4. Initial Items
        $itemsData = [
            [
                'name' => 'Laptop MacBook Pro',
                'serial' => 'Apple M3 Max 14”',
                'category' => 'Elektronik',
                'source' => 'Pembelian',
                'date' => '2026-10-28',
                'exit_date' => null,
                'status' => 'Di Gudang',
                'icon' => '▣',
                'stock' => 8,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => null,
                'history' => [
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Pembelian · 28 Okt 2026'],
                ],
            ],
            [
                'name' => 'Kursi Kerja',
                'serial' => 'Ergohuman Office Chair V2',
                'category' => 'Furniture',
                'source' => 'Vendor',
                'date' => '2026-10-27',
                'exit_date' => null,
                'status' => 'Di Gudang',
                'icon' => '▤',
                'stock' => 15,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => null,
                'history' => [
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Vendor · 27 Okt 2026'],
                ],
            ],
            [
                'name' => 'Monitor',
                'serial' => 'LG UltraWide 29” IPS',
                'category' => 'Elektronik',
                'source' => 'Pembelian',
                'date' => '2026-10-26',
                'exit_date' => null,
                'status' => 'Rusak',
                'icon' => '▣',
                'stock' => 4,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => null,
                'history' => [
                    ['title' => 'Laporan barang rusak', 'detail' => '⚠️ Layar bergaris dan port HDMI kendala · 26 Okt 2026'],
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Pembelian · 26 Okt 2026'],
                ],
            ],
            [
                'name' => 'Mouse Wireless',
                'serial' => 'Logitech MX Master 3S',
                'category' => 'Aksesoris',
                'source' => 'Transfer',
                'date' => '2026-10-25',
                'exit_date' => null,
                'status' => 'Di Gudang',
                'icon' => '◉',
                'stock' => 12,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => null,
                'history' => [
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Transfer · 25 Okt 2026'],
                ],
            ],
            [
                'name' => 'Meja Kantor',
                'serial' => 'Minimalist Wooden Desk 120cm',
                'category' => 'Furniture',
                'source' => 'Vendor',
                'date' => '2026-10-24',
                'exit_date' => null,
                'status' => 'Dalam perbaikan',
                'icon' => '▤',
                'stock' => 6,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => null,
                'history' => [
                    ['title' => 'Pengajuan servis', 'detail' => '🛠 Sedang perbaikan engsel laci dan cat ulang oleh vendor · 25 Okt 2026'],
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Vendor · 24 Okt 2026'],
                ],
            ],
            [
                'name' => 'Tablet PC',
                'serial' => 'Apple iPad Air 11” M2',
                'category' => 'Elektronik',
                'source' => 'Pembelian',
                'date' => '2026-10-23',
                'exit_date' => '2026-10-29',
                'status' => 'Dipinjam',
                'icon' => '▣',
                'stock' => 5,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => $client1->id,
                'history' => [
                    ['title' => 'Barang dipinjam', 'detail' => 'Dipinjamkan kepada PT Ruang Kreatif · Keluar: 29 Okt 2026'],
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Pembelian · 23 Okt 2026'],
                ],
            ],
            [
                'name' => 'Headset Bluetooth',
                'serial' => 'Sony WH-1000XM5 Wireless',
                'category' => 'Aksesoris',
                'source' => 'Vendor',
                'date' => '2026-10-22',
                'exit_date' => null,
                'status' => 'Di Gudang',
                'icon' => '◉',
                'stock' => 9,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => null,
                'history' => [
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Vendor · 22 Okt 2026'],
                ],
            ],
            [
                'name' => 'Proyektor',
                'serial' => 'Epson EB-E01 3300 Lumens',
                'category' => 'Elektronik',
                'source' => 'Pembelian',
                'date' => '2026-10-20',
                'exit_date' => '2026-11-05',
                'status' => 'Keluar',
                'icon' => '▣',
                'stock' => 2,
                'warehouse_id' => $mainWarehouse->id,
                'client_id' => null,
                'history' => [
                    ['title' => 'Barang keluar', 'detail' => 'Barang keluar untuk operasional proyek luar kota · Keluar: 05 Nov 2026'],
                    ['title' => 'Barang masuk', 'detail' => 'Diterima dari Pembelian · 20 Okt 2026'],
                ],
            ],
        ];

        foreach ($itemsData as $itemInfo) {
            $history = $itemInfo['history'];
            unset($itemInfo['history']);

            $item = Item::updateOrCreate(
                ['serial' => $itemInfo['serial']],
                $itemInfo
            );

            foreach ($history as $h) {
                ItemHistory::firstOrCreate([
                    'item_id' => $item->id,
                    'title' => $h['title'],
                    'detail' => $h['detail'],
                ]);
            }
        }

        // 5. Initial Activities
        $activities = [
            [
                'title' => 'Barang masuk',
                'item_name' => 'Laptop',
                'category' => 'Elektronik',
                'label' => 'Di Gudang',
            ],
            [
                'title' => 'Barang masuk',
                'item_name' => 'Kursi Kerja',
                'category' => 'Furniture',
                'label' => 'Di Gudang',
            ],
            [
                'title' => 'Laporan barang rusak',
                'item_name' => 'Monitor',
                'category' => 'Elektronik',
                'label' => 'Rusak',
            ],
            [
                'title' => 'Barang dipinjam',
                'item_name' => 'Tablet PC',
                'category' => 'Elektronik',
                'label' => 'Dipinjam',
            ],
        ];

        foreach ($activities as $act) {
            Activity::firstOrCreate([
                'warehouse_id' => $mainWarehouse->id,
                'title' => $act['title'],
                'item_name' => $act['item_name'],
                'category' => $act['category'],
                'label' => $act['label'],
            ]);
        }

        // 6. Sample Invoice
        $ipadItem = Item::where('serial', 'TAB-2024-0055')->first();
        if ($ipadItem) {
            Invoice::updateOrCreate(
                ['invoice_number' => 'INV-2026-0001'],
                [
                    'client_id' => $client1->id,
                    'total' => 25000000,
                    'status' => 'Belum dibayar',
                    'issue_date' => now()->toDateString(),
                    'due_date' => now()->addDays(14)->toDateString(),
                    'lines' => [
                        [
                            'itemId' => $ipadItem->id,
                            'name' => $ipadItem->name,
                            'icon' => $ipadItem->icon,
                            'quantity' => 2,
                            'price' => 12500000,
                        ],
                    ],
                    'notes' => 'Penyewaan perangkat operasional tim desain PT Ruang Kreatif',
                ]
            );
        }
    }
}
