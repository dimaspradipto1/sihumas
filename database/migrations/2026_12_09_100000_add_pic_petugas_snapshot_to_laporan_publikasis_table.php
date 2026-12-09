<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_publikasis', function (Blueprint $table) {
            $table->json('pic_petugas_snapshot')->nullable()->after('tgl_selesai');
            $table->string('pic_petugas_snapshot_source')->nullable()->after('pic_petugas_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_publikasis', function (Blueprint $table) {
            $table->dropColumn(['pic_petugas_snapshot', 'pic_petugas_snapshot_source']);
        });
    }
};
