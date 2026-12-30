<?php

namespace App\Security\Voter;

use App\Entity\Usuario;
use App\Entity\Zapatilla;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Vender: solo vendedores aprobados. Editar: además, la zapatilla tiene que ser suya.
 *
 * El estado se mira en la base de datos en cada petición. Si fuera un rol guardado en la sesión,
 * al aprobar a un vendedor habría que cerrarle la sesión para que se notase.
 *
 * @extends Voter<string, Zapatilla|null>
 */
final class ZapatillaVoter extends Voter
{
    public const VENDER = 'VENDER';
    public const EDITAR = 'ZAPATILLA_EDITAR';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VENDER || ($attribute === self::EDITAR && $subject instanceof Zapatilla);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $usuario = $token->getUser();
        if (!$usuario instanceof Usuario || !$usuario->esVendedorAprobado()) {
            return false;
        }

        return $attribute === self::VENDER || $subject->getVendedor()?->getId() === $usuario->getId();
    }
}
