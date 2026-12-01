<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('customer')->index();
            $t->string('company')->nullable();
        });

        Schema::create('carriers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('code', 10)->unique();
            $t->string('mode', 10)->default('sea');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 10)->unique();   // UN/LOCODE
            $t->string('country', 60);
            $t->string('type', 10)->default('port');
            $t->decimal('latitude', 9, 6);
            $t->decimal('longitude', 9, 6);
            $t->timestamps();
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->string('shipment_number', 30)->unique();
            $t->foreignId('customer_id')->constrained('users');
            $t->foreignId('carrier_id')->constrained('carriers');
            $t->foreignId('origin_id')->constrained('locations');
            $t->foreignId('destination_id')->constrained('locations');
            $t->string('cargo_type', 80);
            $t->decimal('weight_kg', 12, 2);
            $t->decimal('volume_cbm', 10, 2)->nullable();
            $t->string('status', 20)->default('CREATED')->index();
            $t->dateTime('expected_departure_at');
            $t->dateTime('expected_arrival_at')->index();
            $t->dateTime('departed_at')->nullable();
            $t->dateTime('estimated_arrival_at')->nullable()->index();
            $t->dateTime('delivered_at')->nullable();
            $t->json('route_waypoints')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('shipment_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('description');
            $t->unsignedInteger('quantity')->default(1);
            $t->decimal('weight_kg', 12, 2)->nullable();
            $t->timestamps();
        });

        Schema::create('tracking_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('event_type', 20);
            $t->dateTime('occurred_at');
            $t->foreignId('location_id')->nullable()->constrained('locations');
            $t->string('location_name')->nullable();
            $t->decimal('latitude', 9, 6)->nullable();
            $t->decimal('longitude', 9, 6)->nullable();
            $t->string('description')->nullable();
            $t->boolean('is_exception')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->index(['shipment_id', 'occurred_at']);
        });

        Schema::create('shipment_exceptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30);
            $t->string('severity', 10);
            $t->string('status', 15)->default('OPEN')->index();
            $t->text('description')->nullable();
            $t->unsignedInteger('delay_hours')->default(0);
            $t->dateTime('detected_at');
            $t->dateTime('resolved_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('message');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->string('entity_type', 60);
            $t->unsignedBigInteger('entity_id');
            $t->json('changes')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'app_notifications', 'shipment_exceptions', 'tracking_events', 'shipment_items', 'shipments', 'locations', 'carriers'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'company']));
    }
};
