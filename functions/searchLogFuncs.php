<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * Search logging for the Admin Management Search Analytics Dashboard.
 *
 * Interface agreed in docs/ADMIN_DATA_CONTRACT.md:
 *   logSearch($searchText, $searchType, $source, $resultCount)
 *
 * Call it once per new search, after the result count is known.
 * It never throws and never stops the search: if logging fails,
 * the error only goes to the PHP error log.
 ******************************************************************************
 */

require_once("../classes/admin/SearchAnalyticsService.php");

/**
 * @param string $searchText  text the user typed
 * @param string $searchType  title / author / subject / keyword / callno / all / barcodeNmbr
 * @param string $source      'opac' or 'staff'
 * @param int    $resultCount number of results found
 * @return void
 */
function logSearch($searchText, $searchType, $source, $resultCount)
{
    try {
        (new SearchAnalyticsService())->record($searchText, $searchType, $source, $resultCount);
    } catch (Throwable $e) {
        error_log("logSearch: " . $e->getMessage());
    }
}
