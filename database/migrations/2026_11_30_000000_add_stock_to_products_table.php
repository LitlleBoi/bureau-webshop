<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Aantal op voorraad. Bij 0 is het product uitverkocht, daarboven beschikbaar.
            $table->unsignedInteger('stock')->default(0)->after('sizes');
        });

        // Beschikbaarheid volgt nu automatisch uit de voorraad
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('available');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('available')->default(true)->after('sizes');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock');
        });
    }
};
