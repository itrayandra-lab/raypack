<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('notification_event_targets');
        Schema::dropIfExists('notification_events');

        if (Schema::hasColumn('notifications', 'event_key')) {
            try {
                Schema::table('notifications', function (Blueprint $table) {
                    $table->dropIndex(['event_key']);
                });
            } catch (Throwable $e) {
            }

            Schema::table('notifications', function (Blueprint $table) {
                $table->dropColumn('event_key');
            });
        }

        if (Schema::hasTable('permissions')) {
            $permissionIds = DB::table('permissions')
                ->where('name', 'manage notification events')
                ->pluck('id');

            if ($permissionIds->isNotEmpty()) {
                if (Schema::hasTable('role_has_permissions')) {
                    DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
                }

                if (Schema::hasTable('model_has_permissions')) {
                    DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
                }

                DB::table('permissions')->whereIn('id', $permissionIds)->delete();
            }
        }

        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (Throwable $e) {
        }
    }

    public function down(): void
    {
        Schema::create('notification_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_key')->unique();
            $table->string('event_name');
            $table->string('module')->nullable();
            $table->text('description')->nullable();

            $table->unsignedBigInteger('source_division_id')->nullable();
            $table->foreign('source_division_id')->references('id')->on('m_division')->nullOnDelete();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('notification_event_targets', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('notification_event_id');
            $table->foreign('notification_event_id')->references('id')->on('notification_events')->cascadeOnDelete();

            $table->unsignedBigInteger('division_id');
            $table->foreign('division_id')->references('id')->on('m_division')->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['notification_event_id', 'division_id'], 'notif_event_target_unique');
        });

        if (! Schema::hasColumn('notifications', 'event_key')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('event_key')->nullable()->after('type')->index();
            });
        }

        if (Schema::hasTable('permissions')) {
            $permissionId = DB::table('permissions')
                ->where('name', 'manage notification events')
                ->where('guard_name', 'web')
                ->value('id');

            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => 'manage notification events',
                    'guard_name' => 'web',
                    'tabel' => 'notifications',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (Schema::hasTable('roles') && Schema::hasTable('role_has_permissions')) {
                $roleIds = DB::table('roles')
                    ->whereIn('name', ['Super Admin', 'super admin', 'IT Raycorp', 'Admin', 'admin'])
                    ->pluck('id');

                foreach ($roleIds as $roleId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }

        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (Throwable $e) {
        }
    }
};
