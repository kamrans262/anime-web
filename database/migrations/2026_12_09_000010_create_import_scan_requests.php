<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_scan_requests',function(Blueprint $t){
            $t->id();
            $t->string('provider',32)->unique();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('import_scan_requests'); }
};
