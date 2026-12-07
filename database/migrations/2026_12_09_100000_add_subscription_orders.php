<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per Razorpay order a masjid starts; becomes "paid" once the payment is verified.
        Schema::create('subscription_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('masjid_id')->constrained('masjids');
            $table->foreignId('plan_id')->nullable()->constrained('plans');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('razorpay_order_id', 60)->unique();
            $table->string('razorpay_payment_id', 60)->nullable()->unique();
            $table->unsignedSmallInteger('months');
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('created')->index();
            $table->foreignId('subscription_payment_id')->nullable()->constrained('subscription_payments');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // The standard plan costs ₹299 a month (was a ₹999 placeholder).
        DB::table('plans')->where('name', 'Standard')->where('price_monthly', 999)->update(['price_monthly' => 299]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_orders');
        DB::table('plans')->where('name', 'Standard')->where('price_monthly', 299)->update(['price_monthly' => 999]);
    }
};
