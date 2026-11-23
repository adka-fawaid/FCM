<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddRoleToMstAnggota extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('mst_anggota')) {
            return;
        }

        if (!Schema::hasColumn('mst_anggota', 'role')) {
            Schema::table('mst_anggota', function (Blueprint $table) {
                $table->string('role', 20)->default('user');
            });
        }

        $initialAdminNik = env('CMF_INITIAL_ADMIN_NIK', '12345');
        if ($initialAdminNik !== null && $initialAdminNik !== '') {
            DB::table('mst_anggota')->where('nik', $initialAdminNik)->update(['role' => 'admin']);
        }
    }

    public function down()
    {
        if (Schema::hasTable('mst_anggota') && Schema::hasColumn('mst_anggota', 'role')) {
            Schema::table('mst_anggota', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
}
