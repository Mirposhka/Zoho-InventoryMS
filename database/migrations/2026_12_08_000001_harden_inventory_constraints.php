<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('image')->nullable()->change();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->unique('email');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->unique('email');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('image')->nullable(false)->change();
        });
    }
};
