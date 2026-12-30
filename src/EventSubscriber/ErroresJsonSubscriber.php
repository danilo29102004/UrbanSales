<?php

namespace App\EventSubscriber;

use App\Exception\ReglaIncumplida;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Errores de las rutas JSON (las marcadas con format: 'json') en un solo sitio, con la forma {"error": "..."}.
 * Así los controladores no necesitan un try/catch cada uno ni devuelven el texto interno de las excepciones.
 */
final class ErroresJsonSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['alFallar', 0]];
    }

    public function alFallar(ExceptionEvent $evento): void
    {
        $peticion = $evento->getRequest();
        if ($peticion->attributes->get('_format') !== 'json' || $peticion->attributes->has('_api_resource_class')) {
            return;
        }

        $error = $evento->getThrowable();

        if ($error instanceof ReglaIncumplida) {
            $evento->setResponse(new JsonResponse(['error' => $error->getMessage()], $error->estadoHttp));

            return;
        }

        if (!$error instanceof HttpExceptionInterface) {
            return; // Error inesperado: lo registra y lo responde Symfony (500 genérico).
        }

        $validacion = $error->getPrevious();
        if ($validacion instanceof ValidationFailedException) {
            $campos = [];
            foreach ($validacion->getViolations() as $fallo) {
                $campos[$fallo->getPropertyPath()] ??= (string) $fallo->getMessage();
            }
            $evento->setResponse(new JsonResponse(['error' => implode(' ', $campos), 'campos' => $campos], $error->getStatusCode()));

            return;
        }

        $mensaje = match ($error->getStatusCode()) {
            400, 422 => 'La petición no es válida.',
            401 => 'Inicia sesión para continuar.',
            403 => 'No tienes permiso para hacer esto.',
            404 => 'No encontrado.',
            405 => 'Método no permitido.',
            default => 'No se ha podido completar la petición.',
        };
        $evento->setResponse(new JsonResponse(['error' => $mensaje], $error->getStatusCode(), $error->getHeaders()));
    }
}
