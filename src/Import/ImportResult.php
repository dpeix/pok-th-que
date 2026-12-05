<?php

namespace App\Import;

/**
 * Counts what an import did. An id saved several times (e.g. by the English and the French pass) counts once.
 */
final class ImportResult
{
    /** @var array<array-key, true> */
    private array $created = [];

    /** @var array<array-key, true> */
    private array $updated = [];

    /** @var list<string> */
    private array $errors = [];

    public function recordCreated(int|string $id): void
    {
        $this->created[$id] = true;
    }

    public function recordUpdated(int|string $id): void
    {
        $this->updated[$id] = true;
    }

    public function addError(string $message): void
    {
        $this->errors[] = $message;
    }

    public function createdCount(): int
    {
        return \count($this->created);
    }

    public function updatedCount(): int
    {
        return \count(array_diff_key($this->updated, $this->created));
    }

    /** @return list<string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function hasErrors(): bool
    {
        return [] !== $this->errors;
    }
}
