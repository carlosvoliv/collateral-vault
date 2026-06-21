<?php

declare(strict_types=1);

namespace Demo\Store;

use Collateral\Intake\BatchResult;
use Collateral\Intake\BatchStatus;
use PDO;

/**
 * Persists ingestion batches ("lotes") and their items in SQLite so the list,
 * KPI summary and detail drawer survive across the stateless PHP requests.
 *
 * Triage buckets (the operation screen's KPIs) are derived from batch status:
 *  - needs_action: a batch with at least one rejected item (partial OR rejected)
 *  - done:         every item accepted
 *  - empty:        no documents were ingested
 */
final class LoteStore
{
    public function __construct(private readonly PDO $pdo)
    {
        $this->migrate();
    }

    public function recordBatch(string $source, BatchResult $batch): int
    {
        $ref = $this->nextRef();

        $this->pdo->prepare(
            'INSERT INTO lotes (ref, source, status, total, accepted, rejected, created_at)
             VALUES (:ref, :source, :status, :total, :accepted, :rejected, :created_at)'
        )->execute([
            ':ref' => $ref,
            ':source' => $source,
            ':status' => $batch->status()->value,
            ':total' => $batch->total(),
            ':accepted' => count($batch->accepted()),
            ':rejected' => count($batch->rejected()),
            ':created_at' => gmdate('c'),
        ]);

        $loteId = (int) $this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare(
            'INSERT INTO itens (lote_id, filename, folder, accepted, type, contract, tax_id, stored_path, reason)
             VALUES (:lote_id, :filename, :folder, :accepted, :type, :contract, :tax_id, :stored_path, :reason)'
        );

        foreach ($batch->items as $item) {
            $stmt->execute([
                ':lote_id' => $loteId,
                ':filename' => $item->filename,
                ':folder' => $item->folder,
                ':accepted' => $item->accepted ? 1 : 0,
                ':type' => $item->type?->value,
                ':contract' => $item->contract,
                ':tax_id' => $item->taxId,
                ':stored_path' => $item->storedPath,
                ':reason' => $item->reason?->value,
            ]);
        }

        return $loteId;
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int, summary: array<string, int>}
     */
    public function list(?string $bucket, string $search, int $page, int $perPage): array
    {
        [$where, $params] = $this->filters($bucket, $search);

        $total = (int) $this->scalar("SELECT COUNT(*) FROM lotes {$where}", $params);

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare(
            "SELECT * FROM lotes {$where} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $rows = array_map($this->shapeLote(...), $stmt->fetchAll());

        return ['rows' => $rows, 'total' => $total, 'summary' => $this->summary()];
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM lotes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $lote = $stmt->fetch();

        if ($lote === false) {
            return null;
        }

        $itens = $this->pdo->prepare('SELECT * FROM itens WHERE lote_id = :id ORDER BY accepted ASC, id ASC');
        $itens->execute([':id' => $id]);

        return [
            ...$this->shapeLote($lote),
            'items' => array_map($this->shapeItem(...), $itens->fetchAll()),
        ];
    }

    /** Deletes one stored item by its path and re-derives the lote totals/status. */
    public function deleteItemByPath(int $loteId, string $path): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM itens WHERE lote_id = :id AND stored_path = :path');
        $stmt->execute([':id' => $loteId, ':path' => $path]);

        if ($stmt->rowCount() === 0) {
            return false;
        }

        $total = (int) $this->scalar('SELECT COUNT(*) FROM itens WHERE lote_id = :id', [':id' => $loteId]);
        $accepted = (int) $this->scalar('SELECT COUNT(*) FROM itens WHERE lote_id = :id AND accepted = 1', [':id' => $loteId]);
        $rejected = $total - $accepted;

        $status = match (true) {
            $total === 0 => BatchStatus::Empty,
            $rejected === 0 => BatchStatus::Completed,
            $accepted === 0 => BatchStatus::Rejected,
            default => BatchStatus::CompletedPartial,
        };

        $this->pdo->prepare(
            'UPDATE lotes SET total = :total, accepted = :accepted, rejected = :rejected, status = :status WHERE id = :id'
        )->execute([
            ':total' => $total,
            ':accepted' => $accepted,
            ':rejected' => $rejected,
            ':status' => $status->value,
            ':id' => $loteId,
        ]);

        return true;
    }

    /** @return array<string, int> */
    public function summary(): array
    {
        $partial = BatchStatus::CompletedPartial->value;
        $rejected = BatchStatus::Rejected->value;
        $done = BatchStatus::Completed->value;
        $empty = BatchStatus::Empty->value;

        return [
            'total' => (int) $this->scalar('SELECT COUNT(*) FROM lotes', []),
            'needs_action' => (int) $this->scalar(
                'SELECT COUNT(*) FROM lotes WHERE status IN (:a, :b)',
                [':a' => $partial, ':b' => $rejected],
            ),
            'done' => (int) $this->scalar('SELECT COUNT(*) FROM lotes WHERE status = :s', [':s' => $done]),
            'empty' => (int) $this->scalar('SELECT COUNT(*) FROM lotes WHERE status = :s', [':s' => $empty]),
        ];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function filters(?string $bucket, string $search): array
    {
        $clauses = [];
        $params = [];

        $map = [
            'needs_action' => [BatchStatus::CompletedPartial->value, BatchStatus::Rejected->value],
            'done' => [BatchStatus::Completed->value],
            'empty' => [BatchStatus::Empty->value],
        ];

        if ($bucket !== null && isset($map[$bucket])) {
            $in = [];
            foreach ($map[$bucket] as $i => $status) {
                $key = ":b{$i}";
                $in[] = $key;
                $params[$key] = $status;
            }
            $clauses[] = 'status IN ('.implode(', ', $in).')';
        }

        if ($search !== '') {
            $clauses[] = '(ref LIKE :q OR source LIKE :q)';
            $params[':q'] = '%'.$search.'%';
        }

        $where = $clauses === [] ? '' : 'WHERE '.implode(' AND ', $clauses);

        return [$where, $params];
    }

    /** @param array<string, mixed> $row */
    private function shapeLote(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'ref' => $row['ref'],
            'source' => $row['source'],
            'status' => $row['status'],
            'total' => (int) $row['total'],
            'accepted' => (int) $row['accepted'],
            'rejected' => (int) $row['rejected'],
            'created_at' => $row['created_at'],
        ];
    }

    /** @param array<string, mixed> $row */
    private function shapeItem(array $row): array
    {
        return [
            'filename' => $row['filename'],
            'folder' => $row['folder'],
            'accepted' => (bool) $row['accepted'],
            'type' => $row['type'],
            'contract' => $row['contract'],
            'tax_id' => $row['tax_id'],
            'stored_path' => $row['stored_path'],
            'reason' => $row['reason'],
        ];
    }

    /** @param array<string, mixed> $params */
    private function scalar(string $sql, array $params): string
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (string) $stmt->fetchColumn();
    }

    private function nextRef(): string
    {
        $count = (int) $this->scalar(
            'SELECT COUNT(*) FROM lotes WHERE created_at LIKE :d',
            [':d' => gmdate('Y-m-d').'%'],
        );

        return sprintf('LOTE_%s_%04d', gmdate('Ymd'), $count + 1);
    }

    private function migrate(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS lotes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ref TEXT NOT NULL,
                source TEXT NOT NULL,
                status TEXT NOT NULL,
                total INTEGER NOT NULL,
                accepted INTEGER NOT NULL,
                rejected INTEGER NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS itens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                lote_id INTEGER NOT NULL,
                filename TEXT NOT NULL,
                folder TEXT,
                accepted INTEGER NOT NULL,
                type TEXT,
                contract TEXT,
                tax_id TEXT,
                stored_path TEXT,
                reason TEXT
            )'
        );
    }
}
