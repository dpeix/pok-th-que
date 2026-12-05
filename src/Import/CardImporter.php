<?php

namespace App\Import;

use App\Api\TcgdexClient;
use App\Entity\Card;
use App\Entity\CardSet;
use App\Entity\Pokemon;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

/**
 * Imports card sets and cards from TCGdex in two passes:
 *  1. English: every set and the details of every card (category, rarity, HP, types, Pokédex numbers...);
 *  2. French: the names and images of the sets and cards, from the set lists only. A card that only exists
 *     in French is created with these fields.
 * Cards are linked to the Pokémon already in the database, so import the Pokémon first.
 */
final class CardImporter
{
    private const int BATCH_SIZE = 20;

    /** @var array<int, true> */
    private array $knownPokemonIds = [];

    public function __construct(
        private readonly TcgdexClient $api,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @param string|null                                  $setId      import only this set
     * @param (callable(int $done, int $total): void)|null $onProgress counts the sets of both passes
     *
     * @throws ExceptionInterface when the lists of sets cannot be read
     */
    public function import(?string $setId = null, ?callable $onProgress = null): ImportResult
    {
        $result = new ImportResult();
        $englishSetIds = $this->api->listSetIds('en');
        $frenchSetIds = $this->api->listSetIds('fr');

        if (null !== $setId) {
            if (!\in_array($setId, $englishSetIds, true) && !\in_array($setId, $frenchSetIds, true)) {
                $result->addError(\sprintf('Set "%s" does not exist on TCGdex.', $setId));

                return $result;
            }
            $englishSetIds = array_values(array_intersect($englishSetIds, [$setId]));
            $frenchSetIds = array_values(array_intersect($frenchSetIds, [$setId]));
        }

        $this->knownPokemonIds = array_fill_keys(
            $this->em->createQuery('SELECT p.id FROM '.Pokemon::class.' p')->getSingleColumnResult(),
            true,
        );

        $total = \count($englishSetIds) + \count($frenchSetIds);
        $done = 0;
        foreach ($englishSetIds as $id) {
            $this->importEnglishSet($id, $result);
            if (null !== $onProgress) {
                $onProgress(++$done, $total);
            }
        }
        foreach ($frenchSetIds as $id) {
            $this->importFrenchSet($id, $result);
            if (null !== $onProgress) {
                $onProgress(++$done, $total);
            }
        }

        return $result;
    }

    private function importEnglishSet(string $setId, ImportResult $result): void
    {
        try {
            $data = $this->api->getSet('en', $setId);
        } catch (ExceptionInterface $e) {
            $result->addError(\sprintf('Set %s (en): %s', $setId, $e->getMessage()));

            return;
        }

        $set = $this->findOrCreateSet($setId);
        $set->setNameEn($data['name']);
        self::applySetDetails($set, $data);

        $cardIds = array_map(static fn (array $card): string => $card['id'], $data['cards'] ?? []);
        foreach (array_chunk($cardIds, self::BATCH_SIZE) as $batch) {
            foreach ($this->api->getCards('en', $batch) as $cardId => $card) {
                if ($card instanceof ExceptionInterface) {
                    $result->addError(\sprintf('Card %s (en): %s', $cardId, $card->getMessage()));
                    continue;
                }
                $this->saveEnglishCard($set, $card, $result);
            }
            $this->em->flush();
        }

        $this->em->flush();
        $this->em->clear();
    }

    private function importFrenchSet(string $setId, ImportResult $result): void
    {
        try {
            $data = $this->api->getSet('fr', $setId);
        } catch (ExceptionInterface $e) {
            $result->addError(\sprintf('Set %s (fr): %s', $setId, $e->getMessage()));

            return;
        }

        $set = $this->findOrCreateSet($setId);
        $set->setNameFr($data['name']);
        // The English data, when the set exists in English, is the reference for the shared fields.
        if (null === $set->getNameEn()) {
            self::applySetDetails($set, $data);
        }

        foreach ($data['cards'] ?? [] as $brief) {
            $card = $this->findOrCreateCard($set, $brief, $result);
            $card->setNameFr($brief['name'])
                ->setImageFr($brief['image'] ?? null)
                ->touch();
        }

        $this->em->flush();
        $this->em->clear();
    }

    /**
     * @param array<mixed> $data
     */
    private function saveEnglishCard(CardSet $set, array $data, ImportResult $result): void
    {
        $card = $this->findOrCreateCard($set, $data, $result);

        $dexIds = array_values(array_unique(array_map(intval(...), $data['dexId'] ?? [])));
        $pokemons = [];
        foreach ($dexIds as $dexId) {
            if (isset($this->knownPokemonIds[$dexId])) {
                $pokemons[] = $this->em->getReference(Pokemon::class, $dexId);
            }
        }

        $card->setNameEn($data['name'])
            ->setImageEn($data['image'] ?? null)
            ->setCategory($data['category'] ?? null)
            ->setRarity($data['rarity'] ?? null)
            ->setHp(isset($data['hp']) ? (int) $data['hp'] : null)
            ->setTypes(array_values($data['types'] ?? []))
            ->setStage($data['stage'] ?? null)
            ->setIllustrator($data['illustrator'] ?? null)
            ->setDexIds($dexIds)
            ->replacePokemons($pokemons)
            ->touch();
    }

    private function findOrCreateSet(string $setId): CardSet
    {
        $set = $this->em->find(CardSet::class, $setId);
        if (null === $set) {
            $set = new CardSet($setId);
            $this->em->persist($set);
        }

        return $set->touch();
    }

    /**
     * @param array<mixed> $data a card, or a card brief from a set
     */
    private function findOrCreateCard(CardSet $set, array $data, ImportResult $result): Card
    {
        $card = $this->em->find(Card::class, $data['id']);
        if (null === $card) {
            $card = new Card($data['id'], $set, (string) $data['localId']);
            $this->em->persist($card);
            $result->recordCreated($data['id']);
        } else {
            $result->recordUpdated($data['id']);
        }

        return $card;
    }

    /**
     * @param array<mixed> $data
     */
    private static function applySetDetails(CardSet $set, array $data): void
    {
        $releaseDate = isset($data['releaseDate'])
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $data['releaseDate'])
            : false;

        $set->setSerieId($data['serie']['id'] ?? '')
            ->setSerieName($data['serie']['name'] ?? '')
            ->setReleaseDate(false === $releaseDate ? null : $releaseDate)
            ->setLogoUrl($data['logo'] ?? null)
            ->setSymbolUrl($data['symbol'] ?? null)
            ->setCardCountTotal((int) ($data['cardCount']['total'] ?? 0))
            ->setCardCountOfficial((int) ($data['cardCount']['official'] ?? 0));
    }
}
