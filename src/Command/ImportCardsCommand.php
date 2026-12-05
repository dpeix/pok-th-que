<?php

namespace App\Command;

use App\Import\CardImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;

#[AsCommand(
    name: 'app:import:cards',
    description: 'Import card sets and cards from TCGdex (English details, French and English names); import the Pokémon first',
)]
final class ImportCardsCommand
{
    public function __construct(
        private readonly CardImporter $importer,
        /*
         * In debug mode, services such as the Doctrine query log keep data for the profiler. They are reset
         * after each set, as Messenger does between messages, so that a full import does not run out of memory.
         */
        #[Autowire(service: 'services_resetter')]
        private readonly ResetInterface $servicesResetter,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Import only this TCGdex set id, e.g. "swsh3"')]
        ?string $set = null,
    ): int {
        $progress = $io->createProgressBar();
        $result = $this->importer->import($set, function (int $done, int $total) use ($progress): void {
            $this->servicesResetter->reset();
            $progress->setMaxSteps($total);
            $progress->setProgress($done);
        });
        $progress->finish();
        $io->newLine(2);

        return ImportReport::render($io, $result);
    }
}
