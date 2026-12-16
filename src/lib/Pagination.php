<?php
declare(strict_types=1);

namespace App\Lib;

final class Pagination
{
    private function __construct(
        private readonly int $page,
        private readonly int $perPage,
        private readonly int $total,
        private readonly int $lastPage
    ) {
    }

    public static function fromRequest(array $query, int $total, int $defaultPerPage = 25, int $maxPerPage = 100): self
    {
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['per_page'] ?? $defaultPerPage);
        $perPage = max(1, min($maxPerPage, $perPage ?: $defaultPerPage));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        return new self($page, $perPage, $total, $lastPage);
    }

    public function page(): int
    {
        return $this->page;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function lastPage(): int
    {
        return $this->lastPage;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function limit(): int
    {
        return $this->perPage;
    }

    public function hasPrev(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->lastPage;
    }

    public function links(string $baseQuery = ''): string
    {
        if ($this->lastPage <= 1) {
            return '';
        }
        $parts = [];
        if ($baseQuery !== '') {
            parse_str($baseQuery, $parts);
        }
        $links = [];
        for ($page = max(1, $this->page - 2); $page <= min($this->lastPage, $this->page + 2); $page++) {
            $query = $parts;
            $query['page'] = $page;
            $url = ($page === 1 ? '' : '?' . http_build_query($query));
            $links[] = '<a class="page-link' . ($page === $this->page ? ' active' : '') . '" href="' . e($url) . '">' . $page . '</a>';
        }
        return '<nav class="pagination" aria-label="Halaman">' . implode(' ', $links) . '</nav>';
    }
}
