<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('Warehouse Stock Audit Guide')]
#[Description('Panduan audit gudang terstruktur untuk memeriksa ketidaksesuaian stok, barang perlu pemeriksaan, dan rekomendasi pemeliharaan.')]
class WarehouseAuditPrompt extends Prompt
{
    /**
     * Handle the prompt request.
     */
    public function handle(Request $request): Response
    {
        $focus = $request->get('focus', 'all');

        $prompt = <<<EOT
Anda adalah auditor logistik gudang profesional untuk aplikasi Stockroom.
Tugas Anda adalah melakukan audit menyeluruh terhadap data inventory gudang dengan fokus: "{$focus}".

Langkah kerja:
1. Gunakan tool `get_inventory_summary` untuk memperoleh gambaran umum kesehatan stok gudang.
2. Gunakan tool `search_inventory` dengan status 'Perlu diperiksa' atau 'Dalam perbaikan' untuk mendeteksi barang bermasalah.
3. Analisis apakah ada potensi penyusutan aset atau selisih stok fisik versus sistem.
4. Buat laporan ringkas mencakup:
   - Ringkasan Metrik Gudang (Total Barang, Siap Digunakan, Dipinjam, Perlu Pemeriksaan).
   - Daftar Aset Kritis yang membutuhkan tindakan segera.
   - Rekomendasi jadwal Stock Opname dan penyesuaian status.
EOT;

        return Response::text($prompt);
    }

    /**
     * Get the prompt's arguments.
     *
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument(
                name: 'focus',
                description: 'Fokus area audit (contoh: "all", "discrepancies", "electronic_assets", "damaged_goods")',
                required: false,
            ),
        ];
    }
}
