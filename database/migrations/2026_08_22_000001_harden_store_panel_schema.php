<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Intentionally skipped.
        //
        // The former migration performed large ALTER TABLE operations across
        // product, order, stock, currency, index, and foreign-key structures.
        // It is disabled because those repairs are not required for the demo
        // dataset and can overload a local XAMPP MariaDB installation.
    }

    public function down(): void
    {
        // Nothing was changed by up().
    }
};
