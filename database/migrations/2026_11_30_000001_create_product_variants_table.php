<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Voorraad per combinatie van kleur en maat
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('color');
            $table->string('size')->nullable(); // NULL = product zonder maten
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
        });

        // Voor elk bestaand product alle kleur/maat-combinaties aanmaken.
        // De oude totale voorraad komt op de eerste combinatie te staan.
        foreach (DB::table('products')->get() as $product) {
            $colors = json_decode($product->colors ?? '[]', true) ?: ['Standaard'];
            $sizes = json_decode($product->sizes ?? 'null', true) ?: [null];
            $oldStock = (int) $product->stock;

            foreach ($colors as $color) {
                foreach ($sizes as $size) {
                    DB::table('product_variants')->insert([
                        'product_id' => $product->id,
                        'color' => $color,
                        'size' => $size,
                        'stock' => $oldStock,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $oldStock = 0;
                }
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0)->after('sizes');
        });

        foreach (DB::table('product_variants')->select('product_id', DB::raw('SUM(stock) as total'))->groupBy('product_id')->get() as $row) {
            DB::table('products')->where('id', $row->product_id)->update(['stock' => $row->total]);
        }

        Schema::dropIfExists('product_variants');
    }
};
