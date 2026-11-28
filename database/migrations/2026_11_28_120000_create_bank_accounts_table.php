<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name'); // e.g. "Bank BRI", "BCA", "QRIS"
            $table->string('account_number'); // e.g. "036801090268503"
            $table->string('account_name'); // e.g. "Ida Ayu Ika Pramesti Kesuma"
            $table->string('qr_code_image')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed default bank account (BRI a.n. Ida Ayu Ika Pramesti Kesuma)
        DB::table('bank_accounts')->insert([
            'bank_name' => 'Bank BRI',
            'account_number' => '036801090268503',
            'account_name' => 'Ida Ayu Ika Pramesti Kesuma',
            'instructions' => 'Pastikan nominal transfer sesuai dengan total biaya pendaftaran. Simpan struk/tangkapan layar bukti transfer untuk diunggah.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
