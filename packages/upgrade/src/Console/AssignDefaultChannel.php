<?php

declare(strict_types=1);

namespace Shopper\Upgrade\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Shopper\Core\Models\Contracts\Channel;
use Shopper\Core\Models\Contracts\Product;
use Symfony\Component\Console\Attribute\AsCommand;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\warning;

#[AsCommand('shopper:upgrade:assign-default-channel')]
final class AssignDefaultChannel extends Command
{
    protected $signature = 'shopper:upgrade:assign-default-channel
        {--force : Skip confirmation prompt}';

    protected $description = 'Attach the products that belong to no channel to the default channel, so the Store API keeps listing them';

    /**
     * @return (Model&Channel)|null
     */
    public static function defaultChannel(): ?Model
    {
        $slug = config('shopper.http.channel.default_slug');

        return resolve(Channel::class)::query()
            ->where('is_enabled', true)
            ->when(
                filled($slug),
                fn (Builder $query): Builder => $query->where('slug', $slug),
                fn (Builder $query): Builder => $query->where('is_default', true),
            )
            ->first();
    }

    public function handle(): int
    {
        $channel = self::defaultChannel();

        if ($channel === null) {
            $slug = config('shopper.http.channel.default_slug');

            warning(filled($slug)
                ? sprintf('The [%s] channel set in shopper.http.channel.default_slug does not exist or is disabled. Fix it, then run this command again.', $slug)
                : 'No enabled channel is flagged as default. Enable or flag one as default, then run this command again.');

            return self::FAILURE;
        }

        $count = $this->productsWithoutChannel()->count();

        if ($count === 0) {
            info('Every product belongs to a channel. Nothing to attach.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! confirm("Attach {$count} products of no channel, deleted ones included, to the [{$channel->getAttribute('name')}] channel?")) {
            warning('Nothing was attached.');

            return self::SUCCESS;
        }

        $this->productsWithoutChannel()->chunkById(500, function (Collection $products) use ($channel): void {
            $channel->products()->syncWithoutDetaching($products->modelKeys());
        });

        info("{$count} products attached to the [{$channel->getAttribute('name')}] channel.");

        return self::SUCCESS;
    }

    /**
     * @return Builder<covariant Model&Product>
     */
    private function productsWithoutChannel(): Builder
    {
        return resolve(Product::class)::query()
            ->withTrashed()
            ->whereDoesntHave('channels');
    }
}
