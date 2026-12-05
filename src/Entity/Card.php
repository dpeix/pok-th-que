<?php

namespace App\Entity;

use App\Repository\CardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A TCGdex card. Names and images are stored per language; the detailed fields come from the English
 * card, so a card that only exists in French has them empty.
 */
#[ORM\Entity(repositoryClass: CardRepository::class)]
#[ORM\Index(fields: ['nameFr'])]
#[ORM\Index(fields: ['nameEn'])]
class Card
{
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nameFr = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nameEn = null;

    /** TCGdex asset base URL: append "/high.webp" or "/low.webp" to get a picture. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageFr = null;

    /** TCGdex asset base URL: append "/high.webp" or "/low.webp" to get a picture. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageEn = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $category = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $rarity = null;

    #[ORM\Column(nullable: true)]
    private ?int $hp = null;

    /** @var list<string> English TCG energy types */
    #[ORM\Column(type: Types::JSON)]
    private array $types = [];

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $stage = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $illustrator = null;

    /** @var list<int> National Pokédex numbers given by TCGdex, kept even when the Pokémon is not imported */
    #[ORM\Column(type: Types::JSON)]
    private array $dexIds = [];

    /** @var Collection<int, Pokemon> */
    #[ORM\ManyToMany(targetEntity: Pokemon::class)]
    private Collection $pokemons;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        /** TCGdex card id, the same in every language (e.g. "swsh3-1"). */
        #[ORM\Id]
        #[ORM\Column(length: 50)]
        private string $id,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private CardSet $set,
        /** Number of the card in its set, not always numeric (e.g. "TG01"). */
        #[ORM\Column(length: 20)]
        private string $localId,
    ) {
        $this->pokemons = new ArrayCollection();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getSet(): CardSet
    {
        return $this->set;
    }

    public function getLocalId(): string
    {
        return $this->localId;
    }

    public function getNameFr(): ?string
    {
        return $this->nameFr;
    }

    public function setNameFr(?string $nameFr): static
    {
        $this->nameFr = $nameFr;

        return $this;
    }

    public function getNameEn(): ?string
    {
        return $this->nameEn;
    }

    public function setNameEn(?string $nameEn): static
    {
        $this->nameEn = $nameEn;

        return $this;
    }

    public function getImageFr(): ?string
    {
        return $this->imageFr;
    }

    public function setImageFr(?string $imageFr): static
    {
        $this->imageFr = $imageFr;

        return $this;
    }

    public function getImageEn(): ?string
    {
        return $this->imageEn;
    }

    public function setImageEn(?string $imageEn): static
    {
        $this->imageEn = $imageEn;

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getRarity(): ?string
    {
        return $this->rarity;
    }

    public function setRarity(?string $rarity): static
    {
        $this->rarity = $rarity;

        return $this;
    }

    public function getHp(): ?int
    {
        return $this->hp;
    }

    public function setHp(?int $hp): static
    {
        $this->hp = $hp;

        return $this;
    }

    /** @return list<string> */
    public function getTypes(): array
    {
        return $this->types;
    }

    /** @param list<string> $types */
    public function setTypes(array $types): static
    {
        $this->types = $types;

        return $this;
    }

    public function getStage(): ?string
    {
        return $this->stage;
    }

    public function setStage(?string $stage): static
    {
        $this->stage = $stage;

        return $this;
    }

    public function getIllustrator(): ?string
    {
        return $this->illustrator;
    }

    public function setIllustrator(?string $illustrator): static
    {
        $this->illustrator = $illustrator;

        return $this;
    }

    /** @return list<int> */
    public function getDexIds(): array
    {
        return $this->dexIds;
    }

    /** @param list<int> $dexIds */
    public function setDexIds(array $dexIds): static
    {
        $this->dexIds = $dexIds;

        return $this;
    }

    /** @return Collection<int, Pokemon> */
    public function getPokemons(): Collection
    {
        return $this->pokemons;
    }

    /** @param iterable<Pokemon> $pokemons */
    public function replacePokemons(iterable $pokemons): static
    {
        $this->pokemons->clear();
        foreach ($pokemons as $pokemon) {
            $this->pokemons->add($pokemon);
        }

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function touch(): static
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }
}
