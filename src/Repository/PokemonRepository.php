<?php

namespace App\Repository;

use App\Entity\Pokemon;
use App\Pokedex\PokedexEntry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pokemon>
 */
class PokemonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pokemon::class);
    }

    /**
     * @return list<PokedexEntry> in Pokédex order
     */
    public function findPokedexEntries(): array
    {
        return $this->createQueryBuilder('p')
            ->select(\sprintf('NEW %s(p.id, p.nameFr, p.nameEn, p.generation, p.types, p.spriteUrl)', PokedexEntry::class))
            ->orderBy('p.id')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Pokemon> the Pokémon of an evolution chain, in Pokédex order
     */
    public function findFamily(int $evolutionChainId): array
    {
        return $this->findBy(['evolutionChainId' => $evolutionChainId], ['id' => 'ASC']);
    }

    /**
     * @param list<string> $slugs
     *
     * @return array<string, Pokemon> Pokémon by slug
     */
    public function findBySlugs(array $slugs): array
    {
        if ([] === $slugs) {
            return [];
        }

        $pokemons = [];
        foreach ($this->findBy(['slug' => array_values($slugs)]) as $pokemon) {
            $pokemons[$pokemon->getSlug()] = $pokemon;
        }

        return $pokemons;
    }

    public function findPrevious(int $id): ?PokedexEntry
    {
        return $this->findNeighbour($id, '<', 'DESC');
    }

    public function findNext(int $id): ?PokedexEntry
    {
        return $this->findNeighbour($id, '>', 'ASC');
    }

    private function findNeighbour(int $id, string $comparison, string $order): ?PokedexEntry
    {
        return $this->createQueryBuilder('p')
            ->select(\sprintf('NEW %s(p.id, p.nameFr, p.nameEn, p.generation, p.types, p.spriteUrl)', PokedexEntry::class))
            ->where("p.id $comparison :id")
            ->setParameter('id', $id)
            ->orderBy('p.id', $order)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
