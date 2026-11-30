<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class IdleTimeoutSubscriber implements EventSubscriberInterface
{
    private const MAX_IDLE_SECONDS = 1800;

    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // Priorité 5 : après le firewall, donc l'utilisateur est déjà chargé
        return [KernelEvents::REQUEST => ['onRequest', 5]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (!$request->hasSession() || !$request->hasPreviousSession()) {
            return;
        }

        if (null === $this->tokenStorage->getToken()) {
            return;
        }

        /** @var Session $session */
        $session = $request->getSession();
        $idle = time() - $session->getMetadataBag()->getLastUsed();

        if ($idle > self::MAX_IDLE_SECONDS) {
            $this->tokenStorage->setToken(null);
            $session->invalidate();
            $session->getFlashBag()->add('danger', 'Session expirée par inactivité. Veuillez vous reconnecter.');

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
        }
    }
}