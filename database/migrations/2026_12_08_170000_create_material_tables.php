<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Materials, purchasing and site stock. All new tables, so nothing already
 * stored changes.
 *
 * Quantities are whole thousandths of a unit, the way money is whole paise:
 * 12.5 bags is 12500. Rates and amounts are paise.
 */
return new class extends Migration
{
    public function up(): void
    {
        // What the group buys: cement, steel, sand. Shared across projects, so
        // a rate negotiated once is on hand everywhere.
        Schema::create('materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('code', 40)->nullable()->comment('the group\'s own code, if it keeps one');
            $table->string('unit', 16)->default('nos')->comment('bag, kg, ton, cft, brass, nos');
            $table->string('category', 24)->default('other');
            $table->string('hsn', 16)->nullable();
            $table->unsignedBigInteger('rate')->default(0)->comment('usual rate in paise per unit');
            $table->unsignedBigInteger('reorder_level')->default(0)->comment('thousandths; 0 means no warning');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'is_active', 'name']);
            $table->index(['company_id', 'category']);
        });

        // An order placed with a vendor.
        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20)->comment('PO-0001');
            $table->foreignId('vendor_id')->nullable()->constrained('construction_parties')->nullOnDelete();
            $table->string('status', 16)->default('draft');
            $table->date('ordered_on');
            $table->date('expected_on')->nullable();
            $table->unsignedBigInteger('items_total')->default(0)->comment('paise, the lines added up');
            $table->unsignedBigInteger('tax')->default(0)->comment('paise');
            $table->unsignedBigInteger('other_charges')->default(0)->comment('paise, freight and the like');
            $table->unsignedBigInteger('total')->default(0)->comment('paise');
            $table->string('delivery_to', 160)->nullable();
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'project_id', 'status']);
            $table->index(['company_id', 'ordered_on']);
        });

        // One material on an order.
        Schema::create('purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('quantity')->comment('thousandths of the material\'s unit');
            $table->unsignedBigInteger('received')->default(0)->comment('thousandths delivered so far');
            $table->unsignedBigInteger('rate')->comment('paise per unit');
            $table->unsignedBigInteger('amount')->comment('paise, quantity x rate');
            $table->string('note', 255)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['purchase_order_id', 'position']);
            $table->index(['company_id', 'material_id']);
        });

        // Every movement of stock on a site: what came in, what went out to the
        // work, what came back. Stock in hand is these added up.
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16)->comment('receipt, issue, return, adjustment');
            $table->bigInteger('quantity')->comment('thousandths, signed: in is positive, out is negative');
            $table->unsignedBigInteger('rate')->default(0)->comment('paise per unit, for receipts');
            $table->bigInteger('amount')->default(0)->comment('paise, signed like the quantity');
            $table->date('happened_on');
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('construction_milestones')->nullOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('construction_parties')->nullOnDelete()->comment('vendor who delivered, or contractor who took it');
            $table->string('issued_to', 120)->nullable()->comment('the person or gang on site');
            $table->string('challan', 80)->nullable()->comment('delivery challan or bill number');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'project_id', 'material_id']);
            $table->index(['company_id', 'happened_on']);
            $table->index(['company_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('materials');
    }
};
