<?php

namespace App\Controller;

use Cloudinary\Cloudinary;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

class TestController extends AbstractController
{
    #[Route('/test-stack', name: 'app_test_stack')]
    public function index(
        Request $request,
        Connection $connection,
        MailerInterface $mailer,
        Cloudinary $cloudinary
    ): Response {
        $resultats = [];

        // 1. Test automatique de la Base de Données (MySQL local ou TiDB prod)
        try {
            $version = $connection->fetchOne('SELECT VERSION()');
            $resultats['db'] = "✅ Connecté avec succès (Version : $version)";
        } catch (\Throwable $e) {
            $resultats['db'] = "❌ Erreur BDD : " . $e->getMessage();
        }

        // 2. Test d'envoi d'e-mail (Mailpit local ou Brevo prod)
        if ($request->isMethod('POST') && $request->request->get('action') === 'test_mail') {
            try {
                $destinataire = $request->request->get('email');
                $expediteur = $request->request->get('sender');

                $email = (new Email())
                    ->from($expediteur)
                    ->to($destinataire)
                    ->subject('Test Cinéma Mobile - Symfony & Brevo')
                    ->text('Si vous lisez ceci, votre configuration Mailer fonctionne parfaitement !');

                $mailer->send($email);
                $resultats['mail'] = "✅ E-mail envoyé vers $destinataire !";
            } catch (\Throwable $e) {
                $resultats['mail'] = "❌ Erreur Mail : " . $e->getMessage();
            }
        }

        // 3. Test d'upload d'image vers Cloudinary
        if ($request->isMethod('POST') && $request->request->get('action') === 'test_cloudinary') {
            try {
                $fichier = $request->files->get('image');
                if (!$fichier) {
                    throw new \RuntimeException('Veuillez sélectionner une image.');
                }

                $upload = $cloudinary->uploadApi()->upload($fichier->getPathname(), [
                    'folder' => 'cinema-mobile/tests',
                ]);
                $resultats['cloudinary'] = "✅ Image envoyée ! URL : " . $upload['secure_url'];
            } catch (\Throwable $e) {
                $resultats['cloudinary'] = "❌ Erreur Cloudinary : " . $e->getMessage();
            }
        }

        // Affichage HTML direct (sans besoin de fichier Twig)
        $html = '<h1>Diagnostic Stack - Cinéma Mobile</h1>';
        $html .= '<p><strong>Environnement actif :</strong> ' . $this->getParameter('kernel.environment') . '</p><hr>';

        $html .= '<h2>1. Base de données</h2><p>' . $resultats['db'] . '</p><hr>';

        $html .= '<h2>2. Test E-mail (Brevo / Mailpit)</h2>';
        if (isset($resultats['mail'])) {
            $html .= '<p><strong>' . $resultats['mail'] . '</strong></p>';
        }
        $html .= '<form method="post">
            <input type="hidden" name="action" value="test_mail">
            <input type="email" name="sender" placeholder="Expéditeur validé dans Brevo" required style="width:250px">
            <input type="email" name="email" placeholder="Votre e-mail de réception" required style="width:250px">
            <button type="submit">Envoyer un e-mail test</button>
        </form><hr>';

        $html .= '<h2>3. Test Image (Cloudinary)</h2>';
        if (isset($resultats['cloudinary'])) {
            $html .= '<p><strong>' . $resultats['cloudinary'] . '</strong></p>';
        }
        $html .= '<form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="test_cloudinary">
            <input type="file" name="image" accept="image/*" required>
            <button type="submit">Uploader sur Cloudinary</button>
        </form>';

        return new Response($html);
    }
}
