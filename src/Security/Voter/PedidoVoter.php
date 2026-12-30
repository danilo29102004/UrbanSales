<?php

namespace App\Security\Voter;

use App\Entity\Pedido;
use App\Entity\Usuario;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un rol dice QUÉ eres; un voter decide sobre un objeto concreto: «¿puede esta persona ver ESTE pedido?».
 * Uso: #[IsGranted(PedidoVoter::VER, 'pedido')].
 *
 * @extends Voter<string, Pedido>
 */
final class PedidoVoter extends Voter
{
    public const VER = 'PEDIDO_VER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VER && $subject instanceof Pedido;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $usuario = $token->getUser();

        return $usuario instanceof Usuario
            && ($subject->getUsuario()?->getId() === $usuario->getId() || \in_array('ROLE_ADMIN', $token->getRoleNames(), true));
    }
}
