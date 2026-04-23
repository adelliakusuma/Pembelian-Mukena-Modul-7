<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pembelian_barang', function (Blueprint $table) {
            $table->id();

            // relasi ke tabel pembelian
            $table->foreignId('pembelian_id')->constrained('pembelian')->onDelete('cascade');
            // relasi ke tabel barang
            $table->foreignId('barang_id')->constrained('barang')->onDelete('cascade');
            $table->integer('harga_beli');
            $table->integer('jml');
            $table->date('tgl');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembelian_barang');
    }
};