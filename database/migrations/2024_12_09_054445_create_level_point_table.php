<?php

use App\Enums\Customer\Account\LevelTypeEnum;
use App\Models\LevelPoint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('level_points', function (Blueprint $table) {
            $table->id();
            $table->enum('type',LevelTypeEnum::getLevelName());
            $table->decimal('level_1')->default(0);
            $table->decimal('level_2')->default(0);
            $table->decimal('level_3')->default(0);
            $table->decimal('level_4')->default(0);
            $table->decimal('level_5')->default(0);
            $table->decimal('level_6')->default(0);
            $table->decimal('level_7')->default(0);
            $table->decimal('level_8')->default(0);
            $table->decimal('level_9')->default(0);
            $table->decimal('level_10')->default(0);
            $table->boolean('status')->default(1);
            $table->timestamps();
        });

        LevelPoint::insert([
            [
                'type' => LevelTypeEnum::ACCOUNT_UPGRADE->value,
                'level_1' => 1000,
                'level_2' => 800,
                'level_3' => 700,
                'level_4' => 600,
                'level_5' => 500,
                'level_6' => 400,
                'level_7' => 300,
                'level_8' => 200,
                'level_9' => 100,
                'level_10' => 50
            ],
            [
                'type' => LevelTypeEnum::SHOPPING->value,
                'level_1' => 5,
                'level_2' => 4,
                'level_3' => 3,
                'level_4' => 2,
                'level_5' => 1,
                'level_6' => 0.7,
                'level_7' => 0.6,
                'level_8' => 0.5,
                'level_9' => 0.4,
                'level_10' => 0.3
            ],

        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('level_points');
    }
};