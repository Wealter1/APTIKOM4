<?php
/**
 * Pagination Helper
 */

declare(strict_types=1);

final class Paginator
{
    public static function build(int $total, int $page, int $perPage): array
    {
        $perPage = max(1, min(100, $perPage));
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($totalPages, $page));
        $offset = ($page - 1) * $perPage;

        return [
            'total'       => $total,
            'per_page'    => $perPage,
            'page'        => $page,
            'total_pages' => $totalPages,
            'offset'      => $offset,
            'has_prev'    => $page > 1,
            'has_next'    => $page < $totalPages,
        ];
    }
}
