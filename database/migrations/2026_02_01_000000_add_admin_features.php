<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('active')->default(true));

        Schema::table('shipments', function (Blueprint $t) {
            $t->foreignId('operator_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->string('value');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::table('shipments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('operator_id');
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('active'));
    }
};
