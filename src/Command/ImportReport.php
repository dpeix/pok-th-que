<?php

namespace App\Command;

use App\Import\ImportResult;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Prints the result of an import and gives the exit code: an import with errors fails.
 */
final class ImportReport
{
    public static function render(SymfonyStyle $io, ImportResult $result): int
    {
        $summary = \sprintf(
            '%d created, %d updated, %d error(s).',
            $result->createdCount(),
            $result->updatedCount(),
            \count($result->errors()),
        );

        if ($result->hasErrors()) {
            $io->listing($result->errors());
            $io->error('Import finished with errors: '.$summary);

            return Command::FAILURE;
        }

        $io->success($summary);

        return Command::SUCCESS;
    }
}
