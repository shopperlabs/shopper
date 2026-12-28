<?php

declare(strict_types=1);

return [

    'save' => ':item successfully save',
    'create' => ':item successfully created',
    'update' => ':item successfully updated',
    'delete' => ':item successfully deleted',
    'enabled' => ':item has successfully enabled',
    'disabled' => ':item has successfully disabled',
    'verified' => ':item has successfully verified',
    'approved' => ':item has successfully approved',
    'disapproved' => ':item has successfully disapproved',
    'visibility' => ':item has successfully updated visibility',
    'saved' => 'Saved',

    'attributes' => [
        'remove' => 'The attribute has been removed successfully',
        'enable' => 'The attribute has been enabled successfully',
        'disable' => 'The attribute has been disabled successfully',
    ],

    'auth' => [
        'password' => 'This password does not match our records.',
    ],

    'store_info' => 'Shop informations have been successfully updated',

    'inventory' => [
        'removed' => 'Inventory Successfully removed.',
        'updated' => 'Stock successfully updated.',
    ],

    'initialize' => 'Store successfully setup, you can now manage everything.',

    'legal' => 'Your legal policy has been successfully updated',

    'users_roles' => [
        'role_added' => 'A role has been successfully created',
        'role_deleted' => 'Role deleted successfully.',
        'admin_deleted' => 'Admin deleted successfully',
        'user_id_copied' => 'User ID copied to clipboard',
        'permission_add' => 'A new permission has been create and add to this role',
        'permission_revoke' => 'Permission :permission has been revoked to this role',
        'permission_allow' => 'Permission :permission has been given to this role',
        'password_changed' => 'You have been successfully updated your password',
        'current_password' => 'That is not your current password.',
        'profile_update' => 'Your profile have been successfully updated',
        'two_factor_enabled' => 'You have successfully enabled two-factor authentication',
        'two_factor_disabled' => 'You have successfully disabled two-factor authentication',
        'two_factor_generate' => 'You have successfully regenerated your two-factor authentication recovery codes.',
    ],

    'passkeys' => [
        'registered' => 'Your passkey has been registered successfully',
        'deleted' => 'Your passkey has been deleted successfully',
        'failed' => 'Unable to register your passkey',
    ],

    'orders' => [
        'archived' => 'Order successfully archived',
    ],

    'payment' => [
        'add' => 'The payment method have been correctly save!',
        'update' => 'Your payment method have been correctly updated',
    ],

    'carrier' => [
        'add' => 'The carrier has been successfully added!',
        'update' => 'The carrier has been successfully updated.',
    ],

    'products' => [
        'remove' => 'The :item has been correctly removed.',
    ],

    'shipments' => [
        'label_created' => 'Shipping label created',
    ],

    'unauthorized' => [
        'title' => 'Unauthorized',
        'body' => 'You do not have permission to perform this action.',
        'administrator_role' => 'Only an administrator can manage the administrator role.',
        'customer_role' => 'The customer role cannot be managed from the team settings.',
        'administrator_only' => 'Only an administrator can create or delete a permission.',
        'permission_scope' => 'You can only grant a permission that you hold yourself.',
        'protected_permission' => 'This permission is required by the panel and cannot be deleted.',
    ],

    'database' => [
        'view_product' => 'View product',
        'view_products' => 'View products',
        'product_import' => [
            'title' => 'Product import finished',
            'body' => ':imported products imported, :failed failed.',
        ],
        'low_stock' => [
            'title' => 'Low stock',
            'body' => ':product: :stock left, for a safety stock of :threshold.',
        ],
        'open' => 'Open notifications',
        'view_order' => 'View order',
        'order_created' => [
            'title' => 'New order received',
            'body' => 'Order :number has just been placed.',
        ],
        'order_paid' => [
            'title' => 'Order paid',
            'body' => 'Payment for order :number has been received.',
        ],
        'payment_failed' => [
            'title' => 'Payment failed',
            'body' => 'A payment attempt for order :number has failed.',
        ],
        'payment_voided' => [
            'title' => 'Payment voided',
            'body' => 'The payment authorization for order :number was voided after the order shipped. Collect the payment another way, then mark the order as paid.',
        ],
        'refund_failed' => [
            'title' => 'Refund failed',
            'body' => 'A refund attempt for order :number has failed.',
        ],
    ],

];
