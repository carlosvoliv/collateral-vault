<?php

declare(strict_types=1);

namespace Collateral\Intake;

/**
 * An in-memory {@see StoragePort} for tests and demos — keeps stored objects in
 * an array. Production hosts implement the port against real object storage.
 */
final class InMemoryStorage implements StoragePort
{
    /** @var array<string, string> */
    private array $objects = [];

    public function put(string $path, string $contents): void
    {
        $this->objects[$path] = $contents;
    }

    public function exists(string $path): bool
    {
        return array_key_exists($path, $this->objects);
    }

    public function size(string $path): int
    {
        return isset($this->objects[$path]) ? strlen($this->objects[$path]) : 0;
    }

    public function delete(string $path): void
    {
        unset($this->objects[$path]);
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->objects;
    }
}
