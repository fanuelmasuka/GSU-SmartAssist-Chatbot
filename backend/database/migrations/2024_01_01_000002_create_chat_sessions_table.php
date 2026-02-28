<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id');
            $table->text('message');
            $table->text('response');
            $table->string('category')->nullable();
            $table->boolean('was_helpful')->nullable();
            $table->timestamp('timestamp')->useCurrent();
            $table->timestamps();
            
            $table->index('session_id');
            $table->index('timestamp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};
