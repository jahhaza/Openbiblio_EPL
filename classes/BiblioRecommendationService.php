<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioRecommendationRepository.php");

/******************************************************************************
 * BiblioRecommendationService
 *
 * Business rules for Top-Rated Library Recommendations (derived from approved
 * rows in `review`) and genre-based related books.
 ******************************************************************************
 */
class BiblioRecommendationService
{
    const MIN_RATING_LOW = 1.0;
    const MIN_RATING_HIGH = 5.0;
    const MIN_REVIEWS_LOW = 1;
    const MIN_REVIEWS_HIGH = 100;
    const MAX_ITEMS_LOW = 1;
    const MAX_ITEMS_HIGH = 50;

    /** @var BiblioRecommendationRepository */
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new BiblioRecommendationRepository();
    }

    public function isSchemaReady()
    {
        return $this->repository->isReviewSchemaReady();
    }

    public function getSettings()
    {
        return $this->repository->getSettings();
    }

    /**
     * Validates and updates recommendation thresholds.
     * @return string[] locale error keys (empty on success)
     */
    public function updateSettings(array $input, $staffUserid)
    {
        $errors = array();
        $rawMinRating = trim(isset($input['min_rating']) ? (string) $input['min_rating'] : '');
        $rawMinReviews = trim(isset($input['min_reviews']) ? (string) $input['min_reviews'] : '');
        $rawMaxItems = trim(isset($input['max_items']) ? (string) $input['max_items'] : '');

        if (!is_numeric($rawMinRating)
            || (float) $rawMinRating < self::MIN_RATING_LOW
            || (float) $rawMinRating > self::MIN_RATING_HIGH) {
            $errors[] = 'recErrMinRating';
        }
        if (!ctype_digit($rawMinReviews)
            || (int) $rawMinReviews < self::MIN_REVIEWS_LOW
            || (int) $rawMinReviews > self::MIN_REVIEWS_HIGH) {
            $errors[] = 'recErrMinReviews';
        }
        if (!ctype_digit($rawMaxItems)
            || (int) $rawMaxItems < self::MAX_ITEMS_LOW
            || (int) $rawMaxItems > self::MAX_ITEMS_HIGH) {
            $errors[] = 'recErrMaxItems';
        }
        if (count($errors) > 0) {
            return $errors;
        }

        $this->repository->saveSettings(
            (float) $rawMinRating,
            (int) $rawMinReviews,
            (int) $rawMaxItems,
            $staffUserid
        );
        return array();
    }

    public function toggleExclusion($bibid, $exclude, $staffUserid)
    {
        $bibid = (int) $bibid;
        if ($bibid <= 0) {
            return array('recErrBibNotFound');
        }
        $this->repository->setExcluded($bibid, (bool) $exclude, $staffUserid);
        return array();
    }

    /**
     * Returns top-rated books currently visible on OPAC, respecting settings
     * and staff exclusions.
     */
    public function listTopRatedForOpac($limitOverride = null)
    {
        $settings = $this->getSettings();
        $limit = $limitOverride !== null ? min((int) $limitOverride, $settings['max_items']) : $settings['max_items'];
        if ($limit < 1) {
            $limit = 1;
        }
        return $this->repository->findTopRatedForOpac(
            $settings['min_rating'],
            $settings['min_reviews'],
            $limit
        );
    }

    /**
     * Backward-compatible alias for OPAC callers.
     */
    public function listFeaturedForOpac($limit = null)
    {
        return $this->listTopRatedForOpac($limit);
    }

    /**
     * Lists all books with approved reviews plus computed recommendation status
     * for the staff Recommendation Management dashboard.
     *
     * Status values: 'shown' | 'excluded' | 'below_threshold' | 'opac_off' | 'over_limit'
     */
    public function listRatedForAdmin($statusFilter = null)
    {
        $settings = $this->getSettings();
        $rows = $this->repository->findAllRatedForAdmin();
        $shownCount = 0;
        $counts = array(
            'shown' => 0,
            'excluded' => 0,
            'below_threshold' => 0,
            'opac_off' => 0,
            'over_limit' => 0,
        );

        $enriched = array();
        foreach ($rows as $row) {
            $isExcluded = ((int) $row['is_excluded'] === 1);
            $avg = (float) $row['avg_rating'];
            $revCount = (int) $row['review_count'];

            if ($isExcluded) {
                $status = 'excluded';
            } elseif ($row['opac_flg'] !== 'Y') {
                $status = 'opac_off';
            } elseif ($avg < $settings['min_rating'] || $revCount < $settings['min_reviews']) {
                $status = 'below_threshold';
            } elseif ($shownCount >= $settings['max_items']) {
                $status = 'over_limit';
            } else {
                $status = 'shown';
                $shownCount++;
            }

            $counts[$status]++;
            $row['rec_status'] = $status;
            $row['opac_rank'] = ($status === 'shown') ? $shownCount : null;
            if ($statusFilter === null || $statusFilter === $status) {
                $enriched[] = $row;
            }
        }

        return array(
            'settings' => $settings,
            'counts' => $counts,
            'items' => $enriched,
        );
    }

    /**
     * Returns approved rating info for a bibliography, including whether it
     * currently qualifies as a Top-Rated Recommendation on OPAC.
     */
    public function getBookRecommendationStatus($bibid)
    {
        $summary = $this->repository->findRatingSummaryForBibid($bibid);
        if ($summary === null) {
            return null;
        }
        $settings = $this->getSettings();
        $summary['qualifies'] = (
            !$summary['is_excluded']
            && $summary['opac_flg'] === 'Y'
            && $summary['avg_rating'] >= $settings['min_rating']
            && $summary['review_count'] >= $settings['min_reviews']
        );
        return $summary;
    }

    public function listRelatedByGenres($bibid, $limit = 4)
    {
        return $this->repository->findRelatedByGenres($bibid, $limit);
    }
}
