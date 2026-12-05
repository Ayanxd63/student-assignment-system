<?php
/**
 * ============================================================
 * pagination.php — Shared Pagination Utility
 * ============================================================
 * Project : Student Assignment Submission System
 * College : Government Degree College Totakan
 * ============================================================
 *
 * Functions:
 *  - get_page(int $default = 1) : int
 *      Read and sanitise ?page= from GET.
 *
 *  - paginate($pdo, $countSql, $dataSql, $params, $perPage, $page)
 *      Run a COUNT query and a paginated data query.
 *      Returns ['rows'=>[], 'total'=>0, 'totalPages'=>0, 'page'=>1]
 *
 *  - render_pagination(int $page, int $totalPages, array $getParams = []) : string
 *      Build Bootstrap 5 pagination HTML preserving filter params.
 */

if (!function_exists('get_page')) {

    /**
     * Read ?page= from GET and return a valid int ≥ 1.
     */
    function get_page(int $default = 1): int
    {
        $raw = $_GET['page'] ?? $default;
        $p   = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return ($p === false) ? 1 : (int)$p;
    }

    /**
     * Execute a COUNT query and a paginated data query.
     *
     * @param PDO    $pdo
     * @param string $countSql  SELECT COUNT(*) ... (same WHERE clause as $dataSql, no ORDER/LIMIT)
     * @param string $dataSql   Full SELECT with WHERE; LIMIT/OFFSET will be appended.
     * @param array  $params    Bound parameters (same for both queries)
     * @param int    $perPage   Records per page
     * @param int    $page      Current page (already validated)
     *
     * @return array  ['rows' => array, 'total' => int, 'totalPages' => int, 'page' => int]
     */
    function paginate(PDO $pdo, string $countSql, string $dataSql, array $params, int $perPage, int $page): array
    {
        $perPage = max(1, $perPage);

        // COUNT
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        // Clamp page to valid range
        $page   = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        // Data
        $dataStmt = $pdo->prepare($dataSql . " LIMIT :limit OFFSET :offset");
        // Bind named params first, then append numeric
        foreach ($params as $k => $v) {
            if (is_int($k)) {
                // positional — rebind after converting to named would be complex;
                // caller should use named params when using paginate()
                $dataStmt->bindValue($k + 1, $v);
            } else {
                $dataStmt->bindValue($k, $v);
            }
        }
        $dataStmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $dataStmt->execute();
        $rows = $dataStmt->fetchAll();

        return [
            'rows'       => $rows,
            'total'      => $total,
            'totalPages' => $totalPages,
            'page'       => $page,
        ];
    }

    /**
     * Render Bootstrap 5 pagination HTML.
     *
     * @param int   $page        Current page
     * @param int   $totalPages  Total pages
     * @param array $getParams   Current GET params (search, filters) to preserve in links
     *
     * @return string  HTML string ready to echo
     */
    function render_pagination(int $page, int $totalPages, array $getParams = []): string
    {
        if ($totalPages <= 1) {
            return '';
        }

        // Strip page from preserved params — we rebuild it per link
        unset($getParams['page']);

        $buildUrl = function (int $p) use ($getParams): string {
            $params = array_merge($getParams, ['page' => $p]);
            return '?' . http_build_query($params);
        };

        $html  = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm justify-content-center mb-0">';

        // Previous
        if ($page > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($page - 1)) . '">&laquo; Prev</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Prev</span></li>';
        }

        // Page numbers (show window of 5 around current)
        $windowStart = max(1, $page - 2);
        $windowEnd   = min($totalPages, $page + 2);

        if ($windowStart > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl(1)) . '">1</a></li>';
            if ($windowStart > 2) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
        }

        for ($i = $windowStart; $i <= $windowEnd; $i++) {
            if ($i === $page) {
                $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($i)) . '">' . $i . '</a></li>';
            }
        }

        if ($windowEnd < $totalPages) {
            if ($windowEnd < $totalPages - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($totalPages)) . '">' . $totalPages . '</a></li>';
        }

        // Next
        if ($page < $totalPages) {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($page + 1)) . '">Next &raquo;</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>';
        }

        $html .= '</ul></nav>';
        return $html;
    }
}
