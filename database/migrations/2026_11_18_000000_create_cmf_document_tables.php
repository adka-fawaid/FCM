<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCmfDocumentTables extends Migration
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
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 12);
            $table->unsignedSmallInteger('document_year');
            $table->unsignedInteger('current_number')->default(0);
            $table->timestamps();
            $table->unique(['document_type', 'document_year']);
        });

        foreach ($this->tables as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('document_number', 60)->unique();
                $table->string('related_document', 100)->nullable()->index();
                $table->json('data');
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        foreach (array_reverse($this->tables) as $name) {
            Schema::dropIfExists($name);
        }

        Schema::dropIfExists('document_sequences');
    }
}
