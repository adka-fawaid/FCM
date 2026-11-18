<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStatusToCmfDocuments extends Migration
{
    private $tables = [
        'cmf_change_requests',
        'cmf_impact_analyses',
        'cmf_validations',
        'cmf_deployments',
        'cmf_rollback_plans',
        'cmf_uat_documents',
        'cmf_rollback_certificates',
    ];

    public function up()
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('status', 20)->default('complete')->after('data');
            });
        }
    }

    public function down()
    {
        foreach (array_reverse($this->tables) as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
}
