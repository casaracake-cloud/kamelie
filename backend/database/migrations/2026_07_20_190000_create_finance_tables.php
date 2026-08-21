<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_terms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('name', 100);
            $table->boolean('is_credit')->default(false);
            $table->integer('days_to_due')->default(0);
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        Schema::create('account_receivables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('customer_id');
            $table->uuid('source_document_id')->nullable(); // SalesOrder ID
            $table->string('source_document_type')->nullable(); // 'sales_order'
            
            $table->decimal('amount_total', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('amount_due', 12, 2);
            
            $table->date('due_date')->nullable();
            $table->string('status', 50)->default('Open'); // Open, PartiallyPaid, Paid, Cancelled
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
        });

        Schema::create('account_payables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('supplier_id');
            $table->uuid('source_document_id')->nullable(); // PurchaseOrder ID
            $table->string('source_document_type')->nullable(); // 'purchase_order'
            
            $table->decimal('amount_total', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('amount_due', 12, 2);
            
            $table->date('due_date')->nullable();
            $table->string('status', 50)->default('Open'); // Open, PartiallyPaid, Paid, Cancelled
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('cascade');
        });

        Schema::create('payment_applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            // Polymorphic relation to Receivable or Payable
            $table->uuid('obligation_id');
            $table->string('obligation_type', 50); // 'receivable' | 'payable'
            
            $table->uuid('cash_transaction_id')->nullable();
            $table->decimal('amount_applied', 12, 2);
            $table->timestamp('applied_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            // 'cash_transaction_id' would link to Cash module if Cash saves explicit transactions, 
            // for MVP we can just store the reference string or ID.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_applications');
        Schema::dropIfExists('account_payables');
        Schema::dropIfExists('account_receivables');
        Schema::dropIfExists('payment_terms');
    }
};
