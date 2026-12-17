<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionProofValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_transaction_requires_payment_proof_when_enabled(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Tiket',
            'type' => 'income',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('transactions.store'), [
            'type' => 'income',
            'category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 1,
            'unit_price' => 50000,
            'payment_method' => 'Cash',
            'description' => 'Tiket harian',
        ]);

        $response->assertSessionHasErrors('proof');
    }

    public function test_creating_transaction_succeeds_with_valid_payment_proof(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Tiket',
            'type' => 'income',
            'is_active' => true,
        ]);

        $file = UploadedFile::fake()->image('bukti.jpg');

        $response = $this->actingAs($user)->post(route('transactions.store'), [
            'type' => 'income',
            'category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 2,
            'unit_price' => 50000,
            'payment_method' => 'QRIS',
            'description' => 'Tiket harian',
            'proof' => $file,
        ]);

        $response->assertRedirect(route('transactions.index'));

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $this->assertNotNull($transaction->proof_path);
        Storage::disk('public')->assertExists($transaction->proof_path);
    }

    public function test_updating_transaction_with_existing_proof_does_not_require_reupload(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Tiket',
            'type' => 'income',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'type' => 'income',
            'category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 1,
            'unit_price' => 50000,
            'amount' => 50000,
            'payment_method' => 'Cash',
            'description' => 'Awal',
            'proof_path' => 'payment_proofs/existing.jpg',
        ]);

        $response = $this->actingAs($user)->put(route('transactions.update', $transaction), [
            'type' => 'income',
            'category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 1,
            'unit_price' => 75000,
            'payment_method' => 'Cash',
            'description' => 'Diubah',
        ]);

        $response->assertRedirect(route('transactions.index'));
        $this->assertSame('Diubah', $transaction->fresh()->description);
    }
}
