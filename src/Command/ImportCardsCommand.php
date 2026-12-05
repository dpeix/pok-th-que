<?php

namespace App\Command;

use App\Import\CardImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:import:cards',
    description: 'Import card sets and cards from TCGdex (English details, French and English names); import the Pokémon first',
)]
final class ImportCardsCommand
{
    public function __construct(private readonly CardImporter $importer)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Import only this TCGdex set id, e.g. "swsh3"')]
        ?string $set = null,
    ): int {
        $progress = $io->createProgressBar();
        $result = $this->importer->import($set, static function (int $done, int $total) use ($progress): void {
            $progress->setMaxSteps($total);
            $progress->setProgress($done);
        });
        $progress->finish();
        $io->newLine(2);

        return ImportReport::render($io, $result);
    }
}
