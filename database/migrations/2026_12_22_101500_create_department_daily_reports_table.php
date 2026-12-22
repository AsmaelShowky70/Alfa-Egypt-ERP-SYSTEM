<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('department_key'); // sales, operations, warehouse, purchasing, finance, maintenance, wipes_supervisor
            $table->string('department_name');
            $table->date('report_date');
            $table->text('summary');
            $table->text('issues')->nullable();
            $table->timestamp('submitted_at');
            $table->boolean('is_reviewed')->default(false);
            $table->timestamps();

            $table->unique(['department_key', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_daily_reports');
    }
};
