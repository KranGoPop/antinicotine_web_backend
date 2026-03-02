<?php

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
        Schema::create('events', function (Blueprint $t) {
            $t->uuid('id');
            $t->unsignedBigInteger('user_id')->index();
            $t->string('device_id', 64)->index();
            $t->unsignedBigInteger('seq'); // монотонный на устройстве
            $t->bigInteger('ts_client');
            $t->uuid('dataset_id')->nullable()->index();
            $t->string('type', 64);
            $t->json('payload');
            $t->timestamp('ts_server')->useCurrent();
            $t->unique(['user_id', 'id']); // идемпотентность по user_id, id
            $t->index(['user_id', 'device_id', 'seq']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
