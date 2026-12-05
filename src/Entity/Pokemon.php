<?php

namespace App\Entity;

use App\Repository\PokemonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A Pokémon species, with the data of its default form from PokeAPI.
 */
#[ORM\Entity(repositoryClass: PokemonRepository::class)]
#[ORM\Index(fields: ['evolutionChainId'])]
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

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $genusFr = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $genusEn = null;

    /** @var array<string, array{fr: ?string, en: ?string}> Pokédex text by PokeAPI version slug */
    #[ORM\Column(type: Types::JSON)]
    private array $descriptions = [];

    /**
     * Moves the Pokémon learns, by PokeAPI version group slug. The moves are not a relation: the page shows one
     * Pokémon at a time, and a table would hold about a million rows.
     *
     * @var array<string, list<array{0: int, 1: string, 2: int}>> [move id, learn method slug, level] lists
     */
    #[ORM\Column(type: Types::JSON)]
    private array $learnset = [];

    #[ORM\Column(nullable: true)]
    private ?int $evolutionChainId = null;

    /** Pokédex number of the previous stage. Not a relation: the previous stage can be imported later. */
    #[ORM\Column(nullable: true)]
    private ?int $evolvesFromId = null;

    /**
     * How the previous stage evolves into this Pokémon: the non-empty fields of a PokeAPI evolution detail, with
     * resource names replaced by their slugs, plus "item_name" and "held_item_name" ({fr, en}) when an item is needed.
     *
     * @var array<string, mixed>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $evolutionCondition = null;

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

    public function getGenusFr(): ?string
    {
        return $this->genusFr;
    }

    public function getGenusEn(): ?string
    {
        return $this->genusEn;
    }

    /** @return array<string, array{fr: ?string, en: ?string}> */
    public function getDescriptions(): array
    {
        return $this->descriptions;
    }

    /** @return array<string, list<array{0: int, 1: string, 2: int}>> */
    public function getLearnset(): array
    {
        return $this->learnset;
    }

    public function getEvolutionChainId(): ?int
    {
        return $this->evolutionChainId;
    }

    public function getEvolvesFromId(): ?int
    {
        return $this->evolvesFromId;
    }

    /** @return array<string, mixed>|null */
    public function getEvolutionCondition(): ?array
    {
        return $this->evolutionCondition;
    }

    /**
     * @param array<string, array{fr: ?string, en: ?string}>             $descriptions
     * @param array<string, list<array{0: int, 1: string, 2: int}>> $learnset
     */
    public function updateDetails(?string $genusFr, ?string $genusEn, array $descriptions, array $learnset): void
    {
        $this->genusFr = $genusFr;
        $this->genusEn = $genusEn;
        $this->descriptions = $descriptions;
        $this->learnset = $learnset;
    }

    /**
     * @param array<string, mixed>|null $condition
     */
    public function updateEvolution(int $chainId, ?int $evolvesFromId, ?array $condition): void
    {
        $this->evolutionChainId = $chainId;
        $this->evolvesFromId = $evolvesFromId;
        $this->evolutionCondition = $condition;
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
