<?php

function medbookAdminPaginationState($totalItems, $requestedPage, int $perPage = 10): array
{
    $totalItems = max(0, (int)$totalItems);
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    $page = is_numeric($requestedPage) ? (int)$requestedPage : 1;
    $page = min(max(1, $page), $totalPages);
    $offset = ($page - 1) * $perPage;

    return [
        'page' => $page,
        'per_page' => $perPage,
        'offset' => $offset,
        'total' => $totalItems,
        'total_pages' => $totalPages,
        'from' => $totalItems > 0 ? $offset + 1 : 0,
        'to' => min($totalItems, $offset + $perPage),
    ];
}

function medbookAdminPaginationLinks(array $pagination, array $queryParams, string $pageKey = 'page'): string
{
    if ($pagination['total_pages'] <= 1) {
        return '';
    }

    $queryParams = array_filter($queryParams, function ($value) {
        return $value !== null && $value !== '';
    });
    $makeLink = function (int $page) use ($queryParams, $pageKey): string {
        $query = $queryParams;
        $query[$pageKey] = $page;

        return '?' . htmlspecialchars(http_build_query($query), ENT_QUOTES, 'UTF-8');
    };

    $page = $pagination['page'];
    $lastPage = $pagination['total_pages'];
    $startPage = max(1, $page - 2);
    $endPage = min($lastPage, $page + 2);
    $html = '<nav class="admin-pagination" aria-label="Phân trang"><div class="admin-pagination-pages">';

    if ($page > 1) {
        $html .= '<a class="admin-pagination-link" href="' . $makeLink($page - 1) . '">Trước</a>';
    } else {
        $html .= '<span class="admin-pagination-link is-disabled" aria-disabled="true">Trước</span>';
    }

    for ($number = $startPage; $number <= $endPage; $number++) {
        if ($number === $page) {
            $html .= '<span class="admin-pagination-link is-current" aria-current="page">' . $number . '</span>';
        } else {
            $html .= '<a class="admin-pagination-link" href="' . $makeLink($number) . '" aria-label="Trang ' . $number . '">' . $number . '</a>';
        }
    }

    if ($page < $lastPage) {
        $html .= '<a class="admin-pagination-link" href="' . $makeLink($page + 1) . '">Sau</a>';
    } else {
        $html .= '<span class="admin-pagination-link is-disabled" aria-disabled="true">Sau</span>';
    }

    return $html . '</div><span class="admin-pagination-summary">Trang ' . $page . ' / ' . $lastPage . '</span></nav>';
}
