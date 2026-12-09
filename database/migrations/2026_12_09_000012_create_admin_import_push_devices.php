<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_import_push_devices',function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('session_hash',64)->unique();
            $t->text('session_id');
            $t->string('registration_hash',64)->unique();
            $t->text('registration_token');
            $t->unsignedBigInteger('last_alert_id')->default(0);
            $t->unsignedSmallInteger('failures')->default(0);
            $t->timestamp('next_attempt_at')->index();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('admin_import_push_devices'); }
};
