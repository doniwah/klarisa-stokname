<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name');
            $table->string('serial')->unique();
            $table->string('category');
            $table->string('source')->default('Pembelian');
            $table->string('date')->nullable();
            $table->string('status')->default('Tersedia'); // Tersedia, Perlu diperiksa, Dalam perbaikan, Dipinjam
            $table->string('icon')->default('▣');
            $table->integer('stock')->default(1);
            $table->text('photo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
