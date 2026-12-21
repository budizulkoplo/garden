<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->string('nota_no', 50);
            $table->string('namatransaksi');
            $table->date('tanggal');
            $table->string('vendor_name')->nullable();
            $table->string('rekening_name');
            $table->string('paymen_method', 20);
            $table->date('tgl_tempo')->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('ppn', 14, 2)->default(0);
            $table->decimal('diskon', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('status', 20)->default('open');
            $table->string('bukti_nota')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_unit_id', 'nota_no']);
            $table->index(['company_unit_id', 'tanggal']);
        });

        Schema::create('asset_transaction_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_transaction_id')->constrained('asset_transactions')->cascadeOnDelete();
            $table->string('idkodetransaksi', 50);
            $table->string('description');
            $table->decimal('nominal', 14, 2)->default(0);
            $table->decimal('jml', 14, 3)->default(1);
            $table->decimal('total', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('asset_transaction_id')->constrained('asset_transactions')->cascadeOnDelete();
            $table->string('kode_aset', 80);
            $table->string('nama_aset');
            $table->string('idkodetransaksi', 50);
            $table->date('tanggal_pembelian');
            $table->date('tanggal_mulai_susut');
            $table->decimal('harga_perolehan', 14, 2)->default(0);
            $table->decimal('nilai_residu', 14, 2)->default(0);
            $table->unsignedInteger('umur_ekonomis');
            $table->string('metode_penyusutan', 30);
            $table->decimal('persentase_susut', 5, 2)->nullable();
            $table->string('status', 20)->default('aktif');
            $table->string('lokasi', 100)->nullable();
            $table->string('pic', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['company_unit_id', 'kode_aset']);
            $table->index(['company_unit_id', 'status']);
        });

        Schema::create('asset_depreciations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->date('periode');
            $table->unsignedInteger('bulan_ke');
            $table->decimal('nilai_penyusutan', 14, 2)->default(0);
            $table->decimal('akumulasi_penyusutan', 14, 2)->default(0);
            $table->decimal('nilai_buku', 14, 2)->default(0);
            $table->string('status', 20)->default('terbentuk');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['asset_id', 'periode']);
        });

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            $permission = Permission::findOrCreate('garden.assets', 'web');
            foreach (['admin', 'manager'] as $roleName) {
                Role::findOrCreate($roleName, 'web')->givePermissionTo($permission);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_depreciations');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_transaction_items');
        Schema::dropIfExists('asset_transactions');

        if (Schema::hasTable('permissions')) {
            Permission::query()->where('guard_name', 'web')->where('name', 'garden.assets')->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
