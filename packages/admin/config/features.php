<?php

declare(strict_types=1);

use Shopper\Enum\FeatureState;

return [

    /*
    |--------------------------------------------------------------------------
    | Shopper Features
    |--------------------------------------------------------------------------
    |
    | If you want extends your shopper admin panel with custom components features,
    | Here you can specify custom Feature for each feature available on Shopper.
    |
    | Each feature has its own components, routes and views. Once you have disabled it,
    | its menu and all its views will no longer be accessible on the admin panel.
    | Disabling "discount" or "campaign" also stops their promotions at checkout.
    |
    */

    'attribute' => FeatureState::Enabled,
    'brand' => FeatureState::Enabled,
    'campaign' => FeatureState::Enabled,
    'category' => FeatureState::Enabled,
    'collection' => FeatureState::Enabled,
    'discount' => FeatureState::Enabled,
    'review' => FeatureState::Enabled,
    'supplier' => FeatureState::Disabled,
    'tag' => FeatureState::Enabled,

];
