<?php

namespace App\Command;

use App\Import\MoveImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;

#[AsCommand(
    name: 'app:import:moves',
    description: 'Import the version groups and the moves from PokeAPI (French and English names); run it before app:import:pokemon',
)]
final class ImportMovesCommand
{
    public function __construct(
        private readonly MoveImporter $importer,
        /*
         * In debug mode, services such as the Doctrine query log keep data for the profiler. They are reset
         * after each batch, as Messenger does between messages, so that a full import does not run out of memory.
         */
        #[Autowire(service: 'services_resetter')]
        private readonly ResetInterface $servicesResetter,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $progress = $io->createProgressBar();
        $result = $this->importer->import(function (int $done, int $total) use ($progress): void {
            $this->servicesResetter->reset();
            $progress->setMaxSteps($total);
            $progress->setProgress($done);
        });
        $progress->finish();
        $io->newLine(2);

        return ImportReport::render($io, $result);
    }
}
