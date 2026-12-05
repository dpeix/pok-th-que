<?php

namespace App\Entity;

use App\Repository\MoveRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A move from PokeAPI. Power, accuracy and PP are the values of the latest games.
 */
#[ORM\Entity(repositoryClass: MoveRepository::class)]
class Move
{
    #[ORM\Column(length: 100, unique: true)]
    private string $slug = '';

    #[ORM\Column(length: 100)]
    private string $nameFr = '';

    #[ORM\Column(length: 100)]
    private string $nameEn = '';

    /** PokeAPI type slug, such as "electric". */
    #[ORM\Column(length: 30)]
    private string $type = '';

    /** "physical", "special" or "status". */
    #[ORM\Column(length: 30, nullable: true)]
    private ?string $damageClass = null;

    #[ORM\Column(nullable: true)]
    private ?int $power = null;

    #[ORM\Column(nullable: true)]
    private ?int $accuracy = null;

    #[ORM\Column(nullable: true)]
    private ?int $pp = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descriptionFr = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descriptionEn = null;

    public function __construct(
        /** PokeAPI move id. */
        #[ORM\Id]
        #[ORM\Column]
        private int $id,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getNameFr(): string
    {
        return $this->nameFr;
    }

    public function getNameEn(): string
    {
        return $this->nameEn;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getDamageClass(): ?string
    {
        return $this->damageClass;
    }

    public function getPower(): ?int
    {
        return $this->power;
    }

    public function getAccuracy(): ?int
    {
        return $this->accuracy;
    }

    public function getPp(): ?int
    {
        return $this->pp;
    }

    public function getDescriptionFr(): ?string
    {
        return $this->descriptionFr;
    }

    public function getDescriptionEn(): ?string
    {
        return $this->descriptionEn;
    }

    public function update(
        string $slug,
        string $nameFr,
        string $nameEn,
        string $type,
        ?string $damageClass,
        ?int $power,
        ?int $accuracy,
        ?int $pp,
        ?string $descriptionFr,
        ?string $descriptionEn,
    ): void {
        $this->slug = $slug;
        $this->nameFr = $nameFr;
        $this->nameEn = $nameEn;
        $this->type = $type;
        $this->damageClass = $damageClass;
        $this->power = $power;
        $this->accuracy = $accuracy;
        $this->pp = $pp;
        $this->descriptionFr = $descriptionFr;
        $this->descriptionEn = $descriptionEn;
    }
}
