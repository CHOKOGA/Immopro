<?php

namespace App\Services\Payment;

use App\Models\PaymentTransaction;
use App\Models\Reservation;

/**
 * Interface abstraite pour tous les providers de paiement.
 * Chaque driver (MTN, Orange, Bank) implémente ce contrat.
 */
interface PaymentGatewayInterface
{
    /**
     * Initie un paiement et retourne la transaction créée.
     * Pour Mobile Money, envoie le push USSD au téléphone de l'utilisateur.
     */
    public function initiate(PaymentTransaction $transaction, array $options = []): PaymentGatewayResult;

    /**
     * Vérifie l'état d'une transaction auprès du provider.
     */
    public function checkStatus(PaymentTransaction $transaction): PaymentGatewayResult;

    /**
     * Lance un remboursement complet ou partiel.
     */
    public function refund(PaymentTransaction $transaction, float $amount): PaymentGatewayResult;

    /**
     * Vérifie la signature HMAC d'un webhook entrant.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool;
}


/**
 * Résultat standardisé retourné par tous les drivers.
 */
class PaymentGatewayResult
{
    public function __construct(
        public readonly bool    $success,
        public readonly string  $status,       // pending|processing|completed|failed
        public readonly ?string $providerRef,  // référence externe du provider
        public readonly array   $metadata = [],
        public readonly ?string $errorMessage = null,
        public readonly ?string $redirectUrl = null, // pour les paiements web
    ) {}

    public static function success(string $providerRef, array $metadata = []): self
    {
        return new self(true, 'completed', $providerRef, $metadata);
    }

    public static function pending(string $providerRef, array $metadata = []): self
    {
        return new self(true, 'processing', $providerRef, $metadata);
    }

    public static function failure(string $errorMessage, array $metadata = []): self
    {
        return new self(false, 'failed', null, $metadata, $errorMessage);
    }
}


/**
 * Driver MTN Mobile Money.
 * Intègre l'API MTN MoMo (Collections) pour les paiements push USSD.
 * Documentation : https://momodeveloper.mtn.com/
 */
class MtnMomoGateway implements PaymentGatewayInterface
{
    private string $baseUrl;
    private string $primaryKey;
    private string $apiUser;
    private string $apiKey;
    private string $targetEnv;

    public function __construct()
    {
        $this->baseUrl    = config('services.mtn_momo.base_url', 'https://sandbox.momodeveloper.mtn.com');
        $this->primaryKey = config('services.mtn_momo.primary_key');
        $this->apiUser    = config('services.mtn_momo.api_user');
        $this->apiKey     = config('services.mtn_momo.api_key');
        $this->targetEnv  = config('services.mtn_momo.environment', 'sandbox');
    }

    /**
     * Obtient le token d'accès OAuth2.
     */
    private function getAccessToken(): string
    {
        $response = \Illuminate\Support\Facades\Http::withBasicAuth($this->apiUser, $this->apiKey)
            ->withHeaders(['Ocp-Apim-Subscription-Key' => $this->primaryKey])
            ->post("{$this->baseUrl}/collection/token/");

        if (! $response->successful()) {
            throw new \RuntimeException('MTN MoMo : impossible d\'obtenir le token d\'accès.');
        }

        return $response->json('access_token');
    }

    public function initiate(PaymentTransaction $transaction, array $options = []): PaymentGatewayResult
    {
        try {
            $token       = $this->getAccessToken();
            $referenceId = (string) \Illuminate\Support\Str::uuid();

            $response = \Illuminate\Support\Facades\Http::withToken($token)
                ->withHeaders([
                    'X-Reference-Id'             => $referenceId,
                    'X-Target-Environment'        => $this->targetEnv,
                    'Ocp-Apim-Subscription-Key'  => $this->primaryKey,
                ])
                ->post("{$this->baseUrl}/collection/v1_0/requesttopay", [
                    'amount'       => (string) (int) $transaction->amount,
                    'currency'     => $transaction->currency,
                    'externalId'   => $transaction->reference,
                    'payer'        => [
                        'partyIdType' => 'MSISDN',
                        'partyId'     => ltrim($options['phone_number'] ?? $transaction->payer->phone_number, '+'),
                    ],
                    'payerMessage' => "Paiement immobilier — {$transaction->reference}",
                    'payeeNote'    => "Ref: {$transaction->reservation->reference}",
                ]);

            if ($response->status() === 202) {
                return PaymentGatewayResult::pending($referenceId, ['request_id' => $referenceId]);
            }

            return PaymentGatewayResult::failure(
                'MTN MoMo : requête rejetée (' . $response->status() . ')',
                $response->json()
            );
        } catch (\Throwable $e) {
            return PaymentGatewayResult::failure('MTN MoMo : ' . $e->getMessage());
        }
    }

    public function checkStatus(PaymentTransaction $transaction): PaymentGatewayResult
    {
        try {
            $token    = $this->getAccessToken();
            $response = \Illuminate\Support\Facades\Http::withToken($token)
                ->withHeaders([
                    'X-Target-Environment'       => $this->targetEnv,
                    'Ocp-Apim-Subscription-Key'  => $this->primaryKey,
                ])
                ->get("{$this->baseUrl}/collection/v1_0/requesttopay/{$transaction->provider_reference}");

            $data   = $response->json();
            $status = $data['status'] ?? 'FAILED';

            return match ($status) {
                'SUCCESSFUL' => PaymentGatewayResult::success($transaction->provider_reference, $data),
                'PENDING'    => PaymentGatewayResult::pending($transaction->provider_reference, $data),
                default      => PaymentGatewayResult::failure($data['reason'] ?? 'Paiement échoué', $data),
            };
        } catch (\Throwable $e) {
            return PaymentGatewayResult::failure($e->getMessage());
        }
    }

    public function refund(PaymentTransaction $transaction, float $amount): PaymentGatewayResult
    {
        // MTN MoMo : utiliser l'API Disbursements pour les remboursements
        try {
            $token       = $this->getAccessToken();
            $referenceId = (string) \Illuminate\Support\Str::uuid();

            $response = \Illuminate\Support\Facades\Http::withToken($token)
                ->withHeaders([
                    'X-Reference-Id'             => $referenceId,
                    'X-Target-Environment'        => $this->targetEnv,
                    'Ocp-Apim-Subscription-Key'  => $this->primaryKey,
                ])
                ->post("{$this->baseUrl}/disbursement/v1_0/transfer", [
                    'amount'     => (string) (int) $amount,
                    'currency'   => $transaction->currency,
                    'externalId' => 'REFUND-' . $transaction->reference,
                    'payee'      => [
                        'partyIdType' => 'MSISDN',
                        'partyId'     => ltrim($transaction->payer->phone_number, '+'),
                    ],
                    'payerMessage' => "Remboursement — {$transaction->reference}",
                ]);

            return $response->status() === 202
                ? PaymentGatewayResult::pending($referenceId)
                : PaymentGatewayResult::failure('Remboursement MTN MoMo échoué');
        } catch (\Throwable $e) {
            return PaymentGatewayResult::failure($e->getMessage());
        }
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret   = config('services.mtn_momo.webhook_secret');
        $expected = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expected, $signature);
    }
}


/**
 * Driver Orange Money.
 * Intègre l'API Orange Money pour les pays CEMAC/UEMOA.
 */
class OrangeMoneyGateway implements PaymentGatewayInterface
{
    private string $baseUrl;
    private string $merchantKey;
    private string $merchantId;

    public function __construct()
    {
        $this->baseUrl    = config('services.orange_money.base_url');
        $this->merchantKey= config('services.orange_money.merchant_key');
        $this->merchantId = config('services.orange_money.merchant_id');
    }

    public function initiate(PaymentTransaction $transaction, array $options = []): PaymentGatewayResult
    {
        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getToken(),
                'Content-Type'  => 'application/json',
            ])->post("{$this->baseUrl}/webpayment", [
                'merchant_key'  => $this->merchantKey,
                'currency'      => 'OUV',     // devise Orange Money
                'order_id'      => $transaction->reference,
                'amount'        => (int) $transaction->amount,
                'return_url'    => config('app.url') . '/payments/orange/callback',
                'cancel_url'    => config('app.url') . '/payments/orange/cancel',
                'notif_url'     => config('app.url') . '/webhooks/orange-money',
                'lang'          => 'fr',
                'reference'     => $transaction->idempotency_key,
            ]);

            $data = $response->json();

            if (isset($data['payment_url'])) {
                return new PaymentGatewayResult(
                    success:     true,
                    status:      'processing',
                    providerRef: $data['pay_token'] ?? null,
                    metadata:    $data,
                    redirectUrl: $data['payment_url'],
                );
            }

            return PaymentGatewayResult::failure('Orange Money : ' . ($data['message'] ?? 'Erreur inconnue'));
        } catch (\Throwable $e) {
            return PaymentGatewayResult::failure($e->getMessage());
        }
    }

    public function checkStatus(PaymentTransaction $transaction): PaymentGatewayResult
    {
        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getToken(),
            ])->get("{$this->baseUrl}/payment/{$transaction->provider_reference}/status");

            $data   = $response->json();
            $status = $data['status'] ?? 'FAILED';

            return match ($status) {
                'SUCCESS' => PaymentGatewayResult::success($transaction->provider_reference, $data),
                'PENDING' => PaymentGatewayResult::pending($transaction->provider_reference, $data),
                default   => PaymentGatewayResult::failure($data['message'] ?? 'Paiement échoué', $data),
            };
        } catch (\Throwable $e) {
            return PaymentGatewayResult::failure($e->getMessage());
        }
    }

    public function refund(PaymentTransaction $transaction, float $amount): PaymentGatewayResult
    {
        // Orange Money : contacter le support pour les remboursements manuels en production
        return PaymentGatewayResult::failure('Remboursement Orange Money : traitement manuel requis.');
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret   = config('services.orange_money.webhook_secret');
        $expected = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expected, $signature);
    }

    private function getToken(): string
    {
        $response = \Illuminate\Support\Facades\Http::withBasicAuth(
            config('services.orange_money.client_id'),
            config('services.orange_money.client_secret')
        )->post("{$this->baseUrl}/oauth/token", ['grant_type' => 'client_credentials']);

        return $response->json('access_token');
    }
}


/**
 * Driver virement bancaire (manuel).
 * Génère les instructions de virement et attend la confirmation admin.
 */
class BankTransferGateway implements PaymentGatewayInterface
{
    public function initiate(PaymentTransaction $transaction, array $options = []): PaymentGatewayResult
    {
        // Le virement est initialisé manuellement : retourner les coordonnées bancaires
        return new PaymentGatewayResult(
            success:     true,
            status:      'pending',
            providerRef: 'BANK-' . $transaction->reference,
            metadata:    [
                'bank_name'      => config('payment.bank_transfer.bank_name'),
                'account_name'   => config('payment.bank_transfer.account_name'),
                'account_number' => config('payment.bank_transfer.account_number'),
                'iban'           => config('payment.bank_transfer.iban'),
                'swift'          => config('payment.bank_transfer.swift'),
                'reference'      => $transaction->reference,
                'instructions'   => "Veuillez indiquer la référence {$transaction->reference} dans le libellé du virement.",
            ],
        );
    }

    public function checkStatus(PaymentTransaction $transaction): PaymentGatewayResult
    {
        // Vérification manuelle : retourner le statut actuel en base
        return $transaction->status === PaymentTransaction::STATUS_COMPLETED
            ? PaymentGatewayResult::success($transaction->provider_reference ?? '')
            : PaymentGatewayResult::pending($transaction->provider_reference ?? '');
    }

    public function refund(PaymentTransaction $transaction, float $amount): PaymentGatewayResult
    {
        // Remboursement par virement bancaire → déclenche un ordre de virement sortant
        return PaymentGatewayResult::pending('REFUND-BANK-' . $transaction->reference, [
            'instructions' => "Remboursement de {$amount} {$transaction->currency} par virement.",
        ]);
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return true; // Les virements bancaires sont confirmés manuellement par l'admin
    }
}
