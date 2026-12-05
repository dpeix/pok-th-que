<?php

namespace App\Command;

use App\Import\PokemonImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:import:pokemon',
    description: 'Import Pokémon species from PokeAPI (French and English names, types, stats, sprites)',
)]
final class ImportPokemonCommand
{
    public function __construct(private readonly PokemonImporter $importer)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Import at most this number of species')]
        ?int $limit = null,
        #[Option(description: 'Skip this number of species, in Pokédex order')]
        int $offset = 0,
    ): int {
        $progress = $io->createProgressBar();
        $result = $this->importer->import($limit, $offset, static function (int $done, int $total) use ($progress): void {
            $progress->setMaxSteps($total);
            $progress->setProgress($done);
        });
        $progress->finish();
        $io->newLine(2);

        return ImportReport::render($io, $result);
    }
}
