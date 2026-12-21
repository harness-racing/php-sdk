<?php

declare(strict_types=1);

namespace HarnessRacing;

use HarnessRacing\Http\HttpResponse;

/**
 * One answer from the API: its data, its meta, and what the headers say (request id, cache, limits).
 *
 * Use it like the data itself: `$r['name']`, `foreach ($r as $race)`, `count($r)`. For lists, {@see items()} walks every
 * page for you, following next_cursor.
 *
 * @implements \ArrayAccess<array-key, mixed>
 * @implements \IteratorAggregate<array-key, mixed>
 */
final class Response implements \ArrayAccess, \IteratorAggregate, \Countable, \JsonSerializable
{
    /**
     * @param mixed                                  $data
     * @param array<string, mixed>                   $meta
     * @param (\Closure(string): Response)|null      $next fetches the page after this one from a cursor
     */
    public function __construct(
        public readonly mixed $data,
        public readonly array $meta,
        public readonly HttpResponse $http,
        private readonly ?\Closure $next = null,
    ) {
    }

    /** The id of this request: quote it to support and it is found in seconds. */
    public function requestId(): ?string
    {
        return $this->http->header('x-request-id');
    }

    /** "hit" when the answer came from the API's shared cache, "build" when it was made for this call. */
    public function cache(): ?string
    {
        return $this->http->header('x-cache');
    }

    public function rateLimit(): RateLimit
    {
        return RateLimit::fromHeaders(fn(string $h) => $this->http->header($h));
    }

    public function nextCursor(): ?string
    {
        $c = $this->meta['next_cursor'] ?? null;
        return is_string($c) && $c !== '' ? $c : null;
    }

    public function hasMore(): bool
    {
        return $this->nextCursor() !== null && $this->next !== null;
    }

    /** The next page, or null on the last one. */
    public function nextPage(): ?self
    {
        $c = $this->nextCursor();
        return $c !== null && $this->next !== null ? ($this->next)($c) : null;
    }

    /**
     * Every page, this one first.
     *
     * @return \Generator<int, Response>
     */
    public function pages(): \Generator
    {
        $page = $this;
        while ($page !== null) {
            yield $page;
            $page = $page->nextPage();
        }
    }

    /**
     * Every item of every page, fetched as you go: memory stays flat however long the list.
     *
     * @param int|null $max stop after this many items
     *
     * @return \Generator<int, mixed>
     */
    public function items(?int $max = null): \Generator
    {
        $n = 0;
        foreach ($this->pages() as $page) {
            foreach ((array) $page->data as $item) {
                if ($max !== null && $n >= $max) {
                    return;
                }
                yield $n++ => $item;
            }
        }
    }

    /**
     * @return array<array-key, mixed> the data as a plain array
     */
    public function toArray(): array
    {
        return (array) $this->data;
    }

    public function offsetExists(mixed $offset): bool
    {
        return is_array($this->data) && array_key_exists($offset, $this->data);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return is_array($this->data) ? ($this->data[$offset] ?? null) : null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('An API response is read only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('An API response is read only.');
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator((array) $this->data);
    }

    public function count(): int
    {
        return is_array($this->data) ? count($this->data) : 0;
    }

    public function jsonSerialize(): array
    {
        return ['data' => $this->data, 'meta' => $this->meta];
    }
}
