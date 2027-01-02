<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\CollectionType;
use Shopper\Core\Enum\Operator;
use Shopper\Core\Enum\Rule;
use Shopper\Core\Models\Collection;
use Shopper\Livewire\SlideOvers\CollectionRules;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('collections.edit');
    $this->actingAs($this->user);
});

describe(CollectionRules::class, function (): void {
    it('can save rules on auto collection', function (): void {
        $collection = Collection::factory(['type' => CollectionType::Auto])->create();

        Livewire::test(CollectionRules::class, ['collection' => $collection])
            ->assertSuccessful()
            ->assertSchemaExists('form')
            ->fillForm()
            ->call('store')
            ->assertHasNoFormErrors();
    });

    it('stores a price rule in the smallest unit of the store currency', function (string $currency, string $typed, string $stored): void {
        setupCurrencies([$currency], $currency);
        $collection = Collection::factory(['type' => CollectionType::Auto])->create();

        Livewire::test(CollectionRules::class, ['collection' => $collection])
            ->fillForm(['match_conditions' => 'all', 'rules' => [
                ['rule' => Rule::ProductPrice->value, 'operator' => Operator::GreaterThan->value, 'value' => $typed],
            ]])
            ->call('store')
            ->assertHasNoFormErrors();

        expect($collection->rules()->sole()->value)->toBe($stored)
            ->and(collect(Livewire::test(CollectionRules::class, ['collection' => $collection->fresh()])->get('data.rules'))->sole()['value'])->toEqual($typed);
    })->with([
        'KWD' => ['KWD', '5.125', '5125'],
        'HTG' => ['HTG', '12.5', '1250'],
        'USD' => ['USD', '19.99', '1999'],
    ]);
})->group('livewire', 'slideovers', 'collections');
