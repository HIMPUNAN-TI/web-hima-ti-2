<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'ticket_code')) {
                $table->string('ticket_code')->nullable()->unique()->after('receipt_number');
            }
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('payment_id')->unique(); // Mencegah pencatatan kehadiran ganda
            $table->string('ticket_code');
            $table->unsignedBigInteger('scanned_by')->nullable();
            $table->timestamp('checked_in_at');
            $table->timestamps();

            $table->index(['event_id', 'ticket_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'ticket_code')) {
                $table->dropUnique(['ticket_code']);
                $table->dropColumn('ticket_code');
            }
        });
    }
};
