<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('coffee_tables', function (Blueprint $table) {
            $table->id(); $table->uuid('public_token')->unique(); $table->string('name'); $table->string('table_number', 30)->unique();
            $table->boolean('is_active')->default(true)->index(); $table->unsignedInteger('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('delivery_areas', function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->decimal('fee', 10, 2)->default(0); $table->decimal('minimum_order', 10, 2)->default(0);
            $table->unsignedSmallInteger('estimated_min_minutes')->default(20); $table->unsignedSmallInteger('estimated_max_minutes')->default(40);
            $table->boolean('is_active')->default(true)->index(); $table->unsignedInteger('sort_order')->default(0); $table->text('internal_note')->nullable(); $table->timestamps();
        });
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE orders MODIFY order_type VARCHAR(30) NOT NULL");
            DB::statement("ALTER TABLE orders MODIFY status VARCHAR(30) NOT NULL DEFAULT 'new'");
        } else {
            Schema::table('orders', function (Blueprint $table) { $table->string('order_type',30)->change(); $table->string('status',30)->default('new')->change(); });
        }
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('coffee_table_id')->nullable()->after('order_type')->constrained('coffee_tables')->nullOnDelete();
            $table->foreignId('delivery_area_id')->nullable()->after('coffee_table_id')->constrained()->nullOnDelete();
            $table->string('source', 30)->default('website')->index(); $table->string('table_name_snapshot')->nullable(); $table->string('table_number_snapshot', 30)->nullable();
            $table->string('delivery_area_snapshot')->nullable(); $table->text('delivery_address')->nullable(); $table->string('building')->nullable(); $table->string('floor_apartment')->nullable();
            $table->string('landmark')->nullable(); $table->text('maps_url')->nullable(); $table->decimal('delivery_fee', 10, 2)->default(0); $table->decimal('discount_amount', 10, 2)->default(0);
            $table->string('discount_type', 20)->nullable(); $table->string('discount_reason')->nullable(); $table->foreignId('discounted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('grand_total', 10, 2)->default(0); $table->string('payment_status', 20)->default('unpaid')->index(); $table->string('payment_method', 30)->nullable();
            $table->timestamp('paid_at')->nullable(); $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete(); $table->string('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable(); $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('order_status_events', function (Blueprint $table) { $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete(); $table->string('from_status')->nullable(); $table->string('to_status'); $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('created_at')->useCurrent(); });
        Schema::create('receipts', function (Blueprint $table) { $table->id(); $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete(); $table->string('receipt_number', 30)->unique(); $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('issued_at'); $table->timestamps(); });
        Schema::create('activity_logs', function (Blueprint $table) { $table->id(); $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('action'); $table->nullableMorphs('target'); $table->json('metadata')->nullable(); $table->timestamp('created_at')->useCurrent(); });
        Schema::table('users', function (Blueprint $table) { $table->timestamp('last_login_at')->nullable(); $table->boolean('must_change_password')->default(false); });
    }
    public function down(): void
    {
        Schema::dropIfExists('activity_logs'); Schema::dropIfExists('receipts'); Schema::dropIfExists('order_status_events');
        Schema::table('orders', function (Blueprint $table) { $table->dropForeign(['coffee_table_id']); $table->dropForeign(['delivery_area_id']); $table->dropForeign(['discounted_by']); $table->dropForeign(['paid_by']); $table->dropForeign(['cancelled_by']); $table->dropColumn(['coffee_table_id','delivery_area_id','source','table_name_snapshot','table_number_snapshot','delivery_area_snapshot','delivery_address','building','floor_apartment','landmark','maps_url','delivery_fee','discount_amount','discount_type','discount_reason','discounted_by','grand_total','payment_status','payment_method','paid_at','paid_by','cancellation_reason','cancelled_at','cancelled_by']); });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['last_login_at','must_change_password'])); Schema::dropIfExists('delivery_areas'); Schema::dropIfExists('coffee_tables');
    }
};
