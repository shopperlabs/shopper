<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Contracts\Brand as BrandContract;
use Shopper\Livewire\SlideOvers\BrandForm;
use Tests\Core\Stubs\Brand;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('brands.create', 'brands.edit');
    $this->actingAs($this->user);
});

describe(BrandForm::class, function (): void {
    it('requires brands.edit to open an existing brand', function (): void {
        $this->user->revokePermissionTo('brands.edit');

        Livewire::test(BrandForm::class, ['brand' => Brand::factory()->create()])
            ->assertForbidden();
    });

    it('can validate required fields on brand form', function (): void {
        Livewire::test(BrandForm::class)
            ->assertSchemaExists('form')
            ->fillForm()
            ->call('save')
            ->assertHasFormErrors(['name' => 'required']);
    });

    it('can create brand', function (): void {
        Livewire::test(BrandForm::class)
            ->assertSchemaExists('form')
            ->fillForm([
                'name' => 'Nike',
            ])
            ->call('save')
            ->assertRedirectToRoute('shopper.brands.index');
    });

    it('will generate a slug when brand slug already exists', function (): void {
        Brand::factory()->create(['name' => 'Nike Old', 'slug' => 'nike']);

        Livewire::test(BrandForm::class)
            ->assertSchemaExists('form')
            ->fillForm([
                'name' => 'Nike',
            ])
            ->call('save')
            ->assertSuccessful();

        /** @var Illuminate\Database\Eloquent\Builder<BrandContract> $query */
        $query = resolve(BrandContract::class)::query();

        expect($query->count())
            ->toBe(2)
            ->and($query->latest()->first()?->slug)
            ->toBe('nike-1');
    });

    it('blocks opening the create form for users without `brands.create`', function (): void {
        $this->actingAs(User::factory()->create());

        Livewire::test(BrandForm::class)
            ->assertForbidden();
    });

    it('blocks opening the edit form for users without `brands.edit`', function (): void {
        $brand = Brand::factory()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(BrandForm::class, ['brand' => $brand])
            ->assertForbidden();
    });
})->group('livewire', 'slideovers', 'brands');
