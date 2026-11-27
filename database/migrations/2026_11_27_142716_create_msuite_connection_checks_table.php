<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('msuite_connection_checks', function (Blueprint $table) {
            $table->id();
            $table->string('component', 40)->index();
            $table->string('status', 32)->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedSmallInteger('bridge_http_status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedTinyInteger('attempts')->default(1);
            $table->string('error_code', 80)->nullable()->index();
            $table->text('error_description')->nullable();
            $table->text('recommendation')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();
            $table->index(['component', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('msuite_connection_checks');
    }
};
