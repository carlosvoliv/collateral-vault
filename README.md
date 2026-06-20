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

Next: MIME magic-number guard, the archive walker, a `StoragePort` with post-upload
proof, and batch reconciliation.

## Example

```php
use Collateral\Naming\{FilenamePolicy, NamingConvention};
use Collateral\Document\TypeResolver;

$policy = new FilenamePolicy(NamingConvention::default());
$result = $policy->parse('123.456.789-00_comprovante de residencia_000123.pdf', folder: '000123');

if ($result->isValid()) {
    $name = $result->name;                       // ParsedName
    $type = TypeResolver::default()->resolve($name->rawType); // DocumentType::ComprovanteResidencia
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
