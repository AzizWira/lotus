<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('users',function(Blueprint $t){$t->json('staff_permissions')->nullable();});
  Schema::create('admin_contacts',function(Blueprint $t){$t->id();$t->string('name');$t->string('specialty');$t->text('bio')->nullable();$t->string('contact_url')->nullable();$t->boolean('active')->default(true);$t->timestamps();});
  Schema::create('testimonials',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('order_id')->constrained()->cascadeOnDelete();$t->text('body');$t->string('photo_path')->nullable();$t->boolean('approved')->default(false);$t->timestamps();$t->unique(['user_id','order_id']);});
  Schema::create('push_subscriptions',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('endpoint_hash',64)->unique();$t->text('subscription');$t->timestamps();});
 }
 public function down():void {Schema::dropIfExists('push_subscriptions');Schema::dropIfExists('testimonials');Schema::dropIfExists('admin_contacts');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('staff_permissions'));}
};
