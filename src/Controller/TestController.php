<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\StripeService;
use Cloudinary\Cloudinary;
use Doctrine\DBAL\Connection;
use Stripe\Checkout\Session;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class TestController extends AbstractController
{
    #[Route('/test-stack', name: 'app_test_stack')]
    public function index(
        Request $request,
        Connection $connection,
        MailerInterface $mailer,
        Cloudinary $cloudinary,
        StripeService $stripeService
    ): Response {
        $results = [];

        // 1. Automated database testing (local MySQL or production TiDB)
        try {
            $version = $connection->fetchOne('SELECT VERSION()');
            $results['db'] = "✅ Connecté avec succès (Version : $version)";
        } catch (\Throwable $e) {
            $results['db'] = "❌ Erreur BDD : " . $e->getMessage();
        }

        // 2. Email sending test (local Mailpit or production Brevo)
        if ($request->isMethod('POST') && $request->request->get('action') === 'test_mail') {
            try {
                $recipient = (string) $request->request->get('email');
                $sender = (string) $request->request->get('sender');

                $email = (new Email())
                    ->from($sender)
                    ->to($recipient)
                    ->subject('Test Cinéma Mobile - Symfony & Brevo')
                    ->text('Si vous lisez ceci, votre configuration Mailer fonctionne parfaitement !');

                $mailer->send($email);
                $results['mail'] = "✅ E-mail envoyé vers $recipient !";
            } catch (\Throwable $e) {
                $results['mail'] = "❌ Erreur Mail : " . $e->getMessage();
            }
        }

        // 3. Image upload test to Cloudinary
        if ($request->isMethod('POST') && $request->request->get('action') === 'test_cloudinary') {
            try {
                $file = $request->files->get('image');
                if (!$file) {
                    throw new \RuntimeException('Veuillez sélectionner une image.');
                }

                $uploadResult = $cloudinary->uploadApi()->upload($file->getPathname(), [
                    'folder' => 'cinema-mobile/tests',
                ]);
                $results['cloudinary'] = "✅ Image envoyée ! URL : " . $uploadResult['secure_url'];
            } catch (\Throwable $e) {
                $results['cloudinary'] = "❌ Erreur Cloudinary : " . $e->getMessage();
            }
        }

        // 4. Stripe Checkout test via StripeService
        if ($request->isMethod('POST') && $request->request->get('action') === 'test_stripe_checkout') {
            try {
                $amountCents = max(50, (int) $request->request->get('amount_cents', 1150));
                $label = trim((string) $request->request->get('label', 'Place Cinéma Mobile (Test)'));
                if ($label === '') {
                    $label = 'Place Cinéma Mobile (Test)';
                }

                $successUrl = $this->generateUrl(
                    'app_test_stripe_success',
                    [],
                    UrlGeneratorInterface::ABSOLUTE_URL
                ) . '?session_id={CHECKOUT_SESSION_ID}';

                $cancelUrl = $this->generateUrl(
                    'app_test_stripe_cancel',
                    [],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );

                $session = $stripeService->createCheckoutSession(
                    label: $label,
                    amountCents: $amountCents,
                    successUrl: $successUrl,
                    cancelUrl: $cancelUrl,
                    metadata: ['source' => 'test_stack']
                );

                if (empty($session->url)) {
                    throw new \RuntimeException('Stripe did not return a Checkout URL.');
                }

                return new RedirectResponse($session->url, Response::HTTP_SEE_OTHER);
            } catch (\Throwable $e) {
                $results['stripe'] = "❌ Erreur Stripe Checkout : " . $e->getMessage();
            }
        }

        $stripeStatus = $request->query->get('stripe_status');
        if (is_string($stripeStatus) && $stripeStatus !== '') {
            $results['stripe'] = $stripeStatus;
        }

        // Direct HTML rendering (no Twig file required)
        $html = '<h1>Diagnostic Stack - Cinéma Mobile</h1>';
        $html .= '<p><strong>Environnement actif :</strong> ' . htmlspecialchars((string) $this->getParameter('kernel.environment')) . '</p><hr>';

        $html .= '<h2>1. Base de données</h2><p>' . $results['db'] . '</p><hr>';

        $html .= '<h2>2. Test E-mail (Brevo / Mailpit)</h2>';
        if (isset($results['mail'])) {
            $html .= '<p><strong>' . htmlspecialchars($results['mail']) . '</strong></p>';
        }
        $html .= '<form method="post">
            <input type="hidden" name="action" value="test_mail">
            <input type="email" name="sender" placeholder="Expéditeur validé dans Brevo" required style="width:250px">
            <input type="email" name="email" placeholder="Votre e-mail de réception" required style="width:250px">
            <button type="submit">Envoyer un e-mail test</button>
        </form><hr>';

        $html .= '<h2>3. Test Image (Cloudinary)</h2>';
        if (isset($results['cloudinary'])) {
            $html .= '<p><strong>' . htmlspecialchars($results['cloudinary']) . '</strong></p>';
        }
        $html .= '<form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="test_cloudinary">
            <input type="file" name="image" accept="image/*" required>
            <button type="submit">Uploader sur Cloudinary</button>
        </form><hr>';

        $html .= '<h2>4. Test Paiement (Stripe Checkout + Webhook)</h2>';
        if (isset($results['stripe'])) {
            $html .= '<p><strong>' . htmlspecialchars($results['stripe']) . '</strong></p>';
        }
        $html .= '<form method="post">
            <input type="hidden" name="action" value="test_stripe_checkout">
            <input type="text" name="label" value="Place Cinéma Mobile (Test)" required style="width:250px">
            <input type="number" name="amount_cents" value="1150" min="50" step="1" required style="width:140px" title="Montant en centimes">
            <span>centimes (ex. 1150 = 11,50 €)</span>
            <button type="submit">Simuler un paiement Stripe</button>
        </form>';

        return new Response($html);
    }

    #[Route('/test-stack/stripe/success', name: 'app_test_stripe_success', methods: ['GET'])]
    public function stripeSuccess(Request $request, StripeService $stripeService): RedirectResponse
    {
        $sessionId = (string) $request->query->get('session_id', '');

        if ($sessionId === '') {
            return $this->redirectToRoute('app_test_stack', [
                'stripe_status' => '⚠️ Retour Stripe : session_id manquant.',
            ]);
        }

        try {
            $session = $stripeService->retrieveSession($sessionId);

            $amountEur = number_format(((int) ($session->amount_total ?? 0)) / 100, 2, ',', ' ');
            $status = (string) ($session->payment_status ?? 'unknown');
            $customerEmail = (string) ($session->customer_details?->email ?? 'non renseigné');

            $message = sprintf(
                '✅ Paiement Stripe vérifié | Session : %s | Statut : %s | Montant : %s € | Email : %s (Vérifie Mailpit sur :8025 pour le ticket !)',
                $session->id,
                $status,
                $amountEur,
                $customerEmail
            );
        } catch (\Throwable $e) {
            $message = '❌ Erreur vérification session Stripe : ' . $e->getMessage();
        }

        return $this->redirectToRoute('app_test_stack', [
            'stripe_status' => $message,
        ]);
    }

    #[Route('/test-stack/stripe/cancel', name: 'app_test_stripe_cancel', methods: ['GET'])]
    public function stripeCancel(): RedirectResponse
    {
        return $this->redirectToRoute('app_test_stack', [
            'stripe_status' => '⚠️ Paiement Stripe annulé par l’utilisateur.',
        ]);
    }

    #[Route('/webhook/stripe', name: 'app_stripe_webhook', methods: ['POST'])]
    public function stripeWebhook(
        Request $request,
        StripeService $stripeService,
        MailerInterface $mailer,
        #[Autowire('%mailer_from%')] string $mailerFrom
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
            $customerEmail = $session->customer_details?->email;

            if ($customerEmail) {
                $amountEur = number_format(((int) ($session->amount_total ?? 0)) / 100, 2, ',', ' ');

                $email = (new Email())
                    ->from($mailerFrom)
                    ->to($customerEmail)
                    ->subject('🎟️ Votre ticket de cinéma est prêt !')
                    ->text(sprintf(
                        "Bonjour,\n\nVotre paiement de %s € a bien été confirmé par Stripe.\nVoici votre ticket de cinéma (Référence : %s).\n\nBonne séance !",
                        $amountEur,
                        $session->id
                    ));

                $mailer->send($email);
            }
        }

        return new Response('Webhook handled', Response::HTTP_OK);
    }
}
