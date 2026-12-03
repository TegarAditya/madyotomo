<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Map Filament Shield v3 snake_case permissions to Shield v4 PascalCase defaults.
     *
     * @return array<string, string>
     */
    protected function permissionMap(): array
    {
        $affixes = [
            'view_any' => 'ViewAny',
            'view' => 'View',
            'create' => 'Create',
            'update' => 'Update',
            'delete_any' => 'DeleteAny',
            'delete' => 'Delete',
            'force_delete_any' => 'ForceDeleteAny',
            'force_delete' => 'ForceDelete',
            'restore_any' => 'RestoreAny',
            'restore' => 'Restore',
            'replicate' => 'Replicate',
            'reorder' => 'Reorder',
        ];

        $subjects = [
            'curriculum' => 'Curriculum',
            'customer' => 'Customer',
            'education::class' => 'EducationClass',
            'education::level' => 'EducationLevel',
            'education::subject' => 'EducationSubject',
            'invoice::report' => 'InvoiceReport',
            'invoice' => 'Invoice',
            'machine' => 'Machine',
            'material::purchase' => 'MaterialPurchase',
            'material::supplier' => 'MaterialSupplier',
            'material::usage' => 'MaterialUsage',
            'material' => 'Material',
            'order' => 'Order',
            'paper' => 'Paper',
            'product' => 'Product',
            'role' => 'Role',
            'semester' => 'Semester',
            'type' => 'Type',
            'user' => 'User',
        ];

        $map = [];

        foreach ($subjects as $v3Subject => $v4Subject) {
            foreach ($affixes as $v3Affix => $v4Affix) {
                $map["{$v3Affix}_{$v3Subject}"] = "{$v4Affix}:{$v4Subject}";
            }
        }

        // Pages, clusters, and widgets
        $map['page_Paper'] = 'View:PaperCluster';
        $map['page_PaperCluster'] = 'View:PaperCluster';
        $map['page_ReportSummary'] = 'View:ReportSummary';
        $map['page_MyProfilePage'] = 'View:MyProfilePage';
        $map['widget_StatsOverview'] = 'View:StatsOverview';

        return $map;
    }

    public function up(): void
    {
        $this->renamePermissions($this->permissionMap());
    }

    public function down(): void
    {
        $reverse = [];

        foreach ($this->permissionMap() as $old => $new) {
            // Preserve page_Paper when reversing View:PaperCluster
            if (! isset($reverse[$new])) {
                $reverse[$new] = $old;
            }
        }

        $this->renamePermissions($reverse);
    }

    /**
     * @param  array<string, string>  $mapping
     */
    protected function renamePermissions(array $mapping): void
    {
        $tableNames = config('permission.table_names', []);
        $columnNames = config('permission.column_names', []);
        $permissionsTable = $tableNames['permissions'] ?? 'permissions';
        $roleHasPermissionsTable = $tableNames['role_has_permissions'] ?? 'role_has_permissions';
        $modelHasPermissionsTable = $tableNames['model_has_permissions'] ?? 'model_has_permissions';
        $permissionPivotKey = $columnNames['permission_pivot_key'] ?? 'permission_id';

        if (! Schema::hasTable($permissionsTable)) {
            return;
        }

        DB::transaction(function () use (
            $mapping,
            $permissionsTable,
            $roleHasPermissionsTable,
            $modelHasPermissionsTable,
            $permissionPivotKey,
        ): void {
            foreach ($mapping as $from => $to) {
                if ($from === $to) {
                    continue;
                }

                $sourceRows = DB::table($permissionsTable)->where('name', $from)->get();

                foreach ($sourceRows as $source) {
                    $target = DB::table($permissionsTable)
                        ->where('name', $to)
                        ->where('guard_name', $source->guard_name)
                        ->first();

                    if (! $target) {
                        DB::table($permissionsTable)
                            ->where('id', $source->id)
                            ->update(['name' => $to]);

                        continue;
                    }

                    if (Schema::hasTable($roleHasPermissionsTable)) {
                        $roleLinks = DB::table($roleHasPermissionsTable)
                            ->where($permissionPivotKey, $source->id)
                            ->get();

                        foreach ($roleLinks as $link) {
                            $data = (array) $link;
                            $data[$permissionPivotKey] = $target->id;
                            DB::table($roleHasPermissionsTable)->insertOrIgnore($data);
                        }

                        DB::table($roleHasPermissionsTable)
                            ->where($permissionPivotKey, $source->id)
                            ->delete();
                    }

                    if (Schema::hasTable($modelHasPermissionsTable)) {
                        $modelLinks = DB::table($modelHasPermissionsTable)
                            ->where($permissionPivotKey, $source->id)
                            ->get();

                        foreach ($modelLinks as $link) {
                            $data = (array) $link;
                            $data[$permissionPivotKey] = $target->id;
                            DB::table($modelHasPermissionsTable)->insertOrIgnore($data);
                        }

                        DB::table($modelHasPermissionsTable)
                            ->where($permissionPivotKey, $source->id)
                            ->delete();
                    }

                    DB::table($permissionsTable)->where('id', $source->id)->delete();
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
