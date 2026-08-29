<?php

namespace App\EventSubscriber;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Déconnecte automatiquement un utilisateur inactif depuis plus de 15 minutes.
 * Reproduit le comportement de l'ancien includes/verif-session.php.
 */
class SessionIdleSubscriber implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    private const DUREE_INACTIVITE = 900; // secondes

    public function __construct(
        private readonly Security $security,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();

        if (null === $this->security->getUser()) {
            return;
        }

        $derniereActivite = $session->get('derniere_activite');
        if (null !== $derniereActivite && (time() - $derniereActivite) > self::DUREE_INACTIVITE) {
            $session->invalidate();
            $event->setResponse(new RedirectResponse(
                $this->urlGenerator->generate('app_login', ['expire' => 1])
            ));

            return;
        }

        $session->set('derniere_activite', time());
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => 'onKernelRequest',
        ];
    }
}
