<?php

declare(strict_types=1);

namespace Shopper\Cart;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Session\SessionManager;
use Shopper\Cart\Exceptions\CartCompletedException;
use Shopper\Cart\Exceptions\CartOwnedByAnotherCustomerException;
use Shopper\Cart\Exceptions\PaymentSessionCollectedException;
use Shopper\Cart\Models\Cart;
use Shopper\Cart\Models\Contracts\Cart as CartContract;
use Shopper\Core\Models\Contracts\Channel as ChannelContract;
use Throwable;

final class CartSessionManager
{
    public function __construct(
        private readonly SessionManager $session,
    ) {}

    public function current(): ?Cart
    {
        $cartId = $this->session->get($this->sessionKey());

        if ($cartId) {
            /** @var Cart|null $cart */
            $cart = resolve(CartContract::class)::query()->find($cartId);

            if ($cart && ! $cart->isCompleted()) {
                return $cart;
            }
        }

        if (config('shopper.cart.session.auto_create')) {
            return $this->create();
        }

        return null;
    }

    /**
     * @param  array{currency_code?: string, channel_id?: int, zone_id?: int}  $attributes
     */
    public function create(array $attributes = []): Cart
    {
        $attributes['channel_id'] ??= resolve(ChannelContract::class)::query()->where('is_default', true)->value('id');

        /** @var Cart $cart */
        $cart = resolve(CartContract::class)::query()->create(array_merge([
            'currency_code' => shopper_currency(),
        ], $attributes));

        $this->session->put($this->sessionKey(), $cart->id);

        return $cart;
    }

    public function use(Cart $cart): void
    {
        $this->session->put($this->sessionKey(), $cart->id);
    }

    public function forget(): void
    {
        $this->session->forget($this->sessionKey());
    }

    /**
     * Attach the session cart to the user who just signed in
     */
    public function associate(Authenticatable $user): void
    {
        $cart = $this->current();

        if (! $cart) {
            return;
        }

        try {
            $this->use(resolve(CartManager::class)->transfer($cart, $user->getAuthIdentifier()));
        } catch (CartCompletedException|CartOwnedByAnotherCustomerException|ModelNotFoundException) {
            $this->forget();
        } catch (PaymentSessionCollectedException) {
            $this->use($cart);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function sessionKey(): string
    {
        return config('shopper.cart.session.key', 'shopper_cart');
    }
}
