<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Tenant;
use App\Models\Supplier;
use App\Models\RFQ;
use App\Models\Quotation;
use App\Models\PurchaseRequest;
use App\Models\PurchaseOrder;
use App\Models\GoodsReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProcurementTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $tenant;
    protected $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $this->supplier = Supplier::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_create_supplier()
    {
        $response = $this->postJson('/api/procurement/suppliers', [
            'name' => 'Test Supplier',
            'email' => 'supplier@test.com',
            'phone' => '+9641234567890',
            'supplier_type' => 'distributor',
            'payment_terms' => 'credit_30',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['id', 'supplier_code', 'name'],
            ]);

        $this->assertDatabaseHas('suppliers', [
            'name' => 'Test Supplier',
            'tenant_id' => $this->tenant->id,
        ]);
    }

    /** @test */
    public function it_can_evaluate_supplier()
    {
        $response = $this->postJson("/api/procurement/suppliers/{$this->supplier->id}/evaluate", [
            'evaluation_date' => now()->toDateString(),
            'evaluation_period' => 'Q1 2024',
            'quality_score' => 8,
            'delivery_score' => 9,
            'pricing_score' => 7,
            'service_score' => 8,
            'compliance_score' => 9,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('supplier_evaluations', [
            'supplier_id' => $this->supplier->id,
        ]);

        // Check supplier performance score updated
        $this->supplier->refresh();
        $this->assertGreaterThan(0, $this->supplier->performance_score);
    }

    /** @test */
    public function it_can_create_rfq()
    {
        $response = $this->postJson('/api/procurement/rfqs', [
            'title' => 'Fresh Vegetables RFQ',
            'issue_date' => now()->toDateString(),
            'submission_deadline' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'item_name' => 'Tomatoes',
                    'quantity' => 100,
                    'unit' => 'kg',
                ],
                [
                    'item_name' => 'Onions',
                    'quantity' => 50,
                    'unit' => 'kg',
                ],
            ],
        ]);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('rfqs', [
            'title' => 'Fresh Vegetables RFQ',
            'tenant_id' => $this->tenant->id,
        ]);

        $this->assertDatabaseCount('rfq_items', 2);
    }

    /** @test */
    public function it_can_issue_rfq_to_suppliers()
    {
        $rfq = RFQ::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'draft',
        ]);

        $response = $this->postJson("/api/procurement/rfqs/{$rfq->id}/issue", [
            'supplier_ids' => [$this->supplier->id],
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('rfqs', [
            'id' => $rfq->id,
            'status' => 'issued',
        ]);
    }

    /** @test */
    public function it_can_compare_quotations()
    {
        $rfq = RFQ::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'in_review',
        ]);

        // Create multiple quotations
        Quotation::factory()->count(3)->create([
            'rfq_id' => $rfq->id,
            'tenant_id' => $this->tenant->id,
            'status' => 'submitted',
        ]);

        $response = $this->getJson("/api/procurement/rfqs/{$rfq->id}/compare");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'rfq',
                    'quotations',
                    'recommendation',
                ],
            ]);
    }

    /** @test */
    public function it_can_create_purchase_request()
    {
        $response = $this->postJson('/api/procurement/purchase-requests', [
            'title' => 'Kitchen Supplies Request',
            'requested_date' => now()->toDateString(),
            'required_by_date' => now()->addDays(5)->toDateString(),
            'priority' => 'normal',
            'items' => [
                [
                    'item_name' => 'Cooking Oil',
                    'quantity' => 20,
                    'unit' => 'liter',
                ],
            ],
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('purchase_requests', [
            'title' => 'Kitchen Supplies Request',
            'status' => 'draft',
        ]);
    }

    /** @test */
    public function it_can_approve_purchase_request()
    {
        $pr = PurchaseRequest::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'pending_approval',
        ]);

        $response = $this->postJson("/api/procurement/purchase-requests/{$pr->id}/approve", [
            'notes' => 'Approved',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $pr->id,
            'status' => 'approved',
        ]);
    }

    /** @test */
    public function it_can_convert_pr_to_po()
    {
        $pr = PurchaseRequest::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'approved',
        ]);

        $response = $this->postJson("/api/procurement/purchase-requests/{$pr->id}/convert-to-po", [
            'supplier_id' => $this->supplier->id,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('purchase_orders', [
            'purchase_request_id' => $pr->id,
            'supplier_id' => $this->supplier->id,
        ]);
    }

    /** @test */
    public function it_can_create_goods_receipt()
    {
        $po = PurchaseOrder::factory()->create([
            'tenant_id' => $this->tenant->id,
            'supplier_id' => $this->supplier->id,
            'status' => 'sent',
        ]);

        $poItem = $po->items()->create([
            'item_name' => 'Test Item',
            'quantity' => 10,
            'unit' => 'piece',
            'unit_price' => 100,
            'subtotal' => 1000,
            'total' => 1000,
        ]);

        $response = $this->postJson("/api/procurement/purchase-orders/{$po->id}/goods-receipts", [
            'received_date' => now()->toIsoString(),
            'delivery_note_number' => 'DN-123',
            'items' => [
                [
                    'purchase_order_item_id' => $poItem->id,
                    'received_quantity' => 10,
                ],
            ],
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('goods_receipts', [
            'purchase_order_id' => $po->id,
        ]);
    }
}
