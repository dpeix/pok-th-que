<?php

namespace App\Repository;

use App\Entity\Card;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Card>
 */
class CardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Card::class);
    }

    /**
     * @return list<Card> the cards of a Pokémon, from the newest set to the oldest
     */
    public function findByPokemon(int $pokemonId): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('s')
            ->join('c.set', 's')
            ->join('c.pokemons', 'p')
            ->where('p.id = :pokemonId')
            ->setParameter('pokemonId', $pokemonId)
            ->orderBy('s.releaseDate', 'DESC')
            ->addOrderBy('s.id')
            ->addOrderBy('c.id')
            ->getQuery()
            ->getResult();
    }
}
