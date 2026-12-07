<?php

namespace App\Controller;

use App\Form\ContactType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(Request $request, MailerInterface $mailer): Response
    {
        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Honeypot anti-spam
            $honeypot = (string) $form->get('website')->getData();
            if ($honeypot !== '') {
                $this->addFlash('success', 'Votre message a bien été envoyé.');

                return $this->redirectToRoute('app_contact');
            }

            // Limite d'envois par session (30 secondes)
            $session = $request->getSession();
            $lastSent = (int) $session->get('contact_last_sent', 0);
            $now = time();
            if ($lastSent > 0 && ($now - $lastSent) < 30) {
                $this->addFlash('warning', 'Veuillez patienter quelques secondes avant d\'envoyer un nouveau message.');

                return $this->redirectToRoute('app_contact');
            }

            /** @var array{name: string, email: string, subject: string, message: string} $data */
            $data = $form->getData();

            $email = (new Email())
                ->from('no-reply@eventhub.com')
                ->replyTo($data['email'])
                ->to('contact@eventhub.com')
                ->subject('[EventHub Contact] ' . $data['subject'])
                ->text(sprintf(
                    "De : %s <%s>\n\nMessage :\n%s",
                    $data['name'],
                    $data['email'],
                    $data['message']
                ));

            $mailer->send($email);
            $session->set('contact_last_sent', $now);

            $this->addFlash('success', 'Votre message a bien été envoyé. Nous vous répondrons dans les plus brefs délais.');

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact/index.html.twig', [
            'contactForm' => $form,
        ]);
    }
}
