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
        Schema::create('ocr_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('ocr_document_id')->constrained('ocr_documents')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->longText('text');
            $table->float('confidence')->nullable();
            $table->unsignedInteger('duration_ms');
            $table->timestamps();

            $table->unique(['ocr_document_id', 'page_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ocr_pages');
    }
};
