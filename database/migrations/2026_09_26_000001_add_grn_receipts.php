<?php

use App\StorePanel\Services\GrnSchema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        GrnSchema::ensure();
    }

    public function down(): void
    {
        // Receipt history is financial stock evidence and is not dropped automatically.
    }
};
