<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\KitchenQueue;
use App\Models\Order;
use App\Models\Branch;
use App\Services\KitchenQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class KitchenQueueServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(KitchenQueueService::class);
    }

    /** @test */
    public function it_calculates_priority_correctly()
    {
        $order = Order::factory()->create([
            'order_type' => 'dine_in',
            'table_number' => '5',
        ]);

        $priority = $this->service->calculatePriority($order);

        $this->assertContains($priority, ['low', 'normal', 'high', 'urgent']);
    }

    /** @test */
    public function it_detects_delayed_items()
    {
        $branch = Branch::factory()->create();

        // Create a delayed item
        KitchenQueue::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'preparing',
            'queued_at' => now()->subMinutes(30),
            'estimated_prep_time' => 10,
        ]);

        // Create a normal item
        KitchenQueue::factory()->create([
            'branch_id' => $branch->id,
            'status' => 'preparing',
            'queued_at' => now()->subMinutes(5),
            'estimated_prep_time' => 10,
        ]);

        $delayedItems = $this->service->getDelayedItems($branch->id);

        $this->assertCount(1, $delayedItems);
    }

    /** @test */
    public function it_advances_status_through_workflow()
    {
        $queueItem = KitchenQueue::factory()->create(['status' => 'pending']);

        $nextStatus = $this->service->getNextStatus($queueItem->status);
        $this->assertEquals('preparing', $nextStatus);

        $queueItem->update(['status' => 'preparing']);
        $nextStatus = $this->service->getNextStatus($queueItem->status);
        $this->assertEquals('cooking', $nextStatus);

        $queueItem->update(['status' => 'cooking']);
        $nextStatus = $this->service->getNextStatus($queueItem->status);
        $this->assertEquals('ready', $nextStatus);

        $queueItem->update(['status' => 'ready']);
        $nextStatus = $this->service->getNextStatus($queueItem->status);
        $this->assertEquals('served', $nextStatus);
    }

    /** @test */
    public function it_filters_queue_by_status()
    {
        $branch = Branch::factory()->create();

        KitchenQueue::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'status' => 'pending',
        ]);

        KitchenQueue::factory()->count(3)->create([
            'branch_id' => $branch->id,
            'status' => 'preparing',
        ]);

        $pendingItems = $this->service->getQueueByStatus($branch->id, 'pending');
        $preparingItems = $this->service->getQueueByStatus($branch->id, 'preparing');

        $this->assertCount(2, $pendingItems);
        $this->assertCount(3, $preparingItems);
    }

    /** @test */
    public function it_assigns_chef_to_queue_item()
    {
        $queueItem = KitchenQueue::factory()->create([
            'status' => 'preparing',
            'assigned_chef_id' => null,
        ]);

        $chefId = 'chef-uuid-123';
        $updated = $this->service->assignChef($queueItem->id, $chefId);

        $this->assertEquals($chefId, $updated->assigned_chef_id);
        $this->assertNotNull($updated->chef_assigned_at);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
