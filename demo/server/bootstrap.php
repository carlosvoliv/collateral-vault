<?php

declare(strict_types=1);

use Aws\S3\S3Client;
use Collateral\Document\TypeResolver;
use Collateral\Intake\DestinationPath;
use Collateral\Intake\FinfoMimeDetector;
use Collateral\Intake\IntakeEngine;
use Collateral\Intake\MimeGuard;
use Collateral\Intake\StoragePort;
use Collateral\Naming\FilenamePolicy;
use Collateral\Naming\NamingConvention;
use Demo\Storage\FilesystemStorage;
use Demo\Storage\S3Storage;
use Demo\Store\LoteStore;

require __DIR__.'/vendor/autoload.php';

$dataDir = __DIR__.'/.data';
if (! is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$pdo = new PDO('sqlite:'.$dataDir.'/demo.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/**
 * Pick the storage backend once: MinIO (S3) when reachable, else a local
 * directory. The chosen mode is reported to the UI. Both the storage probe and
 * the engine are memoized so the network probe only happens on demand.
 *
 * @var array{0: StoragePort, 1: string}|null $storageBuilt
 * @var array{0: IntakeEngine, 1: string}|null $engineBuilt
 */
$storageBuilt = null;
$engineBuilt = null;

$storage = static function () use ($dataDir, &$storageBuilt): array {
    return $storageBuilt ??= makeStorage($dataDir);
};

$makeEngine = static function () use ($storage, &$engineBuilt): array {
    if ($engineBuilt !== null) {
        return $engineBuilt;
    }

    [$store, $mode] = $storage();

    $engine = new IntakeEngine(
        new MimeGuard(new FinfoMimeDetector),
        new FilenamePolicy(NamingConvention::default()),
        TypeResolver::default(),
        $store,
        new DestinationPath('collateral'),
    );

    return $engineBuilt = [$engine, $mode];
};

/**
 * @return array{0: StoragePort, 1: string}
 */
function makeStorage(string $dataDir): array
{
    $local = new FilesystemStorage($dataDir.'/objects');

    if (getenv('CV_STORAGE') === 'local') {
        return [$local, 'local'];
    }

    $endpoint = getenv('CV_S3_ENDPOINT') ?: 'http://127.0.0.1:9000';
    $bucket = getenv('CV_S3_BUCKET') ?: 'collateral-vault';

    try {
        $client = new S3Client([
            'version' => 'latest',
            'region' => getenv('CV_S3_REGION') ?: 'us-east-1',
            'endpoint' => $endpoint,
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => getenv('CV_S3_KEY') ?: 'minioadmin',
                'secret' => getenv('CV_S3_SECRET') ?: 'minioadmin',
            ],
            'http' => ['connect_timeout' => 1, 'timeout' => 3],
        ]);

        if (! $client->doesBucketExist($bucket)) {
            $client->createBucket(['Bucket' => $bucket]);
        }

        return [new S3Storage($client, $bucket), 'minio'];
    } catch (Throwable) {
        return [$local, 'local'];
    }
}

return [
    'store' => new LoteStore($pdo),
    'engine' => $makeEngine,
    'storage' => $storage,
];
