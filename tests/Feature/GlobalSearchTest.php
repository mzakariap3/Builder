<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\IncomeSource;
use App\Models\TourismPlace;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_requires_authentication(): void
    {
        $this->get('/search?q=tiket')->assertRedirect('/login');
    }

    public function test_empty_query_returns_quick_navigation_shortcuts(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/search?q=');

        $response->assertOk()
            ->assertJsonPath('query', '')
            ->assertJsonPath('groups.0.key', 'pages');

        $this->assertNotEmpty($response->json('groups.0.items'));
    }

    public function test_global_search_finds_pages_transactions_and_master_data(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'name' => 'Tiket Masuk',
            'type' => 'income',
            'is_active' => true,
        ]);

        $place = TourismPlace::create([
            'name' => 'Vihara Odeon',
            'description' => 'Destinasi utama',
            'is_active' => true,
        ]);

        $source = IncomeSource::create([
            'name' => 'Loket Utama',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'type' => 'income',
            'transaction_date' => now()->toDateString(),
            'category_id' => $category->id,
            'tourism_place_id' => $place->id,
            'income_source_id' => $source->id,
            'package_name' => 'Paket Wisata Keluarga',
            'description' => 'Penjualan tiket rombongan',
            'quantity' => 5,
            'unit_price' => 50000,
            'amount' => 250000,
            'payment_method' => 'QRIS',
            'status' => 'completed',
        ]);

        // Search by place name -> finds both transaction (via relation) and master data place
        $placeRes = $this->actingAs($user)->getJson('/search?q=Vihara');
        $placeRes->assertOk();
        $groups = collect($placeRes->json('groups'))->keyBy('key');
        $this->assertTrue($groups->has('transactions'));
        $this->assertTrue($groups->has('masters'));
        $this->assertSame('Penjualan tiket rombongan', $groups['transactions']['items'][0]['title']);
        $this->assertSame(route('transactions.edit', $transaction), $groups['transactions']['items'][0]['url']);
        $this->assertSame('Vihara Odeon', $groups['masters']['items'][0]['title']);

        // Search by payment method -> finds transaction
        $qrisRes = $this->actingAs($user)->getJson('/search?q=QRIS');
        $qrisRes->assertOk();
        $qrisGroups = collect($qrisRes->json('groups'))->keyBy('key');
        $this->assertSame('Penjualan tiket rombongan', $qrisGroups['transactions']['items'][0]['title']);

        // Search by formatted amount -> finds transaction
        $amountRes = $this->actingAs($user)->getJson('/search?q=250.000');
        $amountRes->assertOk();
        $amountGroups = collect($amountRes->json('groups'))->keyBy('key');
        $this->assertSame('Penjualan tiket rombongan', $amountGroups['transactions']['items'][0]['title']);

        // Search by page keyword -> finds financial reports page
        $pageRes = $this->actingAs($user)->getJson('/search?q=laporan');
        $pageRes->assertOk();
        $pageGroups = collect($pageRes->json('groups'))->keyBy('key');
        $this->assertTrue($pageGroups->has('pages'));
        $this->assertStringContainsString('/reports', $pageGroups['pages']['items'][0]['url']);
    }

    public function test_transaction_index_search_matches_relations_and_payment_method(): void
    {
        $user = User::factory()->create();

        $category = Category::create(['name' => 'Operasional', 'type' => 'expense', 'is_active' => true]);
        $place = TourismPlace::create(['name' => 'Kampung Naga', 'is_active' => true]);
        $source = IncomeSource::create(['name' => 'Transfer Bank', 'is_active' => true]);

        Transaction::create([
            'type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'category_id' => $category->id,
            'tourism_place_id' => $place->id,
            'income_source_id' => null,
            'description' => 'Pembelian perlengkapan',
            'quantity' => 1,
            'unit_price' => 120000,
            'amount' => 120000,
            'payment_method' => 'Transfer BCA',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get('/transactions?search=Kampung+Naga')
            ->assertOk()
            ->assertSee('Pembelian perlengkapan');

        $this->actingAs($user)
            ->get('/transactions?search=Transfer+BCA')
            ->assertOk()
            ->assertSee('Pembelian perlengkapan');
    }
}
