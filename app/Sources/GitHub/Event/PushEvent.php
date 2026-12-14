<?php

declare(strict_types=1);

namespace App\Sources\GitHub\Event;

use App\Normalizer;
use App\Sources\GitHub\Input;
use App\Sources\GitHub\Repository;
use App\Sources\Importable;

class PushEvent extends Input implements Importable
{
    public function __construct(
        public string $ref,
        public Repository $repository,
        /** @var array{id?: string}|null */
        public ?array $headCommit = null,
    ) {}

    public function isTag(): bool
    {
        return str_starts_with($this->ref, 'refs/tags/');
    }

    public function shortRef(): string
    {
        $parts = explode('/', $this->ref);

        return implode('/', array_slice($parts, 2));
    }

    public function zipUrl(): string
    {
        // fallback to full ref if head commit is not available
        $ref = $this->headCommit['id'] ?? $this->ref;

        return "{$this->repository->url}/zipball/$ref";
    }

    public function version(): string
    {
        if ($this->isTag()) {
            return $this->shortRef();
        }

        return Normalizer::devVersion($this->shortRef());
    }

    public function url(): string
    {
        return $this->repository->htmlUrl;
    }

    public function sourceUrl(): string
    {
        return $this->repository->htmlUrl;
    }

    public function id(): string
    {
        return (string) $this->repository->id;
    }

    public function reference(): string
    {
        // commit sha, so composer sees a new reference after every push; the ref name never changes
        return $this->headCommit['id'] ?? $this->shortRef();
    }
}
