<?php

namespace App\Filament\Resources;

use App\Events\CashDuePaid;
use App\Filament\Resources\CashDueResource\Pages;
use App\Models\Cabinet;
use App\Models\CashDue;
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
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CashDueResource extends Resource
{
    protected static ?string $model = CashDue::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-credit-card';

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan & Kas';

    protected static ?string $navigationLabel = 'Monitoring Iuran Kas';

    protected static ?string $modelLabel = 'Iuran Kas Bulanan';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $activeCabinet = Cabinet::active();
        $unpaid = CashDue::where('status', 'unpaid')
            ->when($activeCabinet, fn ($q) => $q->where('cabinet_id', $activeCabinet->id))
            ->count();

        return $unpaid > 0 ? (string) $unpaid : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('cabinet_id')
                ->label('Kabinet')
                ->relationship('cabinet', 'name')
                ->default(fn () => Cabinet::active()?->id)
                ->required(),
            Select::make('user_id')
                ->label('Pengurus')
                ->relationship('user', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('month')
                ->label('Bulan')
                ->options([
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ])
                ->default((int) now()->format('n'))
                ->required(),
            TextInput::make('year')->label('Tahun')->numeric()->default((int) now()->format('Y'))->required(),
            TextInput::make('amount')
                ->label('Nominal (Rp)')
                ->numeric()
                ->minValue(0)
                ->prefix('Rp')
                ->default(config('simdira.default_monthly_due', 10000))
                ->disabled(fn (?CashDue $record): bool => $record?->status === 'paid')
                ->required(),
            Select::make('status')
                ->label('Status')
                ->options([
                    'unpaid' => 'Belum Lunas',
                    'pending' => 'Menunggu Verifikasi',
                    'paid' => 'Lunas',
                ])
                ->disableOptionWhen(fn (string $value, ?CashDue $record): bool => $value === 'paid' && $record?->status !== 'paid')
                ->helperText('Gunakan tombol Verifikasi Lunas di tabel agar transaksi arus kas & kuitansi email tercatat otomatis.')
                ->default('unpaid')
                ->required(),
            FileUpload::make('proof_image')
                ->label('Bukti Transfer / Pembayaran')
                ->image()
                ->maxSize(4096)
                ->imageEditor()
                ->imageEditorAspectRatios([null, '3:4', '4:3', '1:1'])
                ->disk('public')
                ->directory('cash-dues')
                ->openable()
                ->downloadable()
                ->helperText('Klik ikon pensil pada gambar untuk crop/rapikan bukti transfer.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('year', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Pengurus')->searchable()->weight('semibold'),
                TextColumn::make('user.division.code')->label('Divisi')->badge(),
                TextColumn::make('period_label')->label('Periode'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn (int $state) => 'Rp ' . number_format($state, 0, ',', '.')),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state) => match ($state) {
                    'paid' => 'success',
                    'pending' => 'warning',
                    default => 'danger',
                }),
                TextColumn::make('payment_method')->label('Metode')->placeholder('-'),
                ImageColumn::make('proof_image')
                    ->label('Bukti Bayar')
                    ->disk('public')
                    ->height(40)
                    ->width(56)
                    ->placeholder('-'),
                TextColumn::make('paid_at')->label('Tgl Lunas')->dateTime('d M Y H:i')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('cabinet_id')
                    ->label('Periode Kabinet')
                    ->relationship('cabinet', 'name')
                    ->default(fn () => Cabinet::active()?->id),
                Filter::make('mine')
                    ->label('Tagihan Saya')
                    ->query(fn ($query) => $query->where('user_id', auth()->id())),
                SelectFilter::make('status')->options([
                    'unpaid' => 'Belum Lunas',
                    'pending' => 'Menunggu Verifikasi',
                    'paid' => 'Lunas',
                ]),
                SelectFilter::make('month')->label('Bulan')->options([
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ]),
            ])
            ->recordActions([
                Action::make('view_proof')
                    ->label('Lihat Bukti')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->visible(fn (CashDue $record) => filled($record->proof_image))
                    ->url(fn (CashDue $record) => asset('storage/' . ltrim((string) $record->proof_image, '/')), shouldOpenInNewTab: true),
                Action::make('approve_paid')
                    ->label('Tandai Lunas')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Nominal akan otomatis dicatat ke Arus Kas Himpunan & kuitansi dikirim via Brevo Email API.')
                    ->visible(fn (CashDue $record) => $record->status !== 'paid' && (auth()->user()?->can('Update:CashDue') ?? false))
                    ->authorize(fn (): bool => auth()->user()?->can('Update:CashDue') ?? false)
                    ->action(function (CashDue $record) {
                        \App\Services\BackendApiClient::post("cash-dues/{$record->id}/approve");
                        Notification::make()->title('Iuran kas ditandai LUNAS via Backend API (:8001) & otomatis masuk Arus Kas!')->success()->send();
                    }),
                Action::make('pay_midtrans')
                    ->label('Bayar Online')
                    ->icon('heroicon-o-qr-code')
                    ->color('primary')
                    ->visible(fn (CashDue $record) => $record->status !== 'paid' && (int) $record->user_id === (int) auth()->id())
                    ->url(fn (CashDue $record) => route('cash-due.pay', $record), shouldOpenInNewTab: true),
                Action::make('wa_remind')
                    ->label('Tagih WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('warning')
                    ->visible(fn (CashDue $record) => $record->status !== 'paid' && filled($record->user?->phone))
                    ->url(fn (CashDue $record) => WhatsAppLinkService::buildUrl(
                        $record->user?->phone,
                        "Halo {$record->user?->name}, mengingatkan iuran kas HIMADIRA periode {$record->period_label} sebesar Rp " . number_format($record->amount, 0, ',', '.') . ". Bisa bayar online di " . route('cash-due.pay', $record) . " ya. Terima kasih!"
                    ), shouldOpenInNewTab: true),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (CashDue $record): bool => $record->status !== 'paid'),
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
            'index' => Pages\ManageCashDues::route('/'),
        ];
    }
}
