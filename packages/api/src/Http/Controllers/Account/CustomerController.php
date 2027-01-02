<?php

declare(strict_types=1);

namespace Shopper\Api\Http\Controllers\Account;

use Illuminate\Http\Request;
use Shopper\Api\Http\Requests\Account\UpdateProfileRequest;
use Shopper\Api\Http\Resources\CustomerResource;

final class CustomerController
{
    public function show(Request $request): CustomerResource
    {
        return CustomerResource::make($request->user());
    }

    public function update(UpdateProfileRequest $request): CustomerResource
    {
        $customer = $request->user();

        $customer->forceFill($request->validated())->save();

        return CustomerResource::make($customer);
    }
}
