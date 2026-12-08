<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['customers', 'suppliers', 'sales'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->renameColumn('nama', 'name');
                $table->renameColumn('alamat', 'address');
                $table->renameColumn('telepon', 'phone');
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('nama', 'name');
            $table->renameColumn('harga', 'price');
        });

        Schema::rename('product_masuk', 'purchases');
        Schema::table('purchases', function (Blueprint $table) {
            $table->renameColumn('tanggal', 'date');
        });

        Schema::rename('product_keluar', 'outgoing_products');
        Schema::table('outgoing_products', function (Blueprint $table) {
            $table->renameColumn('tanggal', 'date');
        });

        DB::table('stock_movements')->where('reference_type', 'product_masuk')->update(['reference_type' => 'purchase']);
        DB::table('stock_movements')->where('reference_type', 'product_keluar')->update(['reference_type' => 'outgoing']);
    }

    public function down(): void
    {
        DB::table('stock_movements')->where('reference_type', 'purchase')->update(['reference_type' => 'product_masuk']);
        DB::table('stock_movements')->where('reference_type', 'outgoing')->update(['reference_type' => 'product_keluar']);

        Schema::table('outgoing_products', function (Blueprint $table) {
            $table->renameColumn('date', 'tanggal');
        });
        Schema::rename('outgoing_products', 'product_keluar');

        Schema::table('purchases', function (Blueprint $table) {
            $table->renameColumn('date', 'tanggal');
        });
        Schema::rename('purchases', 'product_masuk');

        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('name', 'nama');
            $table->renameColumn('price', 'harga');
        });

        foreach (['customers', 'suppliers', 'sales'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->renameColumn('name', 'nama');
                $table->renameColumn('address', 'alamat');
                $table->renameColumn('phone', 'telepon');
            });
        }
    }
};
