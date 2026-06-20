<?php

declare(strict_types=1);

namespace Collateral\Intake;

/**
 * The reconciled result of one ingestion run: every {@see ItemOutcome} plus the
 * rolled-up {@see BatchStatus} an operator triages on.
 */
final readonly class BatchResult
{
    /** @param list<ItemOutcome> $items */
    public function __construct(
        public array $items,
    ) {}

    public function total(): int
    {
        return count($this->items);
    }

    /** @return list<ItemOutcome> */
    public function accepted(): array
    {
        return array_values(array_filter($this->items, static fn (ItemOutcome $o): bool => $o->accepted));
    }

    /** @return list<ItemOutcome> */
    public function rejected(): array
    {
        return array_values(array_filter($this->items, static fn (ItemOutcome $o): bool => ! $o->accepted));
    }

    public function status(): BatchStatus
    {
        if ($this->items === []) {
            return BatchStatus::Empty;
        }

        $rejected = count($this->rejected());

        return match (true) {
            $rejected === 0 => BatchStatus::Completed,
            $rejected === $this->total() => BatchStatus::Rejected,
            default => BatchStatus::CompletedPartial,
        };
    }
}
