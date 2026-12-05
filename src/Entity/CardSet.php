<?php

namespace App\Entity;

use App\Repository\CardSetRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A TCGdex card set (expansion). Names are stored per language; the other fields come from the English
 * data when the set exists in English.
 */
#[ORM\Entity(repositoryClass: CardSetRepository::class)]
class CardSet
{
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nameFr = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nameEn = null;

    #[ORM\Column(length: 50)]
    private string $serieId = '';

    #[ORM\Column(length: 255)]
    private string $serieName = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $releaseDate = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $symbolUrl = null;

    #[ORM\Column]
    private int $cardCountTotal = 0;

    #[ORM\Column]
    private int $cardCountOfficial = 0;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        /** TCGdex set id, the same in every language (e.g. "swsh3"). */
        #[ORM\Id]
        #[ORM\Column(length: 50)]
        private string $id,
    ) {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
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

    public function getSerieId(): string
    {
        return $this->serieId;
    }

    public function setSerieId(string $serieId): static
    {
        $this->serieId = $serieId;

        return $this;
    }

    public function getSerieName(): string
    {
        return $this->serieName;
    }

    public function setSerieName(string $serieName): static
    {
        $this->serieName = $serieName;

        return $this;
    }

    public function getReleaseDate(): ?\DateTimeImmutable
    {
        return $this->releaseDate;
    }

    public function setReleaseDate(?\DateTimeImmutable $releaseDate): static
    {
        $this->releaseDate = $releaseDate;

        return $this;
    }

    public function getLogoUrl(): ?string
    {
        return $this->logoUrl;
    }

    public function setLogoUrl(?string $logoUrl): static
    {
        $this->logoUrl = $logoUrl;

        return $this;
    }

    public function getSymbolUrl(): ?string
    {
        return $this->symbolUrl;
    }

    public function setSymbolUrl(?string $symbolUrl): static
    {
        $this->symbolUrl = $symbolUrl;

        return $this;
    }

    public function getCardCountTotal(): int
    {
        return $this->cardCountTotal;
    }

    public function setCardCountTotal(int $cardCountTotal): static
    {
        $this->cardCountTotal = $cardCountTotal;

        return $this;
    }

    public function getCardCountOfficial(): int
    {
        return $this->cardCountOfficial;
    }

    public function setCardCountOfficial(int $cardCountOfficial): static
    {
        $this->cardCountOfficial = $cardCountOfficial;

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
