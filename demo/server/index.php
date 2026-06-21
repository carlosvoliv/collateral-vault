<?php

declare(strict_types=1);

/**
 * Tiny demo backend for collateral-vault. NOT part of the library — just a thin
 * HTTP surface so the Vue operation screen can drive the real IntakeEngine.
 *
 *   php -S 127.0.0.1:8000 -t demo/server
 *
 * Two ingestion sources, one pipeline:
 *   - POST /api/lotes            multipart ZIP upload (the operator path)
 *   - POST /api/lotes/backoffice already-approved contracts, fetched (no upload)
 * Plus a dry-run preview so the operator confirms the reading before committing.
 */

use Collateral\Document\TypeResolver;
use Collateral\Intake\BatchResult;
use Collateral\Intake\DestinationPath;
use Collateral\Intake\FinfoMimeDetector;
use Collateral\Intake\InMemoryStorage;
use Collateral\Intake\IntakeEngine;
use Collateral\Intake\ItemOutcome;
use Collateral\Intake\MimeGuard;
use Collateral\Intake\StoragePort;
use Collateral\Naming\FilenamePolicy;
use Collateral\Naming\NamingConvention;
use Collateral\Source\Zip\ZipDocumentSource;
use Demo\Storage\ReadableStorage;
use Demo\Store\LoteStore;
use Demo\Support\Fixtures;

$container = require __DIR__.'/bootstrap.php';
/** @var LoteStore $store */
$store = $container['store'];
/** @var callable(): array{0: IntakeEngine, 1: string} $engine */
$engine = $container['engine'];
/** @var callable(): array{0: StoragePort, 1: string} $storage */
$storage = $container['storage'];

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    match (true) {
        $method === 'GET' && $path === '/api/health' => json(['storage' => $engine()[1]]),
        $method === 'GET' && $path === '/api/sample' => sendSample(),
        $method === 'GET' && $path === '/api/lotes' => json(listLotes($store)),
        $method === 'GET' && preg_match('#^/api/lotes/(\d+)/file$#', $path, $m) === 1 => downloadFile($store, $storage, (int) $m[1]),
        $method === 'DELETE' && preg_match('#^/api/lotes/(\d+)/file$#', $path, $m) === 1 => json(deleteFile($store, $storage, (int) $m[1])),
        $method === 'GET' && preg_match('#^/api/lotes/(\d+)$#', $path, $m) === 1 => showLote($store, (int) $m[1]),
        $method === 'POST' && $path === '/api/lotes/preview' => json(previewUpload()),
        $method === 'POST' && $path === '/api/lotes' => json(commitUpload($store, $engine)),
        $method === 'POST' && $path === '/api/lotes/backoffice' => json(commitBackoffice($store, $engine)),
        default => fail(404, 'Not found.'),
    };
} catch (Throwable $e) {
    fail(500, $e->getMessage());
}

/** @return array<string, mixed> */
function listLotes(LoteStore $store): array
{
    $bucket = isset($_GET['bucket']) && $_GET['bucket'] !== '' ? (string) $_GET['bucket'] : null;
    $search = trim((string) ($_GET['search'] ?? ''));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = min(100, max(5, (int) ($_GET['per_page'] ?? 10)));

    $result = $store->list($bucket, $search, $page, $perPage);

    return ['data' => $result['rows'], 'total' => $result['total'], 'summary' => $result['summary']];
}

function showLote(LoteStore $store, int $id): void
{
    $lote = $store->find($id);

    $lote === null ? fail(404, 'Lote não encontrado.') : json($lote);
}

/** Streams a stored document back to the browser as a download. */
function downloadFile(LoteStore $store, callable $storageFn, int $id): void
{
    $lote = $store->find($id);
    $path = (string) ($_GET['path'] ?? '');
    $item = itemByPath($lote, $path, onlyStored: true);

    if ($item === null) {
        fail(404, 'Arquivo não encontrado neste lote.');

        return;
    }

    [$storage] = $storageFn();
    $bytes = $storage instanceof ReadableStorage ? $storage->read($path) : null;

    if ($bytes === null) {
        fail(404, 'Objeto indisponível no storage.');

        return;
    }

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'.basename((string) $item['filename']).'"');
    header('Content-Length: '.strlen($bytes));
    echo $bytes;
}

/**
 * Removes a stored object and its item, then returns the recomputed lote.
 *
 * @return array<string, mixed>
 */
function deleteFile(LoteStore $store, callable $storageFn, int $id): array
{
    $lote = $store->find($id);
    $path = (string) ($_GET['path'] ?? '');

    if (itemByPath($lote, $path, onlyStored: true) === null) {
        fail(422, 'Caminho inválido para este lote.');
        exit;
    }

    [$storage] = $storageFn();
    $storage->delete($path);
    $store->deleteItemByPath($id, $path);

    return $store->find($id) ?? ['ok' => true];
}

/**
 * @param  array<string, mixed>|null  $lote
 * @return array<string, mixed>|null
 */
function itemByPath(?array $lote, string $path, bool $onlyStored = false): ?array
{
    if ($lote === null || $path === '') {
        return null;
    }

    foreach ($lote['items'] as $item) {
        if ($item['stored_path'] === $path && (! $onlyStored || $item['accepted'])) {
            return $item;
        }
    }

    return null;
}

/** @return array<string, mixed> */
function previewUpload(): array
{
    $zip = uploadedZipPath();
    $batch = previewEngine()->ingest(new ZipDocumentSource($zip));

    return ['source' => 'zip'] + serializeBatch($batch);
}

/**
 * @param  callable(): array{0: IntakeEngine, 1: string}  $engine
 * @return array<string, mixed>
 */
function commitUpload(LoteStore $store, callable $engine): array
{
    $zip = uploadedZipPath();
    [$intake] = $engine();
    $batch = $intake->ingest(new ZipDocumentSource($zip));

    return commit($store, 'zip', $batch);
}

/**
 * @param  callable(): array{0: IntakeEngine, 1: string}  $engine
 * @return array<string, mixed>
 */
function commitBackoffice(LoteStore $store, callable $engine): array
{
    [$intake] = $engine();
    $batch = $intake->ingest(Fixtures::backofficeSource());

    return commit($store, 'backoffice', $batch);
}

/** @return array<string, mixed> */
function commit(LoteStore $store, string $source, BatchResult $batch): array
{
    $loteId = $store->recordBatch($source, $batch);

    return ['lote_id' => $loteId, 'source' => $source] + serializeBatch($batch);
}

function previewEngine(): IntakeEngine
{
    return new IntakeEngine(
        new MimeGuard(new FinfoMimeDetector),
        new FilenamePolicy(NamingConvention::default()),
        TypeResolver::default(),
        new InMemoryStorage,
        new DestinationPath('collateral'),
    );
}

/** @return array<string, mixed> */
function serializeBatch(BatchResult $batch): array
{
    return [
        'status' => $batch->status()->value,
        'total' => $batch->total(),
        'accepted' => count($batch->accepted()),
        'rejected' => count($batch->rejected()),
        'items' => array_map(serializeItem(...), $batch->items),
    ];
}

/** @return array<string, mixed> */
function serializeItem(ItemOutcome $item): array
{
    return [
        'filename' => $item->filename,
        'folder' => $item->folder,
        'accepted' => $item->accepted,
        'type' => $item->type?->value,
        'type_label' => $item->type?->label(),
        'contract' => $item->contract,
        'tax_id' => $item->taxId,
        'stored_path' => $item->storedPath,
        'reason' => $item->reason?->value,
        'reason_label' => $item->reason?->message(),
    ];
}

function uploadedZipPath(): string
{
    $file = $_FILES['arquivo'] ?? null;

    if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        fail(422, 'Envie um arquivo .zip no campo "arquivo".');
        exit;
    }

    return (string) $file['tmp_name'];
}

function sendSample(): void
{
    $bytes = Fixtures::sampleZip();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="colateral-exemplo.zip"');
    header('Content-Length: '.strlen($bytes));
    echo $bytes;
}

/** @param array<string, mixed> $payload */
function json(array $payload): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function fail(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
}
