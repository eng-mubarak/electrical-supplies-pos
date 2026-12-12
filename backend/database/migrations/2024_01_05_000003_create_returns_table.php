<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['sale', 'purchase']); // مرتجع بيع أو مرتجع شراء
            $table->unsignedBigInteger('reference_id'); // sale_id أو purchase_id
            $table->foreignId('user_id')->constrained();
            $table->decimal('total', 12, 2);
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('returns');
    }
};
