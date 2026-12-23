<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspection_histories', function (Blueprint $table) {
            $table->string('checksheet_code', 40)->nullable()->after('id')->index();
            $table->string('shift', 30)->nullable()->after('inspection_date');
            $table->json('checksheet_items')->nullable()->after('reason');
        });

        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->string('damage_type', 150)->nullable()->after('part_id')->index();
            $table->dateTime('target_completion_at')->nullable()->after('priority')->index();
        });

        // Seed kamus awal Master Inspection (kerusakan, tindakan, alasan) jika masih kosong
        if (DB::table('master_inspections')->whereNull('deleted_at')->count() === 0) {
            $now = now();
            $defaults = [
                ['type' => 'kerusakan', 'name' => 'Pin Ejector Bengkok / Patah', 'description' => 'Pin ejector mengalami keausan, bengkok, atau patah saat proses ejeksi'],
                ['type' => 'kerusakan', 'name' => 'Kebocoran Cooling / Seal O-Ring', 'description' => 'Saluran pendingin atau seal o-ring bocor / mengeras'],
                ['type' => 'kerusakan', 'name' => 'Flash / Burry pada Parting Line', 'description' => 'Celah parting line melebar menyebabkan flash pada hasil cetak'],
                ['type' => 'kerusakan', 'name' => 'Cavity / Core Tergores atau Aus', 'description' => 'Permukaan cavity atau core mengalami goresan / soldering / erosi'],
                ['type' => 'kerusakan', 'name' => 'Slider / Lifter Macet atau Longgar', 'description' => 'Mekanisme slider atau angular pin tidak bergerak mulus'],
                ['type' => 'kerusakan', 'name' => 'Spring Ejector Lemah / Patah', 'description' => 'Pegas pengembali pelat ejector kehilangan elastisitas atau patah'],
                ['type' => 'kerusakan', 'name' => 'Baut Clamping / Assembly Kendur', 'description' => 'Pengikat mold longgar atau drat aus'],
                ['type' => 'kerusakan', 'name' => 'Gas Vent Tersumbat', 'description' => 'Saluran pembuangan gas kotor sehingga menyebabkan short shot / porosity'],
                ['type' => 'tindakan', 'name' => 'Penggantian Spare Part Baru', 'description' => 'Ganti komponen rusak dengan stok spare part baru'],
                ['type' => 'tindakan', 'name' => 'Polishing & Cleaning Cavity', 'description' => 'Pembersihan kerak dan pemolesan permukaan cavity/core'],
                ['type' => 'tindakan', 'name' => 'Welding & Machining Ulang', 'description' => 'Pengelasan laser/TIG dan proses machining presisi'],
                ['type' => 'tindakan', 'name' => 'Pelumasan & Penyetelan Ulang', 'description' => 'Pemberian grease tahan panas dan penyetelan clearance'],
                ['type' => 'tindakan', 'name' => 'Flushing Saluran Cooling', 'description' => 'Pembersihan kerak saluran pendingin dan penggantian seal'],
                ['type' => 'alasan', 'name' => 'Mencapai Batas Max Shoot', 'description' => 'Umur pakai komponen mendekati atau melewati batas shoot'],
                ['type' => 'alasan', 'name' => 'Fatigue / Kelelahan Thermal', 'description' => 'Retak rambut atau aus akibat siklus panas tinggi berulang'],
                ['type' => 'alasan', 'name' => 'Operasional / Misalignment Mesin', 'description' => 'Ketidaksesuaian setting clamping atau tekanan injeksi'],
                ['type' => 'alasan', 'name' => 'Preventive Maintenance Terjadwal', 'description' => 'Penggantian preventif sesuai jadwal perawatan rutin'],
            ];

            foreach ($defaults as $row) {
                DB::table('master_inspections')->insert([
                    'type' => $row['type'],
                    'part_id' => null,
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('inspection_histories', function (Blueprint $table) {
            $table->dropIndex(['checksheet_code']);
            $table->dropColumn(['checksheet_code', 'shift', 'checksheet_items']);
        });

        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->dropIndex(['damage_type']);
            $table->dropIndex(['target_completion_at']);
            $table->dropColumn(['damage_type', 'target_completion_at']);
        });
    }
};
