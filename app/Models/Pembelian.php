<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// untuk tambahan db
use Illuminate\Support\Facades\DB;

class Pembelian extends Model
{
    use HasFactory;

    protected $table = 'pembelian';
    protected $guarded = [];

    public static function getKodeFaktur()
    {
        $sql = "SELECT IFNULL(MAX(no_faktur), 'PB-0000000') as no_faktur FROM pembelian";
        $data = DB::select($sql);

        foreach ($data as $d) {
            $kd = $d->no_faktur;
        }

        $noawal = substr($kd, -7);
        $noakhir = $noawal + 1;

        return 'PB-' . str_pad($noakhir, 7, "0", STR_PAD_LEFT);
    }

     public function pembelianBarang()
    {
        return $this->hasMany(PembelianBarang::class, 'pembelian_id');
    }

    // relasi ke pembayaran
    public function pembayaran()
    {
        return $this->hasMany(PembayaranPembelian::class, 'pembelian_id');
    }
}
