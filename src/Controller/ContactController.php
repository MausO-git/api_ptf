<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/api/contact', name: 'api_contact', methods: ['POST', 'OPTIONS'])]
    public function contact(Request $request, MailerInterface $mailer): JsonResponse
    {
        // 🔥 Réponse immédiate au préflight
        if ($request->getMethod() === "OPTIONS") {
            return new JsonResponse(['status' => 'ok (preflight)'], 200);
        }

        $data = json_decode($request->getContent(), true);

        // 🔍 Vérification du contenu
        if (!$data || !isset($data['email']) || !isset($data['message']) || !isset($data['name'])) {
            return new JsonResponse(['error' => 'Données invalides'], 400);
        }

        try {
            // 🔥 Création du mail
            $email = (new Email())
                ->from($data['email'])
                ->to('contact@mausosc.com')
                ->subject('Nouveau message depuis le portfolio')
                ->text("
                    Nom : {$data['name']}
                    Email : {$data['email']}
                    Message :
                    {$data['message']}
                ");

            // 🔥 Envoi du mail
            $mailer->send($email);

            return new JsonResponse(['status' => 'Mail envoyé avec succès'], 200);
        } catch (\Throwable $e) {
            return new JsonResponse([
                'error' => 'Erreur lors de l’envoi du mail',
                'details' => $e->getMessage()
            ], 500);
        }
    }
}

