<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Voegt een bestelnummer toe zodat meerdere producten uit één winkelwagen
     * samen één bestelling vormen (met één status).
     */
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('order_ref')->nullable()->index()->after('id');
        });

        // Bestaande claims: producten van dezelfde gebruiker, code en tijdstip horen bij één bestelling
        foreach (DB::table('claims')->get() as $claim) {
            DB::table('claims')->where('id', $claim->id)->update([
                'order_ref' => 'B' . substr(md5($claim->user_id . '|' . $claim->code_id . '|' . $claim->created_at), 0, 8),
            ]);
        }

        // Oude statussen omzetten naar de nieuwe ophaal-statussen
        DB::table('claims')->where('status', 'shipped')->update(['status' => 'ready_for_pickup']);
        DB::table('claims')->where('status', 'delivered')->update(['status' => 'picked_up']);
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropIndex(['order_ref']);
            $table->dropColumn('order_ref');
        });
    }
};
