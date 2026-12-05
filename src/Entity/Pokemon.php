<?php

namespace App\Entity;

use App\Repository\PokemonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A Pokémon species, with the data of its default form from PokeAPI.
 */
#[ORM\Entity(repositoryClass: PokemonRepository::class)]
class Pokemon
{
    #[ORM\Column(length: 100)]
    private string $nameFr;

    #[ORM\Column(length: 100)]
    private string $nameEn;

    #[ORM\Column(nullable: true)]
    private ?int $generation = null;

    /** In decimetres, as PokeAPI gives it. */
    #[ORM\Column(nullable: true)]
    private ?int $height = null;

    /** In hectograms, as PokeAPI gives it. */
    #[ORM\Column(nullable: true)]
    private ?int $weight = null;

    /** @var list<string> PokeAPI type slugs, in slot order */
    #[ORM\Column(type: Types::JSON)]
    private array $types = [];

    /** @var array<string, int> base stat by PokeAPI stat slug */
    #[ORM\Column(type: Types::JSON)]
    private array $stats = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $spriteUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $artworkUrl = null;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        /** National Pokédex number, which is also the PokeAPI species id. */
        #[ORM\Id]
        #[ORM\Column]
        private int $id,
        #[ORM\Column(length: 100, unique: true)]
        private string $slug,
    ) {
        $this->nameFr = $slug;
        $this->nameEn = $slug;
        $this->updatedAt = new \DateTimeImmutable();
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

    public function getGeneration(): ?int
    {
        return $this->generation;
    }

    public function getHeight(): ?int
    {
        return $this->height;
    }

    public function getWeight(): ?int
    {
        return $this->weight;
    }

    /** @return list<string> */
    public function getTypes(): array
    {
        return $this->types;
    }

    /** @return array<string, int> */
    public function getStats(): array
    {
        return $this->stats;
    }

    public function getSpriteUrl(): ?string
    {
        return $this->spriteUrl;
    }

    public function getArtworkUrl(): ?string
    {
        return $this->artworkUrl;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @param list<string>       $types
     * @param array<string, int> $stats
     */
    public function update(
        string $slug,
        string $nameFr,
        string $nameEn,
        ?int $generation,
        ?int $height,
        ?int $weight,
        array $types,
        array $stats,
        ?string $spriteUrl,
        ?string $artworkUrl,
    ): void {
        $this->slug = $slug;
        $this->nameFr = $nameFr;
        $this->nameEn = $nameEn;
        $this->generation = $generation;
        $this->height = $height;
        $this->weight = $weight;
        $this->types = $types;
        $this->stats = $stats;
        $this->spriteUrl = $spriteUrl;
        $this->artworkUrl = $artworkUrl;
        $this->updatedAt = new \DateTimeImmutable();
    }
}
