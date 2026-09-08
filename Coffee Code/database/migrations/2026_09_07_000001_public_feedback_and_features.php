<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  Schema::table('testimonials', function(Blueprint $t){ $t->string('status',20)->default('pending')->index(); $t->string('phone',30)->nullable(); $t->string('email')->nullable(); });
  DB::table('testimonials')->where('active',true)->update(['status'=>'approved']);
  Schema::table('menu_items', function(Blueprint $t){ $t->boolean('signature')->default(false); $t->boolean('home_bites')->default(false); });
  DB::table('menu_items')->where('featured',true)->update(['signature'=>true]);
  DB::table('menu_items')->whereIn('menu_category_id',DB::table('menu_categories')->where('slug','fresh-bites')->select('id'))->update(['home_bites'=>true]);
 }
 public function down(): void {
  Schema::table('testimonials',fn(Blueprint $t)=>$t->dropColumn(['status','phone','email']));
  Schema::table('menu_items',fn(Blueprint $t)=>$t->dropColumn(['signature','home_bites']));
 }
};
