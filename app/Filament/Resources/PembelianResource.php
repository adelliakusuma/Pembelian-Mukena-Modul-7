<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PembelianResource\Pages;
use App\Filament\Resources\PembelianResource\RelationManagers;
use App\Models\Pembelian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

// tambahan
use Filament\Forms\Components\Wizard; //untuk menggunakan wizard
use Filament\Forms\Components\TextInput; //untuk penggunaan text input
use Filament\Forms\Components\DateTimePicker; //untuk penggunaan date time picker
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select; //untuk penggunaan select
use Filament\Forms\Components\Repeater; //untuk penggunaan repeater
use Filament\Tables\Columns\TextColumn; //untuk tampilan tabel
use Filament\Forms\Components\Placeholder; //untuk menggunakan text holder
use Filament\Forms\Get; //menggunakan get 
use Filament\Forms\Set; //menggunakan set 
use Filament\Forms\Components\Hidden; //menggunakan hidden field
use Filament\Tables\Filters\SelectFilter; //untuk menambahkan filter

// models
use App\Models\PembelianBarang;
use App\Models\Barang;
use App\Models\PembayaranPembelian;

// DB
use Illuminate\Support\Facades\DB;

class PembelianResource extends Resource
{
    protected static ?string $model = Pembelian::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Pembelian';

    protected static ?string $navigationGroup = 'Transaksi';

    // ===================== FORM =====================
    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                Wizard::make([

                    // ================= STEP 1 =================
                    Wizard\Step::make('Pembelian')
                        ->schema([
                            Forms\Components\Section::make('Faktur')
                                ->schema([

                                    TextInput::make('no_faktur')
                                        ->default(fn () => Pembelian::getKodeFaktur())
                                        ->readonly()
                                        ->required(),

                                    DateTimePicker::make('tgl')
                                        ->default(now()),

                                    TextInput::make('supplier')
                                        ->label('Supplier'),

                                    TextInput::make('tagihan')
                                        ->default(0)
                                        ->hidden(),

                                    TextInput::make('status')
                                        ->default('beli')
                                        ->hidden(),

                                ])->columns(3),
                        ]),

                    // ================= STEP 2 =================
                    Wizard\Step::make('Pilih Barang')
                        ->schema([

                            Repeater::make('items')
                                ->relationship('pembelianBarang')
                                ->schema([

                                    Select::make('barang_id')
                                        ->label('Barang')
                                        ->options(Barang::pluck('nama_barang', 'id'))
                                        ->required()
                                        ->reactive()
                                        ->searchable()
                                        ->afterStateUpdated(function ($state, $set) {
                                            $barang = Barang::find($state);
                                            $set('harga_beli', $barang ? $barang->harga_barang : 0);
                                        }),

                                    TextInput::make('harga_beli')
                                        ->label('Harga Beli')
                                        ->numeric()
                                        ->readonly(),

                                    TextInput::make('jml')
                                        ->label('Jumlah')
                                        ->default(1)
                                        ->reactive()
                                        ->afterStateUpdated(function ($get, $set) {
                                            $total = collect($get('items'))
                                                ->sum(fn ($item) =>
                                                    ($item['harga_beli'] ?? 0) *
                                                    ($item['jml'] ?? 0)
                                                );

                                            $set('../../tagihan', $total);
                                        }),

                                    DatePicker::make('tgl')
                                        ->default(today())
                                        ->required(),

                                ])
                                ->columns(4)
                                ->addable()
                                ->deletable()
                                ->reorderable()
                                ->minItems(1)
                                ->required(),

                            // tombol proses
                            Forms\Components\Actions::make([
                                Forms\Components\Actions\Action::make('Proses')
                                    ->action(function ($get) {

                                        $pembelian = Pembelian::updateOrCreate(
                                            ['no_faktur' => $get('no_faktur')],
                                            [
                                                'tgl' => $get('tgl'),
                                                'supplier' => $get('supplier'),
                                                'status' => 'beli',
                                                'tagihan' => 0
                                            ]
                                        );

                                        foreach ($get('items') as $item) {

                                            PembelianBarang::updateOrCreate(
                                                [
                                                    'pembelian_id' => $pembelian->id,
                                                    'barang_id' => $item['barang_id']
                                                ],
                                                [
                                                    'harga_beli' => $item['harga_beli'],
                                                    'jml' => $item['jml'],
                                                    'tgl' => $item['tgl'],
                                                ]
                                            );

                                            // 🔥 TAMBAH STOK
                                            $barang = Barang::find($item['barang_id']);
                                            if ($barang) {
                                                $barang->increment('stok', $item['jml']);
                                            }
                                        }

                                        // hitung total
                                        $total = PembelianBarang::where('pembelian_id', $pembelian->id)
                                            ->sum(DB::raw('harga_beli * jml'));

                                        $pembelian->update(['tagihan' => $total]);
                                    })
                                    ->label('Proses')
                                    ->color('primary'),
                            ]),

                        ]),

                    // ================= STEP 3 =================
                    Wizard\Step::make('Pembayaran')
                        ->schema([
                            Placeholder::make('Tabel Pembayaran')
                                ->content(fn (Get $get) =>view('filament.components.pembelian-table', [
                                        'data' => Pembelian::where('no_faktur', $get('no_faktur'))->get()
                                    ])
                                ),
                        ]),
                ])->columnSpan(3)

            ]);
    }

    // ===================== TABLE =====================
    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('no_faktur')
                    ->label('No Faktur')
                    ->searchable(),

                TextColumn::make('supplier')
                    ->label('Supplier')
                    ->searchable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'beli' => 'success',
                        default => 'warning',
                    }),

                TextColumn::make('tagihan')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => rupiah($state))
                    ->alignment('end'),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime(),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'beli' => 'Pembelian',
                    ])
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPembelians::route('/'),
            'create' => Pages\CreatePembelian::route('/create'),
            'edit' => Pages\EditPembelian::route('/{record}/edit'),
        ];
    }
}
