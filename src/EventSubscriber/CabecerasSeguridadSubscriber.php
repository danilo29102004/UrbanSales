<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class CabecerasSeguridadSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'anadir'];
    }

    public function anadir(ResponseEvent $evento): void
    {
        if (!$evento->isMainRequest()) {
            return;
        }

        $cabeceras = $evento->getResponse()->headers;
        $cabeceras->set('X-Content-Type-Options', 'nosniff');        // que el navegador no «adivine» tipos de archivo
        $cabeceras->set('X-Frame-Options', 'SAMEORIGIN');            // que otra web no meta la tienda en un marco
        $cabeceras->set('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
