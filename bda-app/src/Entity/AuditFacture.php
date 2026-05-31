<?php

namespace App\Entity;

use App\Repository\AuditFactureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AuditFactureRepository::class)]
#[ORM\Table(name: 'audit_facture')]
class AuditFacture
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $type_action = null; // INSERT, UPDATE, DELETE

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date_mise_a_jour = null;

    #[ORM\Column]
    private ?int $facture_id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date_facture = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montant = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $ancien_montant = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $montant_nouv = null;

    #[ORM\Column(length: 100)]
    private ?string $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeAction(): ?string
    {
        return $this->type_action;
    }

    public function setTypeAction(string $type_action): static
    {
        $this->type_action = $type_action;
        return $this;
    }

    public function getDateMiseAJour(): ?\DateTimeInterface
    {
        return $this->date_mise_a_jour;
    }

    public function setDateMiseAJour(\DateTimeInterface $date_mise_a_jour): static
    {
        $this->date_mise_a_jour = $date_mise_a_jour;
        return $this;
    }

    public function getFactureId(): ?int
    {
        return $this->facture_id;
    }

    public function setFactureId(int $facture_id): static
    {
        $this->facture_id = $facture_id;
        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getDateFacture(): ?\DateTimeInterface
    {
        return $this->date_facture;
    }

    public function setDateFacture(\DateTimeInterface $date_facture): static
    {
        $this->date_facture = $date_facture;
        return $this;
    }

    public function getMontant(): ?string
    {
        return $this->montant;
    }

    public function setMontant(string $montant): static
    {
        $this->montant = $montant;
        return $this;
    }

    public function getAncienMontant(): ?string
    {
        return $this->ancien_montant;
    }

    public function setAncienMontant(?string $ancien_montant): static
    {
        $this->ancien_montant = $ancien_montant;
        return $this;
    }

    public function getMontantNouv(): ?string
    {
        return $this->montant_nouv;
    }

    public function setMontantNouv(?string $montant_nouv): static
    {
        $this->montant_nouv = $montant_nouv;
        return $this;
    }

    public function getUser(): ?string
    {
        return $this->user;
    }

    public function setUser(string $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getActionLabel(): string
    {
        return match($this->type_action) {
            'INSERT' => 'Insertion',
            'UPDATE' => 'Modification',
            'DELETE' => 'Suppression',
            default => $this->type_action
        };
    }

    public function getActionBadgeClass(): string
    {
        return match($this->type_action) {
            'INSERT' => 'success',
            'UPDATE' => 'warning',
            'DELETE' => 'danger',
            default => 'info'
        };
    }
}
