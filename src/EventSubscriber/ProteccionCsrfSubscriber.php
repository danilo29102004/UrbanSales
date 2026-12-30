<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * CSRF: que otra web no pueda enviar formularios usando la sesión abierta del usuario.
 *
 * Se comprueba aquí, para TODA petición que modifica datos, en vez de en cada controlador:
 * así una ruta nueva queda protegida aunque a quien la escriba se le olvide.
 * El token llega en el campo oculto «_csrf_token» o en la cabecera «X-CSRF-Token» (ver public/js/tienda.js).
 * El inicio de sesión no pasa por aquí: lo comprueba LoginAuthenticator, que responde antes.
 */
final class ProteccionCsrfSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly CsrfTokenManagerInterface $tokens)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // Prioridad alta: antes de comprobar permisos (#[IsGranted]) y de leer el cuerpo.
        return [KernelEvents::CONTROLLER => ['comprobar', 50]];
    }

    public function comprobar(ControllerEvent $evento): void
    {
        $peticion = $evento->getRequest();
        if (!$evento->isMainRequest() || $peticion->isMethodSafe() || $this->esDelPerfilador($peticion)) {
            return;
        }

        $token = $peticion->headers->get('X-CSRF-Token') ?? $peticion->getPayload()->getString('_csrf_token');

        if (!$this->tokens->isTokenValid(new CsrfToken('submit', $token))) {
            throw new AccessDeniedHttpException('Token CSRF ausente o no válido.');
        }
    }

    private function esDelPerfilador(Request $peticion): bool
    {
        return str_starts_with((string) $peticion->attributes->get('_route'), '_');
    }
}
