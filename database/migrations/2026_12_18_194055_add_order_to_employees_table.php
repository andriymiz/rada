<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->unsignedInteger('order')->default(0);
        });

        $this->backfillOrder();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropColumn('order');
        });
    }

    private function backfillOrder(): void
    {
        $ordersByOrganization = [];

        DB::table('employees')
            ->select(['id', 'organization_id'])
            ->orderBy('id')
            ->chunkById(500, function ($records) use (&$ordersByOrganization): void {
                foreach ($records as $record) {
                    $ordersByOrganization[$record->organization_id] = ($ordersByOrganization[$record->organization_id] ?? 0) + 1;

                    DB::table('employees')
                        ->where('id', $record->id)
                        ->update(['order' => $ordersByOrganization[$record->organization_id]]);
                }
            });
    }
};
