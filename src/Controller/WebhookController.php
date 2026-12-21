<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\StripeService;
use Psr\Log\LoggerInterface;
use Stripe\Checkout\Session;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class WebhookController extends AbstractController
{
    #[Route('/webhook/stripe', name: 'app_stripe_webhook', methods: ['POST'])]
    public function stripeWebhook(
        Request $request,
        StripeService $stripeService,
        LoggerInterface $logger
    ): Response {
        $payload = $request->getContent();
        $sigHeader = (string) $request->headers->get('stripe-signature', '');

        try {
            $event = $stripeService->constructWebhookEvent($payload, $sigHeader);
        } catch (\Throwable $e) {
            return new Response('Webhook Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        if ($event->type === 'checkout.session.completed') {
            /** @var Session $session */
            $session = $event->data->object;

            /*
             * TODO (Ticketing Step): Once the Booking, Screening, and Snack entities are created:
             * 1. Find the pending booking by $session->id (stripe_session_id)
             * 2. Update status to "paid" and set paid_at timestamp (seats & snack stocks were already reserved at checkout)
             * 3. Send the e-ticket (with QR code/reference) via MailerInterface (Brevo) and set ticket_sent_at
             */
            $logger->info('Stripe payment confirmed via webhook', ['session_id' => $session->id]);
        }

        if ($event->type === 'checkout.session.expired') {
            /** @var Session $session */
            $session = $event->data->object;

            /*
             * TODO (Ticketing Step): Handle expired/abandoned checkout sessions:
             * 1. Find the pending booking by $session->id (stripe_session_id)
             * 2. Update status to "cancelled" (which automatically frees up screening capacity)
             * 3. Restore the reserved quantities back to snack.stock for each item in booking_snack
             */
            $logger->info('Stripe checkout session expired', ['session_id' => $session->id]);
        }

        return new Response('Webhook handled', Response::HTTP_OK);
    }
}
