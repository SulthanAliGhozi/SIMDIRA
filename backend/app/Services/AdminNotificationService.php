<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sends Filament v5-compatible database notifications directly into the shared `notifications` table
 * so the Bell Icon in Filament Admin Panel (:8000) lights up immediately from Backend API (:8001) events.
 */
class AdminNotificationService
{
    /**
     * @param  array<int, string>  $roles
     */
    public static function notifyRoles(
        array $roles,
        string $title,
        string $body,
        string $status = 'info',
        ?string $actionUrl = null,
        ?string $actionLabel = null,
    ): void {
        try {
            $users = User::where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
                ->get(['id']);

            if ($users->isEmpty()) {
                return;
            }

            $icon = match ($status) {
                'success' => 'heroicon-o-check-circle',
                'warning' => 'heroicon-o-exclamation-triangle',
                'danger' => 'heroicon-o-x-circle',
                default => 'heroicon-o-bell-alert',
            };

            $actions = [];
            if ($actionUrl) {
                $actions[] = [
                    'name' => 'open',
                    'label' => $actionLabel ?: 'Buka Detail',
                    'url' => $actionUrl,
                    'shouldOpenUrlInNewTab' => false,
                    'shouldMarkAsRead' => true,
                    'color' => 'primary',
                    'isOutlined' => false,
                    'view' => 'filament-actions::button-action',
                ];
            }

            $payload = json_encode([
                'format' => 'filament',
                'title' => $title,
                'body' => $body,
                'status' => $status,
                'icon' => $icon,
                'iconColor' => $status,
                'duration' => 'persistent',
                'actions' => $actions,
            ], JSON_UNESCAPED_UNICODE);

            $now = now();
            $rows = [];
            foreach ($users as $u) {
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'type' => 'Filament\\Notifications\\DatabaseNotification',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $u->id,
                    'data' => $payload,
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('notifications')->insert($rows);
        } catch (\Throwable) {
            // Never block API flow if notification insert fails
        }
    }
}
