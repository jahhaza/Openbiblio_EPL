<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/SearchLogRepository.php");

/******************************************************************************
 * SearchAnalyticsService
 *
 * Builds the Search Analytics Dashboard data and cleans up values before
 * they are logged. Pages and logSearch() call this class; this class calls
 * the repository. No HTML and no SQL here.
 ******************************************************************************
 */
class SearchAnalyticsService
{
    const PERIODS = array(7, 30, 90, 365);
    const DEFAULT_PERIOD = 30;
    const TOP_LIMIT = 10;

    const SOURCES = array('opac', 'staff');
    const TEXT_MAX_LENGTH = 255;
    const TYPE_MAX_LENGTH = 20;

    /** Search type names used by shared/biblio_search.php mapped to log values. */
    const TYPE_ALIASES = array('barcodeNmbr' => 'barcode');

    /** @var SearchLogRepository */
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new SearchLogRepository();
    }

    /**
     * Returns a valid period in days; unknown values fall back to the default.
     */
    public function normalizePeriod($days)
    {
        $days = (int) $days;
        return in_array($days, self::PERIODS, true) ? $days : self::DEFAULT_PERIOD;
    }

    /**
     * All dashboard data for one period.
     */
    public function dashboard($days)
    {
        $days = $this->normalizePeriod($days);
        $totals = $this->repository->totals($days);
        $totals['zero_rate'] = $totals['total'] > 0
            ? round(100 * $totals['zero_results'] / $totals['total'], 1)
            : 0.0;

        $perDay = $this->repository->countPerDay($days);
        $maxPerDay = 0;
        foreach ($perDay as $row) {
            $maxPerDay = max($maxPerDay, (int) $row['searches']);
        }

        return array(
            'days' => $days,
            'totals' => $totals,
            'top_terms' => $this->repository->topTerms($days, self::TOP_LIMIT),
            'zero_terms' => $this->repository->zeroResultTerms($days, self::TOP_LIMIT),
            'by_type' => $this->repository->countByType($days),
            'per_day' => $perDay,
            'max_per_day' => $maxPerDay,
        );
    }

    /**
     * Cleans the values and writes one log row.
     * @return bool false when the values are not worth logging (e.g. empty text)
     */
    public function record($searchText, $searchType, $source, $resultCount)
    {
        $text = $this->normalizeText($searchText);
        if ($text === '') {
            return false;
        }
        $type = (string) $searchType;
        if (isset(self::TYPE_ALIASES[$type])) {
            $type = self::TYPE_ALIASES[$type];
        }
        $type = substr($type === '' ? 'unknown' : $type, 0, self::TYPE_MAX_LENGTH);
        $source = in_array($source, self::SOURCES, true) ? $source : 'staff';
        $resultCount = max(0, (int) $resultCount);

        $this->repository->insert($text, $type, $source, $resultCount);
        return true;
    }

    /**
     * Lowercase, trimmed, single spaces, at most 255 characters.
     */
    public function normalizeText($searchText)
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $searchText));
        if (function_exists('mb_strtolower')) {
            $text = mb_strtolower($text, 'UTF-8');
            $text = mb_substr($text, 0, self::TEXT_MAX_LENGTH, 'UTF-8');
        } else {
            $text = strtolower($text);
            $text = substr($text, 0, self::TEXT_MAX_LENGTH);
        }
        return $text;
    }
}
