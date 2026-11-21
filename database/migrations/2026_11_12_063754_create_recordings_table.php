<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recordings', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->unsignedBigInteger('file_size');
            $table->text('file_path');
            $table->string('phone_number')->nullable();
            $table->string('mime_type')->nullable();
            $table->enum('status', ['uploaded', 'transcribed', 'failed'])->default('uploaded');
            $table->text('transcribe_error')->nullable();
            $table->boolean('transcris')->default(false);
            $table->longText('text')->nullable();
            $table->boolean('synced')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recordings');
    }
};