<?php
class Pagination {
    public static function getParams($page, $limit, $maxLimit = 100) {
        $page = max(1, (int)$page);
        $limit = max(1, min((int)$limit, $maxLimit));
        $offset = ($page - 1) * $limit;
        return [
            'limit' => $limit,
            'offset' => $offset,
            'page' => $page
        ];
    }
    
    public static function getMeta($total, $limit, $page) {
        $totalPages = ceil($total / $limit);
        return [
            "total_items" => (int)$total,
            "total_pages" => (int)$totalPages,
            "current_page" => (int)$page,
            "items_per_page" => (int)$limit
        ];
    }
}
?>
