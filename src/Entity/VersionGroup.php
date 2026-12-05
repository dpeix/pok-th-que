<?php

namespace App\Entity;

use App\Repository\VersionGroupRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A PokeAPI version group: the games that share their data, such as "Rouge / Bleu".
 */
#[ORM\Entity(repositoryClass: VersionGroupRepository::class)]
class VersionGroup
{
    #[ORM\Column(length: 100, unique: true)]
    private string $slug = '';

    #[ORM\Column]
    private int $generation = 0;

    /** PokeAPI order of release. */
    #[ORM\Column]
    private int $sortOrder = 0;

    #[ORM\Column(length: 255)]
    private string $nameFr = '';

    #[ORM\Column(length: 255)]
    private string $nameEn = '';

    /** @var list<array{slug: string, nameFr: string, nameEn: string}> */
    #[ORM\Column(type: Types::JSON)]
    private array $versions = [];

    public function __construct(
        /** PokeAPI version group id. */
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

    public function getGeneration(): int
    {
        return $this->generation;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getNameFr(): string
    {
        return $this->nameFr;
    }

    public function getNameEn(): string
    {
        return $this->nameEn;
    }

    /** @return list<array{slug: string, nameFr: string, nameEn: string}> */
    public function getVersions(): array
    {
        return $this->versions;
    }

    /**
     * @param list<array{slug: string, nameFr: string, nameEn: string}> $versions
     */
    public function update(string $slug, int $generation, int $sortOrder, array $versions): void
    {
        $this->slug = $slug;
        $this->generation = $generation;
        $this->sortOrder = $sortOrder;
        $this->versions = $versions;
        $this->nameFr = implode(' / ', array_column($versions, 'nameFr'));
        $this->nameEn = implode(' / ', array_column($versions, 'nameEn'));
    }
}
