<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/AdminDb.php");

/******************************************************************************
 * SearchLogRepository
 *
 * Data access for the search_log table (see docs/ADMIN_DATA_CONTRACT.md).
 * Writes come from logSearch() in functions/searchLogFuncs.php;
 * reads are aggregate queries for the Search Analytics Dashboard.
 * All read methods take $days = how many days back to look.
 ******************************************************************************
 */
class SearchLogRepository
{
    public function insert($searchText, $searchType, $source, $resultCount)
    {
        return AdminDb::execute(
            "INSERT INTO search_log (search_text, search_type, source, result_count, create_dt)"
            . " VALUES (?, ?, ?, ?, NOW())",
            array($searchText, $searchType, $source, (int) $resultCount)
        );
    }

    /**
     * Totals for the period.
     * @return array keys: total, opac, staff, zero_results, distinct_terms
     */
    public function totals($days)
    {
        $row = AdminDb::fetchOne(
            "SELECT COUNT(*) AS total,"
            . " SUM(source = 'opac') AS opac,"
            . " SUM(source = 'staff') AS staff,"
            . " SUM(result_count = 0) AS zero_results,"
            . " COUNT(DISTINCT search_text) AS distinct_terms"
            . " FROM search_log WHERE create_dt >= NOW() - INTERVAL ? DAY",
            array((int) $days)
        );
        $result = array();
        foreach (array('total', 'opac', 'staff', 'zero_results', 'distinct_terms') as $key) {
            $result[$key] = $row === null || $row[$key] === null ? 0 : (int) $row[$key];
        }
        return $result;
    }

    /**
     * Most searched terms.
     * @return array rows: search_text, searches, avg_results, last_dt
     */
    public function topTerms($days, $limit)
    {
        return AdminDb::fetchAll(
            "SELECT search_text, COUNT(*) AS searches, AVG(result_count) AS avg_results,"
            . " MAX(create_dt) AS last_dt"
            . " FROM search_log WHERE create_dt >= NOW() - INTERVAL ? DAY"
            . " GROUP BY search_text ORDER BY searches DESC, last_dt DESC LIMIT ?",
            array((int) $days, (int) $limit)
        );
    }

    /**
     * Terms whose searches found nothing - candidates for new acquisitions.
     * @return array rows: search_text, searches, last_dt
     */
    public function zeroResultTerms($days, $limit)
    {
        return AdminDb::fetchAll(
            "SELECT search_text, COUNT(*) AS searches, MAX(create_dt) AS last_dt"
            . " FROM search_log WHERE result_count = 0 AND create_dt >= NOW() - INTERVAL ? DAY"
            . " GROUP BY search_text ORDER BY searches DESC, last_dt DESC LIMIT ?",
            array((int) $days, (int) $limit)
        );
    }

    /**
     * Number of searches per search type.
     * @return array rows: search_type, searches
     */
    public function countByType($days)
    {
        return AdminDb::fetchAll(
            "SELECT search_type, COUNT(*) AS searches"
            . " FROM search_log WHERE create_dt >= NOW() - INTERVAL ? DAY"
            . " GROUP BY search_type ORDER BY searches DESC",
            array((int) $days)
        );
    }

    /**
     * Number of searches per calendar day (days without searches are missing).
     * @return array rows: day (Y-m-d), searches
     */
    public function countPerDay($days)
    {
        return AdminDb::fetchAll(
            "SELECT DATE(create_dt) AS day, COUNT(*) AS searches"
            . " FROM search_log WHERE create_dt >= NOW() - INTERVAL ? DAY"
            . " GROUP BY DATE(create_dt) ORDER BY day",
            array((int) $days)
        );
    }
}
