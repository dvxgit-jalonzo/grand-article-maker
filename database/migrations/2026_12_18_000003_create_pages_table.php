<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "My pages". Owned by the RP name, so a name taken off the list and put back finds its pages again.
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->index();
            $table->string('number', 12)->default('');
            $table->string('date', 10)->default('');
            $table->string('headline', 90)->default('');
            $table->text('caption');
            $table->string('file_name', 120);
            $table->unsignedInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
