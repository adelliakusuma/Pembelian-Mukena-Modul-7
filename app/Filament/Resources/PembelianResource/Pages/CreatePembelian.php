<?php

namespace App\Filament\Resources\PembelianResource\Pages;

use App\Filament\Resources\PembelianResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

// model
use App\Models\Pembelian;
use App\Models\PembelianBarang;
use App\Models\PembayaranPembelian;

// DB
use Illuminate\Support\Facades\DB;

// notifikasi
use Filament\Notifications\Notification;

class CreatePembelian extends CreateRecord
{
    protected static string $resource = PembelianResource::class;

    // ===================== DEFAULT STATUS =====================
    protected function beforeCreate(): void
    {
        $this->data['status'] = $this->data['status'] ?? 'beli';
    }

    // ===================== BUTTON ACTION =====================
    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('bayar')
                ->label('Bayar')
                ->color('success')
                ->action(fn () => $this->simpanPembayaran())
                ->requiresConfirmation()
                ->modalHeading('Konfirmasi Pembayaran')
                ->modalDescription('Apakah Anda yakin ingin menyimpan pembayaran pembelian ini?')
                ->modalButton('Ya, Bayar'),
        ];
    }

    // ===================== SIMPAN PEMBAYARAN =====================
    protected function simpanPembayaran()
    {
        // ambil data pembelian
        $pembelian = $this->record ?? Pembelian::latest()->first();

        // simpan ke tabel pembayaran pembelian
        PembayaranPembelian::create([
            'pembelian_id' => $pembelian->id,
            'tgl_bayar'    => now(),
            'jenis_pembayaran' => 'tunai',
            'gross_amount' => $pembelian->tagihan,
        ]);

        // update status pembelian
        $pembelian->update([
            'status' => 'dibayar'
        ]);

        // notifikasi sukses
        Notification::make()
            ->title('Pembayaran Pembelian Berhasil!')
            ->success()
            ->send();
    }
}