<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 100);
            $table->enum('type', ['email', 'sms', 'push']);
            $table->string('subject')->nullable();
            $table->text('content');
            $table->json('variables')->nullable();
            $table->enum('status', ['active', 'inactive', 'draft'])->default('active');
            $table->string('service', 50);
            $table->string('language', 5)->default('tr');
            $table->timestamps();
            
            $table->unique(['key', 'type', 'service', 'language']);
            $table->index(['service', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};

