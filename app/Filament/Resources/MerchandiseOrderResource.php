<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MerchandiseOrderResource\Pages;
use App\Models\MerchandiseOrder;
use App\Services\BackendApiClient;
use App\Services\WhatsAppLinkService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MerchandiseOrderResource extends Resource
{
    protected static ?string $model = MerchandiseOrder::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static string | UnitEnum | null $navigationGroup = 'Inventaris & Kesekretariatan';

    protected static ?string $navigationLabel = 'Pesanan Dira Store';

    protected static ?string $modelLabel = 'Pesanan Dira Store';

    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $count = MerchandiseOrder::whereIn('payment_status', ['pending', 'awaiting_verification'])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('order_code')->label('Kode Pesanan')->disabled(),
            Select::make('merchandise_product_id')->label('Produk')->relationship('product', 'name')->required(),
            TextInput::make('buyer_name')->label('Nama Pembeli')->required(),
            TextInput::make('buyer_nim')->label('NIM'),
            TextInput::make('buyer_email')->label('Email')->email()->required(),
            TextInput::make('buyer_phone')->label('WhatsApp')->required(),
            TextInput::make('size')->label('Ukuran'),
            TextInput::make('quantity')->label('Jumlah')->numeric()->minValue(1)->required(),
            TextInput::make('total_amount')->label('Total (Rp)')->numeric()->minValue(0)->prefix('Rp')->required(),
            Select::make('payment_status')
                ->label('Status Pembayaran')
                ->options([
                    'pending' => 'Menunggu Pembayaran',
                    'awaiting_verification' => 'Menunggu Verifikasi',
                    'paid' => 'Lunas',
                    'failed' => 'Gagal',
                    'expired' => 'Kedaluwarsa',
                ])
                ->disableOptionWhen(fn (string $value, ?MerchandiseOrder $record): bool => $value === 'paid' && $record?->payment_status !== 'paid')
                ->helperText('Gunakan tombol Verifikasi Lunas di tabel agar stok produk berkurang & transaksi arus kas tercatat otomatis.')
                ->required(),
            Select::make('order_status')->label('Status Pesanan')->options([
                'processing' => 'Diproses',
                'ready_pickup' => 'Siap Diambil di Sekre',
                'completed' => 'Selesai Diambil',
                'cancelled' => 'Dibatalkan',
            ])->required(),
            FileUpload::make('proof_image')
                ->label('Bukti Transfer')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->disk('public')
                ->openable()
                ->downloadable()
                ->directory('dira-store-proofs')
                ->columnSpanFull(),
            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_code')->label('Kode')->fontFamily('mono')->searchable()->weight('bold'),
                TextColumn::make('buyer_name')->label('Pembeli')->searchable()->description(fn (MerchandiseOrder $r) => $r->buyer_nim),
                TextColumn::make('product.name')->label('Produk')->limit(24)->description(fn (MerchandiseOrder $r) => ($r->size ? "Uk. {$r->size} · " : '') . "{$r->quantity} pcs"),
                TextColumn::make('total_amount')->label('Total')->money('IDR', locale: 'id'),
                ImageColumn::make('proof_image')->label('Bukti')->disk('public')->height(34),
                TextColumn::make('payment_status')->label('Bayar')->badge()->color(fn (string $state) => match ($state) {
                    'paid' => 'success',
                    'awaiting_verification' => 'info',
                    'pending' => 'warning',
                    default => 'danger',
                }),
                TextColumn::make('order_status')->label('Pengambilan')->badge()->color(fn (string $state) => match ($state) {
                    'completed' => 'success',
                    'ready_pickup' => 'info',
                    'processing' => 'warning',
                    default => 'danger',
                }),
            ])
            ->filters([
                SelectFilter::make('payment_status')->options([
                    'pending' => 'Menunggu Bayar',
                    'awaiting_verification' => 'Perlu Verifikasi',
                    'paid' => 'Lunas',
                ]),
            ])
            ->recordActions([
                Action::make('approve_paid')
                    ->label('Verifikasi Lunas')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Tandai pesanan LUNAS, kurangi stok produk, dan catat otomatis pemasukan ke Dana & RAPBO?')
                    ->visible(fn (MerchandiseOrder $r) => $r->payment_status !== 'paid' && (auth()->user()?->can('Update:MerchandiseOrder') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:MerchandiseOrder') ?? false)
                    ->action(function (MerchandiseOrder $r): void {
                        BackendApiClient::post("store/orders/{$r->id}/approve");
                        Notification::make()->title("Pesanan {$r->order_code} LUNAS & tercatat di Arus Kas!")->success()->send();
                    }),
                Action::make('wa')
                    ->label('WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->url(fn (MerchandiseOrder $r) => WhatsAppLinkService::buildUrl($r->buyer_phone, "Halo {$r->buyer_name}, terkait pesanan Dira Store {$r->order_code}."), shouldOpenInNewTab: true),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMerchandiseOrders::route('/'),
        ];
    }
}
