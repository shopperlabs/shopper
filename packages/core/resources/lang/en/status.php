<?php

declare(strict_types=1);

return [
    'archived' => 'Archived',
    'awaiting' => 'Awaiting',
    'cancelled' => 'Cancelled',
    'completed' => 'Completed',
    'new' => 'New',
    'not_paid' => 'Not paid',
    'not_refunded' => 'Not refunded',
    'partial-refund' => 'Partially refunded',
    'pending' => 'Pending',
    'processing' => 'Processing',
    'treatment' => 'Treatment',
    'refunded' => 'Refunded',
    'rejected' => 'Rejected',

    'payment' => [
        'partially_paid' => 'Partially paid',
        'pending' => 'Payment pending',
        'authorized' => 'Authorized',
        'paid' => 'Paid',
        'partially_refunded' => 'Partially refunded',
        'refunded' => 'Refunded',
        'voided' => 'Voided',
    ],

    'shipping' => [
        'unfulfilled' => 'Unfulfilled',
        'partially_shipped' => 'Partially shipped',
        'shipped' => 'Shipped',
        'partially_delivered' => 'Partially delivered',
        'delivered' => 'Delivered',
        'partially_returned' => 'Partially returned',
        'returned' => 'Returned',
    ],

    'fulfillment' => [
        'pending' => 'Awaiting fulfillment',
        'forwarded' => 'Forwarded to Supplier',
        'processing' => 'Preparing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ],

    'shipment' => [
        'pending' => 'Label created',
        'picked_up' => 'Picked up',
        'in_transit' => 'In transit',
        'at_sorting_center' => 'At sorting center',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'delivery_failed' => 'Delivery failed',
        'returned' => 'Returned',
    ],

    'stock' => [
        'reserved' => 'Reserved for order',
        'cancelled' => 'Released from cancelled order',
    ],

    'discount' => [
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'active' => 'Active',
        'disabled' => 'Disabled',
        'expired' => 'Expired',
        'limit_reached' => 'Limit reached',
        'inapplicable' => 'Inapplicable',
    ],

    'campaign' => [
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'active' => 'Active',
        'disabled' => 'Disabled',
        'expired' => 'Expired',
        'budget_exhausted' => 'Budget exhausted',
    ],
];
