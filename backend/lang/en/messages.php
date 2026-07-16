<?php

return [
    // General
    'success' => 'Operation completed successfully',
    'error' => 'An error occurred while processing the request',
    'not_found' => 'The requested item was not found',
    'created' => 'Created successfully',
    'updated' => 'Updated successfully',
    'deleted' => 'Deleted successfully',
    'restored' => 'Restored successfully',

    // Restaurant
    'restaurant' => [
        'created' => 'Restaurant created successfully',
        'updated' => 'Restaurant updated successfully',
        'deleted' => 'Restaurant deleted successfully',
        'not_found' => 'Restaurant not found',
    ],

    // Branch
    'branch' => [
        'created' => 'Branch created successfully',
        'updated' => 'Branch updated successfully',
        'deleted' => 'Branch deleted successfully',
        'not_found' => 'Branch not found',
    ],

    // Menu
    'menu' => [
        'category_created' => 'Category created successfully',
        'category_updated' => 'Category updated successfully',
        'category_deleted' => 'Category deleted successfully',
        'item_created' => 'Item created successfully',
        'item_updated' => 'Item updated successfully',
        'item_deleted' => 'Item deleted successfully',
        'item_not_available' => 'This item is currently unavailable',
    ],

    // Order
    'order' => [
        'created' => 'Order created successfully',
        'updated' => 'Order updated successfully',
        'cancelled' => 'Order cancelled',
        'completed' => 'Order completed',
        'not_found' => 'Order not found',
        'cannot_cancel' => 'Cannot cancel this order',
        'already_paid' => 'Order has already been paid',
    ],

    // Customer
    'customer' => [
        'created' => 'Customer created successfully',
        'updated' => 'Customer updated successfully',
        'deleted' => 'Customer deleted successfully',
        'not_found' => 'Customer not found',
    ],

    // Inventory
    'inventory' => [
        'updated' => 'Inventory updated successfully',
        'low_stock' => 'Low stock for this item',
        'out_of_stock' => 'This item is out of stock',
    ],

    // Payment
    'payment' => [
        'success' => 'Payment successful',
        'failed' => 'Payment failed',
        'refunded' => 'Payment refunded successfully',
    ],
];
