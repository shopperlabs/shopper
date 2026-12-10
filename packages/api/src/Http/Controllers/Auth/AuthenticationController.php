<?php

declare(strict_types=1);

namespace Shopper\Api\Http\Controllers\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;
use Shopper\Api\Actions\RegisterCustomerAction;
use Shopper\Api\Actions\TransferCartAction;
use Shopper\Api\Concerns\ResolvesChannel;
use Shopper\Api\Http\Requests\Auth\LoginRequest;
use Shopper\Api\Http\Requests\Auth\RegisterRequest;
use Shopper\Api\Http\Resources\CustomerResource;
use Shopper\Cart\Exceptions\PaymentSessionCollectedException;
use Shopper\Cart\Models\Cart;
use Shopper\Cart\Models\Contracts\Cart as CartContract;
use Shopper\Http\Enum\ErrorCode;
use Shopper\Http\Exceptions\ApiValidationException;
use Shopper\Http\Support\DashboardAccess;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class AuthenticationController
{
    use ResolvesChannel;

    public function __construct(
        private readonly TransferCartAction $transferCart,
        private readonly RateLimiter $limiter,
    ) {}

    /**
     * Create a customer account and open a session.
     *
     * An optional `cart_id` attaches the guest cart to the new account.
     * `meta.cart_id` is the customer's open cart on the request's channel after
     * the call, the guest cart folded into it when one was sent, null when they
     * have none. The cart never makes the registration fail: an unknown,
     * completed or foreign cart is ignored.
     */
    public function register(RegisterRequest $request, RegisterCustomerAction $action): JsonResponse
    {
        $customer = $action->execute($request->validated());

        /** @var JsonResponse $response */
        $response = CustomerResource::make($customer)
            ->additional(['meta' => [
                'token' => $this->issueToken($customer),
                'cart_id' => $this->attachCart($request, $customer),
            ]])
            ->toResponse($request);

        return $response->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Failed logins are counted per email and origin, the key Laravel's own
     * login throttling uses: an attacker cannot lock a customer out from
     * another address. A successful login clears the count.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();
        $throttleKey = 'shopper:login:'.sha1(Str::transliterate(Str::lower($email)).'|'.$request->ip());

        if ($this->limiter->tooManyAttempts($throttleKey, $this->loginFailures())) {
            event(new Lockout($request));

            throw $this->throttled($throttleKey);
        }

        /** @var class-string<Model&Authenticatable> $model */
        $model = (string) config('auth.providers.users.model');

        /** @var (Model&Authenticatable)|null $customer */
        $customer = $model::query()->firstWhere('email', $email);

        if (
            $customer === null
            || ! Hash::check($request->string('password')->toString(), $customer->getAuthPassword())
            || DashboardAccess::granted($customer)
        ) {
            $this->limiter->hit($throttleKey);

            throw ApiValidationException::withCode(ErrorCode::CredentialsInvalid, ['email' => __('auth.failed')]);
        }

        $this->limiter->clear($throttleKey);

        /** @var JsonResponse $response */
        $response = CustomerResource::make($customer)
            ->additional(['meta' => [
                'token' => $this->issueToken($customer),
                'cart_id' => $this->attachCart($request, $customer),
            ]])
            ->toResponse($request);

        return $response;
    }

    public function logout(Request $request): Response
    {
        $bearer = $request->bearerToken();

        if ($bearer !== null) {
            PersonalAccessToken::findToken($bearer)?->delete();
        }

        return response()->noContent();
    }

    /**
     * The customer's cart once the requested guest cart, if any, has been
     * attached: the cart the transfer answered, otherwise the open cart the
     * customer already owns. A retried call finds the guest cart already
     * merged and still answers the surviving cart, so the client can always
     * reconcile. A guest cart the transfer could not take is answered as is.
     */
    private function attachCart(Request $request, Model&Authenticatable $customer): ?string
    {
        $publicId = $request->string('cart_id')->toString();
        $cart = $publicId === '' ? null : $this->requestedCart($publicId, $customer);

        if ($cart !== null) {
            try {
                return $this->transferCart->execute($cart, $customer->getAuthIdentifier())->public_id;
            } catch (Throwable $exception) {
                if (! $exception instanceof PaymentSessionCollectedException) {
                    report($exception);
                }

                $guest = $cart->fresh();

                if ($guest && ! $guest->isCompleted() && ($guest->customer_id === null || $guest->belongsToCustomer($customer->getAuthIdentifier()))) {
                    return $guest->public_id;
                }
            }
        }

        return resolve(CartContract::class)::query()
            ->where('customer_id', $customer->getAuthIdentifier())
            ->where('channel_id', $this->resolvedChannel()?->id)
            ->whereNull('completed_at')
            ->latest('id')
            ->value('public_id');
    }

    private function requestedCart(string $publicId, Model&Authenticatable $customer): ?Cart
    {
        /** @var Cart|null $cart */
        $cart = resolve(CartContract::class)::query()
            ->wherePublicId($publicId)
            ->whereNull('completed_at')
            ->where(fn (Builder $query) => $query
                ->whereNull('customer_id')
                ->orWhere('customer_id', $customer->getAuthIdentifier()))
            ->first();

        return $cart;
    }

    private function throttled(string $key): ThrottleRequestsException
    {
        $seconds = $this->limiter->availableIn($key);

        return new ThrottleRequestsException(
            __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
            null,
            ['Retry-After' => $seconds],
        );
    }

    private function loginFailures(): int
    {
        return (int) config('shopper.http.login_failures', 5);
    }

    private function issueToken(Model&Authenticatable $customer): string
    {
        if (! method_exists($customer, 'createToken')) {
            throw new RuntimeException(sprintf(
                'The [%s] model must use the [Laravel\Sanctum\HasApiTokens] trait to authenticate against the store API.',
                $customer::class,
            ));
        }

        $minutes = config('shopper.api.token_expiration');
        $minutes = is_numeric($minutes) ? (int) $minutes : null;

        /** @var NewAccessToken $token */
        $token = $customer->createToken('store', ['store'], $minutes !== null && $minutes > 0 ? now()->addMinutes($minutes) : null);

        return $token->plainTextToken;
    }
}
