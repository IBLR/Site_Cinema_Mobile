<?php

declare(strict_types=1);

namespace App\Service;

use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\StripeClient;
use Stripe\Webhook;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class StripeService
{
    private StripeClient $client;

    public function __construct(
        #[Autowire('%stripe_secret_key%')]
        private readonly string $secretKey,
        #[Autowire('%stripe_webhook_secret%')]
        private readonly string $webhookSecret,
    ) {
        if ($this->secretKey === '') {
            throw new \RuntimeException('STRIPE_SECRET_KEY is not configured.');
        }
        $this->client = new StripeClient($this->secretKey);
    }

    public function createCheckoutSession(
        string $label,
        int $amountCents,
        string $successUrl,
        string $cancelUrl,
        array $metadata = []
    ): Session {
        return $this->client->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [[
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => ['name' => $label],
                    'unit_amount' => max(50, $amountCents),
                ],
                'quantity' => 1,
            ]],
            'metadata' => $metadata,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);
    }

    public function retrieveSession(string $sessionId): Session
    {
        return $this->client->checkout->sessions->retrieve($sessionId);
    }

    public function constructWebhookEvent(string $payload, string $sigHeader): Event
    {
        if ($this->webhookSecret === '') {
            throw new \RuntimeException('STRIPE_WEBHOOK_SECRET is not configured.');
        }

        return Webhook::constructEvent($payload, $sigHeader, $this->webhookSecret);
    }
}
