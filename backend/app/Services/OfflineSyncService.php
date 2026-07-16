<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SyncQueue;
use App\Models\SyncConflict;
use App\Models\DeviceRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OfflineSyncService
{
    /**
     * Queue offline operation
     */
    public function queueOperation(array $data): SyncQueue
    {
        return SyncQueue::create([
            'tenant_id' => tenant('id'),
            'device_id' => $data['device_id'],
            'entity_type' => $data['entity_type'], // 'order', 'payment', etc.
            'entity_id' => $data['entity_id'] ?? null,
            'operation' => $data['operation'], // 'create', 'update', 'delete'
            'payload' => $data['payload'],
            'client_timestamp' => $data['client_timestamp'] ?? now(),
            'sequence_number' => $this->getNextSequence($data['device_id']),
            'status' => 'pending',
            'priority' => $data['priority'] ?? 5,
        ]);
    }

    /**
     * Process sync queue
     */
    public function processQueue(string $deviceId = null): array
    {
        $query = SyncQueue::where('status', 'pending')
            ->orderBy('priority', 'desc')
            ->orderBy('sequence_number', 'asc');

        if ($deviceId) {
            $query->where('device_id', $deviceId);
        }

        $items = $query->limit(100)->get();
        
        $results = [
            'processed' => 0,
            'failed' => 0,
            'conflicts' => 0,
        ];

        foreach ($items as $item) {
            try {
                $result = $this->processQueueItem($item);
                
                if ($result['success']) {
                    $item->update([
                        'status' => 'completed',
                        'processed_at' => now(),
                        'attempts' => $item->attempts + 1,
                    ]);
                    $results['processed']++;
                } elseif ($result['conflict']) {
                    $this->createConflict($item, $result['message']);
                    $results['conflicts']++;
                } else {
                    $item->update([
                        'status' => 'failed',
                        'error_message' => $result['message'],
                        'attempts' => $item->attempts + 1,
                    ]);
                    $results['failed']++;
                }
            } catch (\Exception $e) {
                Log::error('Sync queue processing error', [
                    'item_id' => $item->id,
                    'error' => $e->getMessage(),
                ]);
                
                $item->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'attempts' => $item->attempts + 1,
                ]);
                
                $results['failed']++;
            }
        }

        return $results;
    }

    /**
     * Process individual queue item
     */
    protected function processQueueItem(SyncQueue $item): array
    {
        return DB::transaction(function () use ($item) {
            $handler = $this->getHandlerForEntity($item->entity_type);
            
            if (!$handler) {
                return ['success' => false, 'message' => 'No handler for entity type'];
            }

            // Check for conflicts
            if ($conflict = $this->detectConflict($item)) {
                return [
                    'success' => false,
                    'conflict' => true,
                    'message' => $conflict,
                ];
            }

            // Process the operation
            try {
                $result = match ($item->operation) {
                    'create' => $handler->create($item->payload),
                    'update' => $handler->update($item->entity_id, $item->payload),
                    'delete' => $handler->delete($item->entity_id),
                    default => throw new \Exception('Invalid operation'),
                };

                return ['success' => true, 'result' => $result];
            } catch (\Exception $e) {
                return ['success' => false, 'message' => $e->getMessage()];
            }
        });
    }

    /**
     * Detect conflicts
     */
    protected function detectConflict(SyncQueue $item): ?string
    {
        if (!$item->entity_id || $item->operation === 'create') {
            return null;
        }

        $entityClass = $this->getEntityClass($item->entity_type);
        $entity = $entityClass::find($item->entity_id);

        if (!$entity) {
            if ($item->operation === 'update') {
                return 'Entity not found';
            }
            return null; // Already deleted
        }

        // Check version conflict
        if (isset($item->payload['version']) && isset($entity->version)) {
            if ($item->payload['version'] < $entity->version) {
                return 'Version conflict: entity was modified by another user';
            }
        }

        // Check timestamp conflict
        if (isset($entity->updated_at)) {
            $serverTime = $entity->updated_at;
            $clientTime = $item->client_timestamp;
            
            if ($serverTime->gt($clientTime)) {
                return 'Timestamp conflict: entity was modified after offline change';
            }
        }

        return null;
    }

    /**
     * Create conflict record
     */
    protected function createConflict(SyncQueue $item, string $reason): SyncConflict
    {
        $entityClass = $this->getEntityClass($item->entity_type);
        $serverData = $entityClass::find($item->entity_id);

        return SyncConflict::create([
            'tenant_id' => $item->tenant_id,
            'sync_queue_id' => $item->id,
            'device_id' => $item->device_id,
            'entity_type' => $item->entity_type,
            'entity_id' => $item->entity_id,
            'conflict_type' => 'version_mismatch',
            'client_data' => $item->payload,
            'server_data' => $serverData ? $serverData->toArray() : null,
            'client_timestamp' => $item->client_timestamp,
            'server_timestamp' => $serverData?->updated_at,
            'resolution_strategy' => 'manual', // or 'server_wins', 'client_wins', 'merge'
            'status' => 'pending',
            'detected_at' => now(),
        ]);
    }

    /**
     * Resolve conflict
     */
    public function resolveConflict(string $conflictId, string $strategy, ?array $mergedData = null): bool
    {
        $conflict = SyncConflict::findOrFail($conflictId);
        
        return DB::transaction(function () use ($conflict, $strategy, $mergedData) {
            $entityClass = $this->getEntityClass($conflict->entity_type);
            $entity = $entityClass::find($conflict->entity_id);

            $resolved = match ($strategy) {
                'server_wins' => true, // Do nothing, keep server data
                'client_wins' => $this->applyClientData($entity, $conflict->client_data),
                'merge' => $this->applyMergedData($entity, $mergedData),
                default => false,
            };

            if ($resolved) {
                $conflict->update([
                    'status' => 'resolved',
                    'resolution_strategy' => $strategy,
                    'resolved_at' => now(),
                    'resolved_by' => auth()->id(),
                ]);

                $conflict->syncQueue->update(['status' => 'completed']);
            }

            return $resolved;
        });
    }

    /**
     * Apply client data
     */
    protected function applyClientData($entity, array $data): bool
    {
        $entity->update($data);
        return true;
    }

    /**
     * Apply merged data
     */
    protected function applyMergedData($entity, array $data): bool
    {
        $entity->update($data);
        return true;
    }

    /**
     * Get entity class
     */
    protected function getEntityClass(string $entityType): string
    {
        return match ($entityType) {
            'order' => Order::class,
            'payment' => \App\Models\Payment::class,
            'order_item' => \App\Models\OrderItem::class,
            default => throw new \Exception('Unknown entity type'),
        };
    }

    /**
     * Get handler for entity
     */
    protected function getHandlerForEntity(string $entityType): ?object
    {
        // Return appropriate service class
        return match ($entityType) {
            'order' => app(OrderService::class),
            'payment' => app(PaymentService::class),
            default => null,
        };
    }

    /**
     * Get next sequence number
     */
    protected function getNextSequence(string $deviceId): int
    {
        return SyncQueue::where('device_id', $deviceId)->max('sequence_number') + 1;
    }

    /**
     * Register device for sync
     */
    public function registerDevice(array $data): DeviceRegistration
    {
        return DeviceRegistration::updateOrCreate(
            ['device_id' => $data['device_id']],
            [
                'tenant_id' => tenant('id'),
                'branch_id' => $data['branch_id'],
                'device_name' => $data['device_name'],
                'device_type' => $data['device_type'] ?? 'pos',
                'app_version' => $data['app_version'] ?? null,
                'last_sync_at' => now(),
                'is_active' => true,
            ]
        );
    }
}
