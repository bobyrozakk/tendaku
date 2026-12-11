<?php

namespace Tests\Feature\Customer;

use App\Models\ItemCategory;
use App\Models\MasterItem;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_cards_use_public_catalog_data(): void
    {
        $vendor = $this->createVendor();

        $category = ItemCategory::create([
            'vendor_id' => $vendor->id,
            'name' => 'Tenda & Flysheet',
            'slug' => 'tenda-flysheet',
            'icon' => 'tent',
            'description' => 'Tenda dome dan flysheet premium.',
        ]);

        MasterItem::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Tenda Dome Test',
            'slug' => 'tenda-dome-test',
            'daily_rate' => 45000,
            'image_url' => 'https://example.com/tenda-dome.jpg',
            'is_active' => true,
        ]);

        ItemCategory::create([
            'vendor_id' => $vendor->id,
            'name' => 'Kategori Tanpa Produk',
            'slug' => 'kategori-tanpa-produk',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSeeText('Tenda & Flysheet')
            ->assertSeeText('Tenda dome dan flysheet premium.')
            ->assertSee('https://example.com/tenda-dome.jpg')
            ->assertSee(route('customer.catalog.index', ['category_id' => $category->id]), false)
            ->assertDontSeeText('Kategori Tanpa Produk');
    }

    public function test_category_with_only_inactive_products_is_not_shown(): void
    {
        $vendor = $this->createVendor();

        $category = ItemCategory::create([
            'vendor_id' => $vendor->id,
            'name' => 'Kategori Nonaktif',
            'slug' => 'kategori-nonaktif',
        ]);

        MasterItem::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Produk Nonaktif',
            'slug' => 'produk-nonaktif',
            'daily_rate' => 25000,
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Kategori Nonaktif')
            ->assertDontSeeText('Temukan Peralatan');
    }

    public function test_category_section_is_hidden_when_no_categories_exist(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Temukan Peralatan');
    }

    private function createVendor(): Vendor
    {
        return Vendor::create([
            'name' => 'Tendaku Test Vendor',
            'slug' => 'tendaku-test-vendor',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'status' => 'active',
        ]);
    }
}
