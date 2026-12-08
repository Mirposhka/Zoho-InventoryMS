<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 64)->nullable()->unique()->after('category_id');
            $table->string('unit', 32)->default('pcs')->after('qty');
            $table->unsignedInteger('reorder_level')->default(5)->after('unit');
        });

        Schema::table('product_masuk', function (Blueprint $table) {
            $table->string('reference_no', 64)->nullable()->after('id');
            $table->unsignedBigInteger('unit_price')->default(0)->after('qty');
            $table->unsignedBigInteger('total_price')->default(0)->after('unit_price');
            $table->text('notes')->nullable()->after('tanggal');
        });

        Schema::table('product_keluar', function (Blueprint $table) {
            $table->string('reference_no', 64)->nullable()->after('id');
            $table->unsignedBigInteger('unit_price')->default(0)->after('qty');
            $table->unsignedBigInteger('total_price')->default(0)->after('unit_price');
            $table->text('notes')->nullable()->after('tanggal');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('product_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type', 24);
            $table->integer('qty_change');
            $table->integer('qty_before');
            $table->integer('qty_after');
            $table->string('reason')->nullable();
            $table->string('reference_type', 32)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->date('occurred_at');
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['product_id', 'occurred_at']);
            $table->index(['type', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');

        Schema::table('product_keluar', function (Blueprint $table) {
            $table->dropColumn(['reference_no', 'unit_price', 'total_price', 'notes']);
        });

        Schema::table('product_masuk', function (Blueprint $table) {
            $table->dropColumn(['reference_no', 'unit_price', 'total_price', 'notes']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'unit', 'reorder_level']);
        });
    }
};
