<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allResources = [
            'Activity', 'Archive', 'Aspiration', 'Cabinet', 'CashDue',
            'Division', 'Event', 'Gallery', 'HeroSlide', 'Inventory',
            'InventoryLoan', 'Letter', 'Meeting', 'OprecApplication',
            'OprecBatch', 'Post', 'Role', 'ScheduleTag', 'Transaction', 'User',
        ];

        $actions = [
            'ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny',
            'ForceDelete', 'ForceDeleteAny', 'Restore', 'RestoreAny',
            'Replicate', 'Reorder',
        ];

        $pagesAndWidgets = [
            'View:MasterCalendarPage',
            'View:OrganizationSettingPage',
            'View:SimdiraQuickActionsWidget',
            'View:SimdiraStatsOverview',
            'View:CashFlowChartWidget',
            'View:UpcomingAgendaWidget',
            'View:OverdueLoansWidget',
        ];

        // Pastikan seluruh 247 permissions tersedia di database (idempotent)
        foreach ($allResources as $res) {
            foreach ($actions as $act) {
                Permission::firstOrCreate(['name' => "{$act}:{$res}", 'guard_name' => 'web']);
            }
        }
        foreach ($pagesAndWidgets as $pw) {
            Permission::firstOrCreate(['name' => $pw, 'guard_name' => 'web']);
        }

        $crud = fn (array $resources): array => collect($resources)
            ->flatMap(fn (string $r) => [
                "ViewAny:{$r}", "View:{$r}", "Create:{$r}", "Update:{$r}",
                "Delete:{$r}", "DeleteAny:{$r}", "Restore:{$r}", "Reorder:{$r}",
            ])->all();

        $manage = fn (array $resources): array => collect($resources)
            ->flatMap(fn (string $r) => ["ViewAny:{$r}", "View:{$r}", "Create:{$r}", "Update:{$r}"])
            ->all();

        $viewUpdate = fn (array $resources): array => collect($resources)
            ->flatMap(fn (string $r) => ["ViewAny:{$r}", "View:{$r}", "Update:{$r}"])
            ->all();

        $viewOnly = fn (array $resources): array => collect($resources)
            ->flatMap(fn (string $r) => ["ViewAny:{$r}", "View:{$r}"])
            ->all();

        $allWidgets = [
            'View:SimdiraQuickActionsWidget',
            'View:SimdiraStatsOverview',
            'View:CashFlowChartWidget',
            'View:UpcomingAgendaWidget',
            'View:OverdueLoansWidget',
        ];

        $matrix = [
            'super_admin' => Permission::pluck('name')->all(),

            'pimpinan' => array_unique(array_merge(
                $crud(['Cabinet', 'Division', 'User', 'Event', 'ScheduleTag', 'Meeting', 'OprecBatch', 'OprecApplication', 'Aspiration']),
                $viewUpdate(['HeroSlide', 'Gallery', 'Post', 'Archive', 'Letter']),
                $viewOnly(['Transaction', 'CashDue', 'Inventory', 'InventoryLoan', 'Activity']),
                ['View:MasterCalendarPage', 'View:OrganizationSettingPage'],
                $allWidgets
            )),

            'kepala_biro' => array_unique(array_merge(
                $crud(['Event', 'Meeting', 'ScheduleTag', 'Archive', 'Letter', 'Gallery', 'Post', 'HeroSlide', 'Transaction', 'CashDue']),
                $viewUpdate(['User', 'Division', 'OprecBatch', 'OprecApplication', 'Aspiration']),
                $viewOnly(['Cabinet', 'Inventory', 'InventoryLoan', 'Activity']),
                ['View:MasterCalendarPage', 'View:OrganizationSettingPage'],
                $allWidgets
            )),

            'biro_adkeu' => array_unique(array_merge(
                $crud(['Transaction', 'CashDue', 'Letter', 'Archive']),
                $viewOnly(['Cabinet', 'Division', 'User', 'Event', 'ScheduleTag', 'Meeting', 'Inventory', 'InventoryLoan']),
                [
                    'View:MasterCalendarPage',
                    'View:SimdiraQuickActionsWidget',
                    'View:SimdiraStatsOverview',
                    'View:CashFlowChartWidget',
                    'View:UpcomingAgendaWidget',
                ]
            )),

            'biro_mo' => array_unique(array_merge(
                $crud(['Cabinet', 'Division', 'User', 'ScheduleTag', 'Event', 'Meeting']),
                $viewUpdate(['OprecBatch', 'OprecApplication']),
                $viewOnly(['Aspiration', 'Activity', 'Archive', 'Letter']),
                [
                    'View:MasterCalendarPage',
                    'View:SimdiraQuickActionsWidget',
                    'View:SimdiraStatsOverview',
                    'View:UpcomingAgendaWidget',
                ]
            )),

            'biro_minfo' => array_unique(array_merge(
                $crud(['HeroSlide', 'Gallery', 'Post']),
                $viewOnly(['Cabinet', 'Division', 'User', 'Event', 'ScheduleTag', 'Meeting', 'OprecBatch']),
                [
                    'View:MasterCalendarPage',
                    'View:OrganizationSettingPage',
                    'View:SimdiraQuickActionsWidget',
                    'View:SimdiraStatsOverview',
                    'View:UpcomingAgendaWidget',
                ]
            )),

            'ketua_departemen' => array_unique(array_merge(
                $crud(['Event', 'Meeting', 'Aspiration', 'OprecBatch', 'OprecApplication', 'Inventory', 'InventoryLoan', 'Gallery', 'Post']),
                $viewOnly(['Cabinet', 'Division', 'User', 'ScheduleTag', 'CashDue', 'Archive', 'Letter']),
                ['View:MasterCalendarPage'],
                $allWidgets
            )),

            'wakil_departemen' => array_unique(array_merge(
                $manage(['Event', 'Meeting', 'Aspiration', 'OprecBatch', 'OprecApplication', 'Inventory', 'InventoryLoan', 'Gallery', 'Post']),
                $viewOnly(['Cabinet', 'Division', 'User', 'ScheduleTag', 'CashDue', 'Archive', 'Letter']),
                ['View:MasterCalendarPage'],
                $allWidgets
            )),

            'pengurus' => array_unique(array_merge(
                $manage(['Event', 'InventoryLoan', 'Gallery', 'Post']),
                $viewUpdate(['OprecApplication']),
                $viewOnly(['Cabinet', 'Division', 'ScheduleTag', 'Meeting', 'Inventory', 'OprecBatch', 'Aspiration', 'CashDue', 'Archive']),
                [
                    'View:MasterCalendarPage',
                    'View:SimdiraQuickActionsWidget',
                    'View:SimdiraStatsOverview',
                    'View:UpcomingAgendaWidget',
                    'View:OverdueLoansWidget',
                ]
            )),

            'mahasiswa' => [],
        ];

        foreach ($matrix as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
