<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('animes',fn(Blueprint $t)=>$t->json('catalog_details')->nullable()); }
    public function down(): void { Schema::table('animes',fn(Blueprint $t)=>$t->dropColumn('catalog_details')); }
};
