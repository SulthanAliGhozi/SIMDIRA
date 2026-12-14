<?php

namespace App\Filament\Resources\CashDueResource\Pages;

use App\Filament\Resources\CashDueResource;
use App\Models\Cabinet;
use App\Models\CashDue;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageCashDues extends ManageRecords
{
    protected static string $resource = CashDueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_monthly')
                ->label('Generate Tagihan Bulanan')
                ->icon('heroicon-o-bolt')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('Create:CashDue') ?? false)
                ->authorize(fn (): bool => auth()->user()?->can('Create:CashDue') ?? false)
                ->form([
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
                    TextInput::make('amount')->label('Nominal (Rp)')->numeric()->default(fn () => (int) \App\Models\OrganizationSetting::getValue('default_monthly_due', (string) config('simdira.default_monthly_due', 10000)))->required(),
                ])
                ->action(function (array $data) {
                    $cabinet = Cabinet::active();
                    if (! $cabinet) {
                        Notification::make()->title('Belum ada periode kabinet aktif!')->danger()->send();

                        return;
                    }

                    $created = 0;
                    foreach (User::where('is_active', true)->whereNotNull('division_id')->get() as $user) {
                        $due = CashDue::firstOrCreate(
                            [
                                'cabinet_id' => $cabinet->id,
                                'user_id' => $user->id,
                                'month' => (int) $data['month'],
                                'year' => (int) $data['year'],
                            ],
                            [
                                'amount' => (int) $data['amount'],
                                'status' => 'unpaid',
                            ]
                        );
                        if ($due->wasRecentlyCreated) {
                            $created++;
                        }
                    }

                    Notification::make()
                        ->title("Berhasil generate {$created} tagihan kas baru!")
                        ->success()
                        ->send();
                }),
            Action::make('export_pdf')
                ->label('Rekap PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('ViewAny:CashDue') ?? false)
                ->url(fn () => route('pdf.cash-dues-report'), shouldOpenInNewTab: true),
            Action::make('export_excel')
                ->label('Export Excel')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->visible(fn (): bool => auth()->user()?->can('ViewAny:CashDue') ?? false)
                ->url(fn () => route('excel.cash-dues'), shouldOpenInNewTab: true),
            CreateAction::make()->label('Tambah Tagihan Manual'),
        ];
    }
}
