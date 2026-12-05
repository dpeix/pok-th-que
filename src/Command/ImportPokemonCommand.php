<?php

namespace App\Command;

use App\Import\PokemonImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;

#[AsCommand(
    name: 'app:import:pokemon',
    description: 'Import Pokémon species from PokeAPI (French and English names, types, stats, sprites)',
)]
final class ImportPokemonCommand
{
    public function __construct(
        private readonly PokemonImporter $importer,
        /*
         * In debug mode, services such as the Doctrine query log keep data for the profiler. They are reset
         * after each batch, as Messenger does between messages, so that a full import does not run out of memory.
         */
        #[Autowire(service: 'services_resetter')]
        private readonly ResetInterface $servicesResetter,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Import at most this number of species')]
        ?int $limit = null,
        #[Option(description: 'Skip this number of species, in Pokédex order')]
        int $offset = 0,
    ): int {
        $progress = $io->createProgressBar();
        $result = $this->importer->import($limit, $offset, function (int $done, int $total) use ($progress): void {
            $this->servicesResetter->reset();
            $progress->setMaxSteps($total);
            $progress->setProgress($done);
        });
        $progress->finish();
        $io->newLine(2);

        return ImportReport::render($io, $result);
    }
}
