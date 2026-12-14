<?php

namespace App\Filament\Widgets;

use App\Services\BackendApiClient;
use App\Services\GeminiAiService;
use App\Services\MidtransService;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Widget;

class SimdiraQuickActionsWidget extends Widget
{
    use HasWidgetShield;
    protected string $view = 'filament.widgets.simdira-quick-actions';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -10;

    public function getViewData(): array
    {
        $user = auth()->user();
        $health = [];
        try {
            $health = BackendApiClient::get('health');
        } catch (\Throwable) {
            $health = [];
        }

        $integrations = $health['integrations'] ?? [];

        return [
            'userName' => $user?->name ?? 'Pengurus HIMADIRA',
            'position' => $user?->position ?? 'Pengurus Aktif',
            'divisionName' => $user?->division?->name ?? 'Kabinet Resonansi',
            'avatarUrl' => ($user && method_exists($user, 'getFilamentAvatarUrl')) ? $user->getFilamentAvatarUrl() : null,
            'geminiReady' => (bool) ($integrations['gemini'] ?? app(GeminiAiService::class)->isConfigured()),
            'midtransReady' => (bool) ($integrations['midtrans'] ?? app(MidtransService::class)->isConfigured()),
        ];
    }
}
