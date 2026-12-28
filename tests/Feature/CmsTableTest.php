<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\WarungCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_paginated_table_search_and_order_cover_the_whole_filtered_scope(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, WarungCatalogSeeder::class]);
        $this->actingAs(User::where('email', 'owner@warbun.local')->firstOrFail());
        $template = Product::where('sku', 'IND-001')->firstOrFail();
        for ($index = 1; $index <= 21; $index++) {
            $template->replicate()->fill([
                'name' => sprintf('Table Test %02d', $index),
                'sku' => 'TABLE-'.$index,
                'barcode' => null,
                'selling_price' => $index * 100,
                'is_active' => $index !== 21,
            ])->save();
        }

        $this->get(route('products.index'))->assertOk()->assertSee('data-table-fallback', false);

        $url = route('products.index', [
            'status' => 'active',
            'table_search' => 'Table Test',
            'table_column' => 4,
            'table_order' => 'desc',
            'table_size' => 10,
            'page' => 2,
        ]);
        $this->get($url, ['X-Warbun-Table' => '1', 'Accept' => 'application/json'])
            ->assertOk()
            ->assertSee('data-table-total="20"', false)
            ->assertSee('data-table-page="2"', false)
            ->assertSeeInOrder(['Table Test 10', 'Table Test 02', 'Table Test 01'])
            ->assertDontSee('Table Test 20')
            ->assertDontSee('<!DOCTYPE html>', false);
    }

    public function test_table_fragments_preserve_permissions_and_validate_ordering_parameters(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, WarungCatalogSeeder::class]);
        $headers = ['X-Warbun-Table' => '1', 'Accept' => 'application/json'];
        $url = route('products.index', ['table_column' => 'name', 'table_size' => 999]);
        $this->get($url, $headers)->assertUnauthorized();

        $this->actingAs(User::factory()->create()->assignRole('customer'));
        $this->get($url, $headers)->assertForbidden();

        $this->actingAs(User::where('email', 'owner@warbun.local')->firstOrFail());
        $this->get($url, $headers)->assertUnprocessable()->assertJsonValidationErrors(['table_column', 'table_size']);
    }
}
