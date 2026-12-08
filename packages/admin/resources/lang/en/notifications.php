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

    'analytics' => 'Your analytics configurations have been correctly updated',

    'store_info' => 'Shop informations have been successfully updated',

    'inventory' => [
        'removed' => 'Inventory Successfully removed.',
    ],

    'initialize' => 'Store successfully setup, you can now manage everything.',

    'legal' => 'Your legal policy has been successfully updated',

    'users_roles' => [
        'role_added' => 'A role has been successfully created',
        'role_deleted' => 'Role deleted successfully.',
        'admin_deleted' => 'Admin deleted successfully',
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

    'unauthorized' => [
        'title' => 'Unauthorized',
        'body' => 'You do not have permission to perform this action.',
        'administrator_role' => 'Only an administrator can manage the administrator role.',
        'customer_role' => 'The customer role cannot be managed from the team settings.',
        'administrator_only' => 'Only an administrator can create or delete a permission.',
        'permission_scope' => 'You can only grant a permission that you hold yourself.',
        'protected_permission' => 'This permission is required by the panel and cannot be deleted.',
    ],

];
