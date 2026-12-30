<?php

namespace App\Entity;

use App\Repository\PedidoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PedidoRepository::class)]
class Pedido
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $fecha = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $total = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, options: ['default' => '0.00'])]
    private string $gastosGestion = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, options: ['default' => '0.00'])]
    private string $gastosEnvio = '0.00';

    #[ORM\Column(length: 255)]
    private ?string $metodoDePago = null;

    #[ORM\Column(length: 255)]
    private ?string $direccionDeEnvio = null;

    #[ORM\ManyToOne(inversedBy: 'pedidos')]
    private ?Usuario $usuario = null;

    /**
     * @var Collection<int, DetallePedido>
     */
    #[ORM\OneToMany(targetEntity: DetallePedido::class, mappedBy: 'pedido')]
    private Collection $detallePedidos;

    public function __construct()
    {
        $this->detallePedidos = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFecha(): ?\DateTime
    {
        return $this->fecha;
    }

    public function setFecha(\DateTime $fecha): static
    {
        $this->fecha = $fecha;

        return $this;
    }

    public function getTotal(): ?string
    {
        return $this->total;
    }

    public function setTotal(string $total): static
    {
        $this->total = $total;

        return $this;
    }

    public function getGastosGestion(): string
    {
        return $this->gastosGestion;
    }

    public function setGastosGestion(string $gastosGestion): static
    {
        $this->gastosGestion = $gastosGestion;

        return $this;
    }

    public function getGastosEnvio(): string
    {
        return $this->gastosEnvio;
    }

    public function setGastosEnvio(string $gastosEnvio): static
    {
        $this->gastosEnvio = $gastosEnvio;

        return $this;
    }

    public function getMetodoDePago(): ?string
    {
        return $this->metodoDePago;
    }

    public function setMetodoDePago(string $metodoDePago): static
    {
        $this->metodoDePago = $metodoDePago;

        return $this;
    }

    public function getDireccionDeEnvio(): ?string
    {
        return $this->direccionDeEnvio;
    }

    public function setDireccionDeEnvio(string $direccionDeEnvio): static
    {
        $this->direccionDeEnvio = $direccionDeEnvio;

        return $this;
    }

    public function getUsuario(): ?Usuario
    {
        return $this->usuario;
    }

    public function setUsuario(?Usuario $usuario): static
    {
        $this->usuario = $usuario;

        return $this;
    }

    /**
     * @return Collection<int, DetallePedido>
     */
    public function getDetallePedidos(): Collection
    {
        return $this->detallePedidos;
    }

    public function addDetallePedido(DetallePedido $detallePedido): static
    {
        if (!$this->detallePedidos->contains($detallePedido)) {
            $this->detallePedidos->add($detallePedido);
            $detallePedido->setPedido($this);
        }

        return $this;
    }

    public function removeDetallePedido(DetallePedido $detallePedido): static
    {
        if ($this->detallePedidos->removeElement($detallePedido)) {
            // set the owning side to null (unless already changed)
            if ($detallePedido->getPedido() === $this) {
                $detallePedido->setPedido(null);
            }
        }

        return $this;
    }
}
