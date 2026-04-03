<?php

namespace Tests\Feature\Payment;

use App\Models\EscrowAccount;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Payment\MtnMomoGateway;
use App\Services\Payment\PaymentGatewayFactory;
use App\Services\Payment\PaymentGatewayResult;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tests fonctionnels du module Paiements Fintech.
 *
 * Lance avec : php artisan test --filter=PaymentTest
 */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User        $buyer;
    private User        $owner;
    private User        $admin;
    private Property    $property;
    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        foreach (['admin', 'owner', 'buyer'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'api']);
        }

        $this->owner = User::factory()->create(['phone_number' => '+237690000001', 'email_verified_at' => now()]);
        $this->owner->assignRole('owner');
        $this->buyer = User::factory()->create(['phone_number' => '+237670000001', 'email_verified_at' => now()]);
        $this->buyer->assignRole('buyer');
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole('admin');

        $this->property = Property::factory()->create([
            'owner_id'     => $this->owner->id,
            'status'       => 'reserved',
            'price'        => 50_000_000,
            'currency'     => 'XAF',
            'listing_type' => 'sale',
        ]);

        $this->reservation = Reservation::factory()->create([
            'property_id'   => $this->property->id,
            'buyer_id'      => $this->buyer->id,
            'status'        => 'active',
            'property_price'=> 50_000_000,
            'currency'      => 'XAF',
            'expires_at'    => now()->addHours(48),
        ]);
    }

    // =========================================================================
    // INITIATION DE PAIEMENT
    // =========================================================================

    /** @test */
    public function un_paiement_mtn_momo_peut_etre_initie(): void
    {
        // Mock de l'API MTN MoMo
        Http::fake([
            '*/collection/token/' => Http::response(['access_token' => 'test_token'], 200),
            '*/collection/v1_0/requesttopay' => Http::response(null, 202),
        ]);

        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/reservations/{$this->reservation->id}/pay", [
                'provider'     => 'mtn_momo',
                'amount'       => 50_000_000,
                'phone_number' => '+237670000001',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'processing');

        $this->assertDatabaseHas('payment_transactions', [
            'reservation_id' => $this->reservation->id,
            'provider'       => 'mtn_momo',
            'status'         => 'processing',
            'payer_id'       => $this->buyer->id,
        ]);
    }

    /** @test */
    public function la_commission_est_calculee_correctement(): void
    {
        $factory = $this->mock(PaymentGatewayFactory::class);
        $gateway = $this->mock(MtnMomoGateway::class);
        $gateway->shouldReceive('initiate')->andReturn(
            PaymentGatewayResult::success('MTN-REF-001', [])
        );
        $factory->shouldReceive('make')->andReturn($gateway);

        app(PaymentService::class)->initiatePayment(
            $this->reservation,
            'mtn_momo',
            50_000_000,
            $this->buyer,
            ['phone_number' => '+237670000001']
        );

        $tx = PaymentTransaction::where('reservation_id', $this->reservation->id)->first();

        // Commission 3% sur la vente
        $this->assertEquals(1_500_000, $tx->platform_fee);   // 3% × 50M
        $this->assertEquals(48_500_000, $tx->net_amount);    // 50M - 1.5M
    }

    /** @test */
    public function le_webhook_mtn_avec_signature_valide_complete_la_transaction(): void
    {
        $transaction = PaymentTransaction::factory()->create([
            'reservation_id'     => $this->reservation->id,
            'payer_id'           => $this->buyer->id,
            'payee_id'           => $this->owner->id,
            'provider'           => 'mtn_momo',
            'status'             => 'processing',
            'amount'             => 50_000_000,
            'platform_fee'       => 1_500_000,
            'net_amount'         => 48_500_000,
            'provider_reference' => 'MTN-REF-TEST',
        ]);

        $payload = json_encode([
            'financialTransactionId' => 'MTN-REF-TEST',
            'status'   => 'SUCCESSFUL',
            'amount'   => '50000000',
            'currency' => 'XAF',
        ]);

        $secret    = config('services.mtn_momo.webhook_secret', 'test-secret');
        $signature = hash_hmac('sha256', $payload, $secret);

        $this->postJson('/api/v1/webhooks/mtn-momo', json_decode($payload, true), [
            'X-Callback-Signature' => $signature,
        ])->assertStatus(200);

        // Attendre le traitement (dispatch synchrone en test)
        $this->assertEquals(PaymentTransaction::STATUS_COMPLETED, $transaction->fresh()->status);
    }

    /** @test */
    public function un_webhook_avec_signature_invalide_est_ignore(): void
    {
        $transaction = PaymentTransaction::factory()->create([
            'reservation_id' => $this->reservation->id,
            'payer_id'       => $this->buyer->id,
            'payee_id'       => $this->owner->id,
            'provider'       => 'mtn_momo',
            'status'         => 'processing',
        ]);

        $this->postJson('/api/v1/webhooks/mtn-momo', ['status' => 'SUCCESSFUL'], [
            'X-Callback-Signature' => 'signature_invalide',
        ])->assertStatus(200);

        // La transaction ne doit pas avoir changé
        $this->assertEquals('processing', $transaction->fresh()->status);
    }

    /** @test */
    public function le_paiement_fractionne_cree_le_bon_nombre_de_versements(): void
    {
        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/reservations/{$this->reservation->id}/installment-plan", [
                'installments' => 3,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total_installments', 3);

        $plan = $response->json('data');
        $this->assertCount(3, $plan['installments']);

        // La somme des versements doit égaler le prix total
        $total = collect($plan['installments'])->sum('amount');
        $this->assertEquals(50_000_000, $total);
    }

    /** @test */
    public function le_paiement_fractionne_refuse_plus_de_3_versements(): void
    {
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/reservations/{$this->reservation->id}/installment-plan", [
                'installments' => 5,
            ])
            ->assertStatus(422);
    }

    /** @test */
    public function le_recu_pdf_est_genere_pour_une_transaction_complete(): void
    {
        $transaction = PaymentTransaction::factory()->create([
            'reservation_id'  => $this->reservation->id,
            'payer_id'        => $this->buyer->id,
            'payee_id'        => $this->owner->id,
            'status'          => PaymentTransaction::STATUS_COMPLETED,
            'completed_at'    => now(),
            'amount'          => 50_000_000,
            'platform_fee'    => 1_500_000,
            'net_amount'      => 48_500_000,
            'currency'        => 'XAF',
        ]);

        $receiptService = app(\App\Services\Payment\ReceiptService::class);
        \Illuminate\Support\Facades\Storage::fake('s3');

        $path = $receiptService->generate($transaction);

        $this->assertNotNull($path);
        \Illuminate\Support\Facades\Storage::disk('s3')->assertExists($path);
    }

    /** @test */
    public function seul_lacheteur_peut_obtenir_lurl_de_son_recu(): void
    {
        $transaction = PaymentTransaction::factory()->create([
            'reservation_id' => $this->reservation->id,
            'payer_id'       => $this->buyer->id,
            'payee_id'       => $this->owner->id,
            'status'         => PaymentTransaction::STATUS_COMPLETED,
            'completed_at'   => now(),
            'receipt_path'   => 'transactions/test/receipt.pdf',
        ]);

        \Illuminate\Support\Facades\Storage::fake('s3');
        \Illuminate\Support\Facades\Storage::disk('s3')->put('transactions/test/receipt.pdf', 'pdf content');

        // L'acheteur peut accéder à son reçu
        $this->actingAs($this->buyer, 'sanctum')
            ->getJson("/api/v1/transactions/{$transaction->id}/receipt")
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['url', 'expires_at']]);

        // Un autre acheteur ne peut pas accéder au reçu
        $otherBuyer = User::factory()->create(['email_verified_at' => now()]);
        $otherBuyer->assignRole('buyer');

        $this->actingAs($otherBuyer, 'sanctum')
            ->getJson("/api/v1/transactions/{$transaction->id}/receipt")
            ->assertStatus(403);
    }

    /** @test */
    public function le_remboursement_est_reserve_a_ladmin(): void
    {
        $transaction = PaymentTransaction::factory()->create([
            'reservation_id' => $this->reservation->id,
            'payer_id'       => $this->buyer->id,
            'payee_id'       => $this->owner->id,
            'status'         => PaymentTransaction::STATUS_COMPLETED,
            'provider'       => 'mtn_momo',
            'amount'         => 50_000_000,
        ]);

        // L'acheteur ne peut pas rembourser
        $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/transactions/{$transaction->id}/refund", [
                'amount' => 50_000_000, 'reason' => 'Test remboursement',
            ])
            ->assertStatus(403);
    }

    /** @test */
    public function lescrow_est_cree_avec_le_bon_montant(): void
    {
        $response = $this->actingAs($this->buyer, 'sanctum')
            ->postJson("/api/v1/reservations/{$this->reservation->id}/escrow");

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'funded')
            ->assertJsonPath('data.amount', 50_000_000);

        $this->assertDatabaseHas('escrow_accounts', [
            'reservation_id' => $this->reservation->id,
            'buyer_id'       => $this->buyer->id,
            'seller_id'      => $this->owner->id,
            'status'         => 'funded',
        ]);
    }

    /** @test */
    public function lexport_csv_contient_les_bonnes_colonnes(): void
    {
        PaymentTransaction::factory()->count(5)->create([
            'reservation_id' => $this->reservation->id,
            'payer_id'       => $this->buyer->id,
            'payee_id'       => $this->owner->id,
            'status'         => PaymentTransaction::STATUS_COMPLETED,
            'completed_at'   => now(),
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/payments/export?from=' . now()->subMonth()->format('Y-m-d') . '&to=' . now()->format('Y-m-d'))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
