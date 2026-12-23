<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'fully_paid_at')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->timestamp('fully_paid_at')->nullable()->after('payment_status');
                $table->index('fully_paid_at', 'orders_fully_paid_at_idx');
            });
        }
    }

    public function down(): void
    {
        // Preserve the payment event timestamp for audit and reconciliation.
    }
};
