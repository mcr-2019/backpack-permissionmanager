<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePermissionTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $config = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $rolePivot = $columnNames['role_pivot_key'] ?? 'role_id';
        $permissionPivot = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $modelMorphKey = $columnNames['model_morph_key'] ?? 'model_id';

        Schema::create($config['roles'], function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create($config['permissions'], function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create($config['model_has_permissions'], function (Blueprint $table) use ($config, $permissionPivot, $modelMorphKey) {
            $table->unsignedBigInteger($permissionPivot);
            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type'], 'permission_users_model_id_model_type_index');
            $table->foreign($permissionPivot)
                ->references('id')
                ->on($config['permissions'])
                ->onDelete('cascade');
            $table->primary([$permissionPivot, $modelMorphKey, 'model_type'], 'permission_users_permission_model_type_primary');
        });

        Schema::create($config['model_has_roles'], function (Blueprint $table) use ($config, $rolePivot, $modelMorphKey) {
            $table->unsignedBigInteger($rolePivot);
            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type'], 'role_users_model_id_model_type_index');
            $table->foreign($rolePivot)
                ->references('id')
                ->on($config['roles'])
                ->onDelete('cascade');
            $table->primary([$rolePivot, $modelMorphKey, 'model_type'], 'role_users_role_model_type_primary');
        });

        Schema::create($config['role_has_permissions'], function (Blueprint $table) use ($config, $rolePivot, $permissionPivot) {
            $table->unsignedBigInteger($permissionPivot);
            $table->unsignedBigInteger($rolePivot);
            $table->foreign($permissionPivot)
                ->references('id')
                ->on($config['permissions'])
                ->onDelete('cascade');
            $table->foreign($rolePivot)
                ->references('id')
                ->on($config['roles'])
                ->onDelete('cascade');
            $table->primary([$permissionPivot, $rolePivot]);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $config = config('permission.table_names');

        Schema::dropIfExists($config['role_has_permissions']);
        Schema::dropIfExists($config['model_has_roles']);
        Schema::dropIfExists($config['model_has_permissions']);
        Schema::dropIfExists($config['roles']);
        Schema::dropIfExists($config['permissions']);
    }
}
