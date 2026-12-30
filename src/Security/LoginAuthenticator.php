<?php

namespace App\Security;

use App\Entity\Usuario;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * Inicio de sesión con correo y contraseña. Hereda de Symfony lo común (guardar el error y el último correo).
 *
 * Aquí solo se RECOGEN los datos. Que el usuario exista, que la contraseña coincida, que el token CSRF valga
 * y que no haya demasiados intentos lo comprueba Symfony. Si el correo no existe, el mensaje es el mismo
 * que con la contraseña mal: así no se puede averiguar quién tiene cuenta.
 */
class LoginAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function authenticate(Request $request): Passport
    {
        $datos = $request->request;
        $email = Usuario::normalizarEmail($datos->getString('email'));
        if ($email === '') {
            throw new AuthenticationException();
        }
        $request->getSession()->set('_security.last_username', $email);

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($datos->getString('password')),
            [
                new CsrfTokenBadge('authenticate', $datos->getString('_csrf_token')),
                new RememberMeBadge(),
            ],
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // Vuelve a la página que pedía iniciar sesión (por ejemplo, el pago); si no había ninguna, al perfil.
        return new RedirectResponse($this->getTargetPath($request->getSession(), $firewallName)
            ?? $this->urlGenerator->generate('app_mi_perfil'));
    }

    // Se llama cuando alguien sin sesión pide algo protegido.
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $request->attributes->get('_format') === 'json'
            ? new JsonResponse(['error' => 'Inicia sesión para continuar.'], 401)
            : parent::start($request, $authException);
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate('app_auth_login');
    }
}
