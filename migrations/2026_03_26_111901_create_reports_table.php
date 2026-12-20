<?php

use HeavyReport\Models\Report;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('heavy-report.table_names.reports');
        if (!Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->increments('id');
                $table->integer('admin_id')->unsigned();
                $table->enum('status', Report::STATUSES)->default(Report::NEW_STATUS);
                $table->enum('type', Report::TYPES)->default(Report::FEEDS_BY_FORMAT_TYPE);
                $table->timestamp('date_from')->nullable();
                $table->timestamp('date_to')->nullable();
                $table->string('file_name')->nullable();
                $table->json('params');
                $table->json('to_progress_steps');
                $table->foreign('admin_id')->references('id')->on('admins');
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists(config('heavy-report.table_names.reports'));
    }
};
