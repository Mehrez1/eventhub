<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    public function __construct(private EmailVerifier $emailVerifier)
    {
    }

    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Mode démonstration (EMAIL_VERIFICATION=off) : aucun service d'envoi d'emails
            // n'est disponible, le compte est confirmé directement. Par défaut : vérification active.
            $verificationRequired = $this->emailVerificationRequired();
            if (!$verificationRequired) {
                $user->setIsVerified(true);
            }

            $entityManager->persist($user);
            $entityManager->flush();

            if (!$verificationRequired) {
                $this->addFlash('success', 'Compte créé. Vous pouvez maintenant vous connecter.');
            } elseif ($this->sendVerificationEmail($user)) {
                $this->addFlash('success', 'Compte créé. Un email de confirmation vous a été envoyé : cliquez sur le lien pour activer votre compte.');
            } else {
                $this->addFlash('danger', 'Compte créé, mais l\'email n\'a pas pu être envoyé. Utilisez « Renvoyer l\'email de confirmation ».');
            }

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, UserRepository $userRepository): Response
    {
        $id = $request->query->get('id');
        $user = $id ? $userRepository->find($id) : null;

        if (null === $user) {
            return $this->redirectToRoute('app_register');
        }

        try {
            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface) {
            $this->addFlash('danger', 'Lien de confirmation invalide ou expiré. Demandez un nouvel email.');

            return $this->redirectToRoute('app_verify_resend');
        }

        $this->addFlash('success', 'Votre email est confirmé. Vous pouvez vous connecter.');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/verify/resend', name: 'app_verify_resend', methods: ['GET', 'POST'])]
    public function resend(Request $request, UserRepository $userRepository): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('resend_verification', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Token CSRF invalide.');
            }

            $user = $userRepository->findOneBy(['email' => trim((string) $request->request->get('email'))]);

            if ($user instanceof User && !$user->isVerified()) {
                $this->sendVerificationEmail($user);
            }

            // Même réponse que le compte existe ou non : pas d'énumération des comptes.
            $this->addFlash('success', 'Si un compte non confirmé existe pour cette adresse, un email vient d\'être envoyé.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/resend.html.twig');
    }

    /**
     * Confirmation par email obligatoire ?
     *  - EMAIL_VERIFICATION=on  : toujours obligatoire
     *  - EMAIL_VERIFICATION=off : jamais (démonstration)
     *  - non défini : obligatoire seulement si un vrai service d'envoi est configuré.
     *    Avec MAILER_DSN vide ou "null://null", aucun email ne peut partir : le compte est
     *    confirmé directement, sinon l'utilisateur resterait bloqué.
     */
    private function emailVerificationRequired(): bool
    {
        $setting = $this->env('EMAIL_VERIFICATION');
        if ($setting !== null) {
            return strtolower($setting) !== 'off';
        }

        $dsn = $this->env('MAILER_DSN');

        return $dsn !== null && !str_starts_with(strtolower($dsn), 'null:');
    }

    private function env(string $name): ?string
    {
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? getenv($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function sendVerificationEmail(User $user): bool
    {
        try {
            $this->emailVerifier->sendEmailConfirmation(
                'app_verify_email',
                $user,
                (new TemplatedEmail())
                    ->from(new Address('no-reply@eventhub.com', 'EventHub'))
                    ->to((string) $user->getEmail())
                    ->subject('Confirmez votre adresse email')
                    ->htmlTemplate('registration/confirmation_email.html.twig')
            );
        } catch (TransportExceptionInterface) {
            return false;
        }

        return true;
    }
}