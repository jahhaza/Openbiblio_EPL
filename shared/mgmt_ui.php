<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * Shared UI helpers for the Admin Management and Bibliography Management pages
 * (Book Requests, Genres, Recommendations, OPAC showcase).
 *
 * Keeps list pages visually consistent: same flash message, same status
 * filter bar, same AdminLTE (Bootstrap 4) status badges, same row striping.
 * All output is escaped with H().
 ******************************************************************************
 */

if (!function_exists('mgmtBadge')) {

    /**
     * Status-to-badge colour map used by every management module.
     * Keys are "<module>:<status>".
     */
    function mgmtBadgeVariant($module, $status)
    {
        static $variants = array(
            // Admin Management - Book Requests
            'book_request:new' => 'info',
            'book_request:ordered' => 'warning',
            'book_request:rejected' => 'danger',
            'book_request:fulfilled' => 'success',
            // Admin Management - Reviews
            'review:pending' => 'warning',
            'review:approved' => 'success',
            'review:rejected' => 'danger',
            // Admin Management - Feedback
            'feedback:open' => 'info',
            'feedback:handled' => 'success',
            'feedback_type:question' => 'primary',
            'feedback_type:experience' => 'info',
            'feedback_type:facility' => 'secondary',
            // Bibliography Management - Genres & Recommendations
            'genre:Y' => 'success',
            'genre:N' => 'secondary',
            'recommendation:Y' => 'success',
            'recommendation:N' => 'secondary',
            'top_rec:shown' => 'success',
            'top_rec:excluded' => 'danger',
            'top_rec:below_threshold' => 'secondary',
            'top_rec:opac_off' => 'warning',
            'top_rec:over_limit' => 'info',
            // Generic yes/no flags (e.g. OPAC visibility)
            'flag:Y' => 'success',
            'flag:N' => 'secondary',
        );
        $key = $module . ':' . $status;
        return isset($variants[$key]) ? $variants[$key] : 'secondary';
    }

    /**
     * Returns an AdminLTE badge.
     * @param string $text    label (escaped)
     * @param string $variant info | warning | danger | success | secondary | primary
     */
    function mgmtBadge($text, $variant = 'secondary')
    {
        if (!preg_match('/^[a-z]+$/', $variant)) {
            $variant = 'secondary';
        }
        return '<span class="badge badge-' . $variant . '" style="font-size: 85%;">' . H($text) . '</span>';
    }

    /**
     * Returns a badge for a module status, e.g. mgmtStatusBadge('book_request', 'new', 'New').
     */
    function mgmtStatusBadge($module, $status, $label)
    {
        return mgmtBadge($label, mgmtBadgeVariant($module, $status));
    }

    /**
     * Returns the flash message block (empty string when there is no message).
     */
    function mgmtFlash($message)
    {
        if ($message === null || $message === '') {
            return '';
        }
        return '<p><span class="error">' . H($message) . '</span></p>';
    }

    /**
     * Returns the "All (n) | Status A (n) | Status B (n)" filter bar.
     * @param string      $baseUrl  page URL without query string
     * @param string      $allLabel label for the "all" link
     * @param array       $counts   status => count
     * @param array       $labels   status => label
     * @param string|null $current  selected status or null for all
     */
    function mgmtFilterBar($baseUrl, $allLabel, array $counts, array $labels, $current)
    {
        $total = array_sum($counts);
        $parts = array();
        if ($current === null) {
            $parts[] = '<b>' . H($allLabel) . ' (' . H($total) . ')</b>';
        } else {
            $parts[] = '<a href="' . H($baseUrl) . '">' . H($allLabel) . ' (' . H($total) . ')</a>';
        }
        foreach ($labels as $status => $label) {
            $count = isset($counts[$status]) ? $counts[$status] : 0;
            if ($current === $status) {
                $parts[] = '<b>' . H($label) . ' (' . H($count) . ')</b>';
            } else {
                $parts[] = '<a href="' . H($baseUrl) . '?status=' . HURL($status) . '">'
                    . H($label) . ' (' . H($count) . ')</a>';
            }
        }
        return '<p>' . implode(' | ', $parts) . '</p>';
    }

    /**
     * Returns the next row class for striped legacy tables (primary <-> alt1).
     */
    function mgmtNextRowClass($rowClass)
    {
        return $rowClass === 'primary' ? 'alt1' : 'primary';
    }
}
