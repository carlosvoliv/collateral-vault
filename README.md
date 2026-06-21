# collateral-vault

A framework-agnostic PHP engine to **ingest, classify and organize securitization
collateral documents** (the *lastro* of a FIDC operation) from an uploaded archive —
by fund, date and contract.

Real-world collateral arrives as a ZIP of folders (one per contract or borrower),
each holding documents named by an ad-hoc convention. This library turns that mess
into a deterministic pipeline: parse the filename, classify the document, validate it
against the folder it lives in, and compute where it should be stored.

> Pure engine, zero framework. Layouts and taxonomies are **data**, not hard-coded
> branches — declare your fund's convention and the engine adapts.

## Status

Early. The deterministic core is in place:

- **`Naming`** — a policy-driven filename parser. A `NamingConvention` is an ordered
  list of `FilenamePattern`s (segment order + folder binding); `FilenamePolicy`
  compiles them to regexes and returns a structured `ParsedName` or a typed
  `NameRejection`.
- **`Document`** — `DocumentType` (the canonical taxonomy) and `TypeResolver`, which
  maps the messy type token from a filename onto a canonical type via ordered
  substring aliases (`RG`/`CNH`/`doc` → identity, …).
- **`Intake`** — `MimeGuard`, which refuses anything outside the accepted media
  types judged by bytes (magic number) via a `MimeDetector` port.
- **`Source`** — a `DocumentSource` port so the engine is agnostic to where bytes
  come from. Two paths feed the same classify/validate/store pipeline:
  - `Zip\ZipDocumentSource` — an operator uploads a ZIP (`ArchiveWalker`).
  - `Backoffice\BackofficeDocumentSource` — for contracts the backoffice already
    approved, documents are fetched automatically (`ApprovedContracts` +
    `DocumentFetcher` ports), no operator upload. Documents are named by the same
    convention, so nothing from the database is trusted as pre-classified.

- **`IntakeEngine`** — the pipeline. Pulls documents from any `DocumentSource` and
  runs each through the same gates (MIME → naming → type → destination path → store
  with a post-upload proof), collecting a per-item `ItemOutcome` with a typed
  `RejectionReason` into a reconciled `BatchResult` / `BatchStatus`. One bad
  document never sinks the batch. `StoragePort` is a port (`InMemoryStorage` ships
  for tests/demos); hosts implement it against real object storage.

A full-stack **[demo](demo/)** drives the engine from a real back-office-style
operation screen (Vue + facet-ui → thin PHP backend → MinIO over the S3 API):
triage KPIs, drag-drop ZIP import with a confirm-the-reading step, a backoffice
source, and a lifecycle drawer with grouped rejections. See [`demo/README.md`](demo/README.md).

## Example

```php
use Collateral\Document\TypeResolver;
use Collateral\Intake\{DestinationPath, FinfoMimeDetector, IntakeEngine, MimeGuard};
use Collateral\Naming\{FilenamePolicy, NamingConvention};
use Collateral\Source\Zip\ZipDocumentSource;

$engine = new IntakeEngine(
    new MimeGuard(new FinfoMimeDetector()),
    new FilenamePolicy(NamingConvention::default()),
    TypeResolver::default(),
    $storage,                       // your StoragePort (real object storage)
    new DestinationPath('vault'),
);

// Operator upload — or swap for a BackofficeDocumentSource (no upload step).
$batch = $engine->ingest(new ZipDocumentSource('/path/to/collateral.zip'));

$batch->status();                   // Completed | CompletedPartial | Rejected | Empty
foreach ($batch->rejected() as $item) {
    echo "{$item->filename}: {$item->reason->message()}\n";
}
```

## Development

```bash
composer install
composer test    # PHPUnit
composer lint    # Pint (dry-run)
```

## License

MIT
