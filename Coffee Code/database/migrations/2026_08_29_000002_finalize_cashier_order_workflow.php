<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('orders',function(Blueprint $table){$table->uuid('submission_token')->nullable()->unique();$table->timestamp('completed_at')->nullable();$table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();}); }
 public function down():void { Schema::table('orders',function(Blueprint $table){$table->dropForeign(['completed_by']);$table->dropColumn(['submission_token','completed_at','completed_by']);}); }
};
