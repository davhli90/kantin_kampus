<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the product status column. The cost price, minimum stock and
     * stock-movement actor columns are added by the companion migrations.
     * Guards keep this migration safe to run alongside them.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'status')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('status', 20)->default('active')->after('available');
                $table->index('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'status')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex(['status']);
                $table->dropColumn('status');
            });
        }
    }
};
