<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioDb.php");

/******************************************************************************
 * BiblioRecommendationRepository
 *
 * Data access layer for Rating-Based Recommendations:
 * - Reads approved ratings from `review` (owned by Admin Management)
 * - Stores thresholds in `recommendation_settings`
 * - Uses `biblio_recommendation` (`active_flg = 'N'`) to persist staff
 *   exclusions from the automatic top-rated list.
 ******************************************************************************
 */
class BiblioRecommendationRepository
{
    public function isReviewSchemaReady()
    {
        return BiblioDb::tableExists('review');
    }

    public function isSettingsSchemaReady()
    {
        return BiblioDb::tableExists('recommendation_settings');
    }

    public function isExclusionSchemaReady()
    {
        return BiblioDb::tableExists('biblio_recommendation');
    }

    /**
     * Reads recommendation threshold settings, with safe defaults if not yet migrated.
     */
    public function getSettings()
    {
        $defaults = array(
            'min_rating' => 3.50,
            'min_reviews' => 1,
            'max_items' => 10,
            'last_change_dt' => null,
            'last_change_username' => null,
        );
        if (!$this->isSettingsSchemaReady()) {
            return $defaults;
        }
        $row = BiblioDb::fetchOne(
            "SELECT rs.min_rating, rs.min_reviews, rs.max_items, rs.last_change_dt,"
            . " s.username AS last_change_username"
            . " FROM recommendation_settings rs"
            . " LEFT JOIN staff s ON s.userid = rs.last_change_userid"
            . " WHERE rs.setting_id = 1"
        );
        if ($row === null) {
            return $defaults;
        }
        return array(
            'min_rating' => (float) $row['min_rating'],
            'min_reviews' => (int) $row['min_reviews'],
            'max_items' => (int) $row['max_items'],
            'last_change_dt' => $row['last_change_dt'],
            'last_change_username' => $row['last_change_username'],
        );
    }

    public function saveSettings($minRating, $minReviews, $maxItems, $staffUserid)
    {
        $ratingStr = number_format((float) $minRating, 2, '.', '');
        return BiblioDb::execute(
            "INSERT INTO recommendation_settings"
            . " (setting_id, min_rating, min_reviews, max_items, last_change_dt, last_change_userid)"
            . " VALUES (1, ?, ?, ?, NOW(), ?)"
            . " ON DUPLICATE KEY UPDATE"
            . " min_rating = VALUES(min_rating),"
            . " min_reviews = VALUES(min_reviews),"
            . " max_items = VALUES(max_items),"
            . " last_change_dt = NOW(),"
            . " last_change_userid = VALUES(last_change_userid)",
            array($ratingStr, (int) $minReviews, (int) $maxItems, (int) $staffUserid)
        );
    }

    /**
     * Marks a bibliography as excluded from (or restored to) Top-Rated Recommendations.
     */
    public function setExcluded($bibid, $excluded, $staffUserid)
    {
        if (!$this->isExclusionSchemaReady()) {
            return 0;
        }
        $bibid = (int) $bibid;
        if ($excluded) {
            return BiblioDb::execute(
                "INSERT INTO biblio_recommendation"
                . " (bibid, badge_label, staff_note, sort_order, active_flg, create_dt, last_change_dt, last_change_userid)"
                . " VALUES (?, NULL, NULL, 0, 'N', NOW(), NOW(), ?)"
                . " ON DUPLICATE KEY UPDATE"
                . " active_flg = 'N', last_change_dt = NOW(), last_change_userid = VALUES(last_change_userid)",
                array($bibid, (int) $staffUserid)
            );
        }
        return BiblioDb::execute(
            "DELETE FROM biblio_recommendation WHERE bibid = ?",
            array($bibid)
        );
    }

    /**
     * Lists highest-rated OPAC-visible books qualifying under the configured thresholds.
     */
    public function findTopRatedForOpac($minRating, $minReviews, $limit)
    {
        if (!$this->isReviewSchemaReady()) {
            return array();
        }
        $exclJoin = "";
        $exclWhere = "";
        if ($this->isExclusionSchemaReady()) {
            $exclJoin = " LEFT JOIN biblio_recommendation ex ON ex.bibid = b.bibid AND ex.active_flg = 'N'";
            $exclWhere = " AND ex.recommendation_id IS NULL";
        }
        $minRatingStr = number_format((float) $minRating, 2, '.', '');

        $rows = BiblioDb::fetchAll(
            "SELECT b.bibid, b.title, b.title_remainder, b.author,"
            . " b.call_nmbr1, b.call_nmbr2, b.call_nmbr3,"
            . " ROUND(AVG(rv.rating), 2) AS avg_rating,"
            . " COUNT(DISTINCT rv.review_id) AS review_count,"
            . " (SELECT COUNT(*) FROM biblio_copy bc WHERE bc.bibid = b.bibid) AS total_copies,"
            . " (SELECT COUNT(*) FROM biblio_copy bc WHERE bc.bibid = b.bibid AND bc.status_cd = 'in') AS avail_copies"
            . " FROM review rv"
            . " JOIN biblio b ON b.bibid = rv.bibid"
            . $exclJoin
            . " WHERE rv.status = 'approved' AND b.opac_flg = 'Y'"
            . $exclWhere
            . " GROUP BY b.bibid"
            . " HAVING AVG(rv.rating) >= ? AND COUNT(DISTINCT rv.review_id) >= ?"
            . " ORDER BY avg_rating DESC, review_count DESC, b.title ASC"
            . " LIMIT ?",
            array($minRatingStr, (int) $minReviews, (int) $limit)
        );
        return $this->attachGenres($rows);
    }

    /**
     * Lists all books with at least 1 approved review for the staff management view.
     */
    public function findAllRatedForAdmin()
    {
        if (!$this->isReviewSchemaReady()) {
            return array();
        }
        $exclJoin = "";
        $exclSelect = ", 0 AS is_excluded";
        if ($this->isExclusionSchemaReady()) {
            $exclJoin = " LEFT JOIN biblio_recommendation ex ON ex.bibid = b.bibid AND ex.active_flg = 'N'";
            $exclSelect = ", IF(ex.recommendation_id IS NOT NULL, 1, 0) AS is_excluded";
        }

        $rows = BiblioDb::fetchAll(
            "SELECT b.bibid, b.title, b.title_remainder, b.author,"
            . " b.call_nmbr1, b.call_nmbr2, b.call_nmbr3, b.opac_flg,"
            . " ROUND(AVG(rv.rating), 2) AS avg_rating,"
            . " COUNT(DISTINCT rv.review_id) AS review_count"
            . $exclSelect
            . " FROM review rv"
            . " JOIN biblio b ON b.bibid = rv.bibid"
            . $exclJoin
            . " WHERE rv.status = 'approved'"
            . " GROUP BY b.bibid"
            . " ORDER BY avg_rating DESC, review_count DESC, b.title ASC"
        );
        return $this->attachGenres($rows);
    }

    /**
     * Returns approved rating summary and exclusion flag for a single bibliography.
     */
    public function findRatingSummaryForBibid($bibid)
    {
        if (!$this->isReviewSchemaReady()) {
            return null;
        }
        $exclJoin = "";
        $exclSelect = ", 0 AS is_excluded";
        if ($this->isExclusionSchemaReady()) {
            $exclJoin = " LEFT JOIN biblio_recommendation ex ON ex.bibid = b.bibid AND ex.active_flg = 'N'";
            $exclSelect = ", IF(ex.recommendation_id IS NOT NULL, 1, 0) AS is_excluded";
        }
        $row = BiblioDb::fetchOne(
            "SELECT b.bibid, b.opac_flg,"
            . " ROUND(AVG(rv.rating), 2) AS avg_rating,"
            . " COUNT(DISTINCT rv.review_id) AS review_count"
            . $exclSelect
            . " FROM biblio b"
            . " LEFT JOIN review rv ON rv.bibid = b.bibid AND rv.status = 'approved'"
            . $exclJoin
            . " WHERE b.bibid = ?"
            . " GROUP BY b.bibid",
            array((int) $bibid)
        );
        if ($row === null || (int) $row['review_count'] === 0) {
            return null;
        }
        $row['avg_rating'] = (float) $row['avg_rating'];
        $row['review_count'] = (int) $row['review_count'];
        $row['is_excluded'] = ((int) $row['is_excluded'] === 1);
        return $row;
    }

    /**
     * Finds related OPAC-visible books sharing active genres with $bibid,
     * prioritizing books with higher approved ratings.
     */
    public function findRelatedByGenres($bibid, $limit = 4)
    {
        if (!BiblioDb::tableExists('genre') || !BiblioDb::tableExists('biblio_genre')) {
            return array();
        }
        $revJoin = $this->isReviewSchemaReady()
            ? " LEFT JOIN review rv ON rv.bibid = b.bibid AND rv.status = 'approved'"
            : "";
        $revSelect = $this->isReviewSchemaReady()
            ? ", ROUND(AVG(rv.rating), 2) AS avg_rating, COUNT(DISTINCT rv.review_id) AS review_count"
            : ", NULL AS avg_rating, 0 AS review_count";
        $revOrder = $this->isReviewSchemaReady()
            ? "avg_rating DESC, review_count DESC, "
            : "";

        $rows = BiblioDb::fetchAll(
            "SELECT b.bibid, b.title, b.title_remainder, b.author,"
            . " COUNT(DISTINCT bg2.genre_id) AS shared_genres" . $revSelect
            . " FROM biblio_genre bg1"
            . " JOIN genre g ON g.genre_id = bg1.genre_id AND g.active_flg = 'Y'"
            . " JOIN biblio_genre bg2 ON bg2.genre_id = bg1.genre_id AND bg2.bibid <> bg1.bibid"
            . " JOIN biblio b ON b.bibid = bg2.bibid AND b.opac_flg = 'Y'"
            . $revJoin
            . " WHERE bg1.bibid = ?"
            . " GROUP BY b.bibid"
            . " ORDER BY shared_genres DESC, " . $revOrder . "b.title ASC"
            . " LIMIT ?",
            array((int) $bibid, (int) $limit)
        );
        return $this->attachGenres($rows);
    }

    private function attachGenres(array $rows)
    {
        if (count($rows) === 0 || !BiblioDb::tableExists('genre') || !BiblioDb::tableExists('biblio_genre')) {
            foreach ($rows as &$r) {
                $r['genres'] = array();
            }
            return $rows;
        }
        foreach ($rows as &$row) {
            $row['genres'] = BiblioDb::fetchAll(
                "SELECT g.genre_id, g.code, g.name"
                . " FROM biblio_genre bg"
                . " JOIN genre g ON g.genre_id = bg.genre_id"
                . " WHERE bg.bibid = ? AND g.active_flg = 'Y'"
                . " ORDER BY g.sort_order ASC, g.name ASC",
                array((int) $row['bibid'])
            );
        }
        return $rows;
    }
}
