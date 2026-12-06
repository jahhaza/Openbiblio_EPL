<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioDb.php");

/******************************************************************************
 * BiblioRecommendationRepository
 *
 * Data access layer for `biblio_recommendation` and related catalog/genre
 * recommendation queries.
 ******************************************************************************
 */
class BiblioRecommendationRepository
{
    public function isSchemaReady()
    {
        return BiblioDb::tableExists('biblio_recommendation');
    }

    public function findAll($activeFlg = null)
    {
        $sql = "SELECT r.*, b.title, b.title_remainder, b.author,"
            . " b.call_nmbr1, b.call_nmbr2, b.call_nmbr3, b.opac_flg,"
            . " s.username AS last_change_username"
            . " FROM biblio_recommendation r"
            . " JOIN biblio b ON b.bibid = r.bibid"
            . " LEFT JOIN staff s ON s.userid = r.last_change_userid";
        $params = array();
        if ($activeFlg !== null) {
            $sql .= " WHERE r.active_flg = ?";
            $params[] = $activeFlg;
        }
        $sql .= " ORDER BY r.sort_order ASC, r.create_dt DESC, r.recommendation_id DESC";
        return BiblioDb::fetchAll($sql, $params);
    }

    public function countByStatus()
    {
        $rows = BiblioDb::fetchAll(
            "SELECT r.active_flg, COUNT(*) AS total"
            . " FROM biblio_recommendation r"
            . " JOIN biblio b ON b.bibid = r.bibid"
            . " GROUP BY r.active_flg"
        );
        $counts = array('Y' => 0, 'N' => 0);
        foreach ($rows as $row) {
            $counts[$row['active_flg']] = (int) $row['total'];
        }
        return $counts;
    }

    public function findById($recommendationId)
    {
        return BiblioDb::fetchOne(
            "SELECT r.*, b.title, b.title_remainder, b.author,"
            . " b.call_nmbr1, b.call_nmbr2, b.call_nmbr3, b.opac_flg,"
            . " s.username AS last_change_username"
            . " FROM biblio_recommendation r"
            . " JOIN biblio b ON b.bibid = r.bibid"
            . " LEFT JOIN staff s ON s.userid = r.last_change_userid"
            . " WHERE r.recommendation_id = ?",
            array((int) $recommendationId)
        );
    }

    public function findByBibid($bibid, $excludeRecommendationId = null)
    {
        if (!$this->isSchemaReady()) {
            return null;
        }
        $sql = "SELECT * FROM biblio_recommendation WHERE bibid = ?";
        $params = array((int) $bibid);
        if ($excludeRecommendationId !== null) {
            $sql .= " AND recommendation_id <> ?";
            $params[] = (int) $excludeRecommendationId;
        }
        return BiblioDb::fetchOne($sql, $params);
    }

    public function findActiveByBibidForOpac($bibid)
    {
        if (!$this->isSchemaReady()) {
            return null;
        }
        return BiblioDb::fetchOne(
            "SELECT r.*"
            . " FROM biblio_recommendation r"
            . " JOIN biblio b ON b.bibid = r.bibid"
            . " WHERE r.bibid = ? AND r.active_flg = 'Y' AND b.opac_flg = 'Y'"
            . " AND (r.start_dt IS NULL OR r.start_dt <= CURDATE())"
            . " AND (r.end_dt IS NULL OR r.end_dt >= CURDATE())",
            array((int) $bibid)
        );
    }

    public function findBiblioSummary($bibid)
    {
        return BiblioDb::fetchOne(
            "SELECT bibid, title, title_remainder, author, call_nmbr1, call_nmbr2, call_nmbr3, opac_flg"
            . " FROM biblio WHERE bibid = ?",
            array((int) $bibid)
        );
    }

    /**
     * Searches catalog records not yet in biblio_recommendation (or all with flag)
     * so staff can easily pick a book to recommend.
     */
    public function searchCatalog($query = '', $limit = 30)
    {
        $query = trim((string) $query);
        $sql = "SELECT b.bibid, b.title, b.title_remainder, b.author,"
            . " b.call_nmbr1, b.call_nmbr2, b.call_nmbr3, b.opac_flg,"
            . " r.recommendation_id AS existing_rec_id"
            . " FROM biblio b"
            . " LEFT JOIN biblio_recommendation r ON r.bibid = b.bibid";
        $params = array();
        if ($query !== '') {
            $like = '%' . $query . '%';
            $sql .= " WHERE (b.title LIKE ? OR b.author LIKE ? OR b.call_nmbr1 LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= " ORDER BY (r.recommendation_id IS NULL) DESC, b.title ASC LIMIT ?";
        $params[] = (int) $limit;
        return BiblioDb::fetchAll($sql, $params);
    }

    public function insert($bibid, $badgeLabel, $staffNote, $sortOrder, $activeFlg, $startDt, $endDt, $staffUserid)
    {
        return BiblioDb::insert(
            "INSERT INTO biblio_recommendation"
            . " (bibid, badge_label, staff_note, sort_order, active_flg, start_dt, end_dt, create_dt, last_change_dt, last_change_userid)"
            . " VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?)",
            array(
                (int) $bibid,
                $badgeLabel,
                $staffNote,
                (int) $sortOrder,
                $activeFlg,
                $startDt,
                $endDt,
                (int) $staffUserid
            )
        );
    }

    public function update($recommendationId, $badgeLabel, $staffNote, $sortOrder, $activeFlg, $startDt, $endDt, $staffUserid)
    {
        return BiblioDb::execute(
            "UPDATE biblio_recommendation"
            . " SET badge_label = ?, staff_note = ?, sort_order = ?, active_flg = ?,"
            . " start_dt = ?, end_dt = ?, last_change_dt = NOW(), last_change_userid = ?"
            . " WHERE recommendation_id = ?",
            array(
                $badgeLabel,
                $staffNote,
                (int) $sortOrder,
                $activeFlg,
                $startDt,
                $endDt,
                (int) $staffUserid,
                (int) $recommendationId
            )
        );
    }

    public function delete($recommendationId)
    {
        return BiblioDb::execute(
            "DELETE FROM biblio_recommendation WHERE recommendation_id = ?",
            array((int) $recommendationId)
        );
    }

    /**
     * Lists active curated recommendations currently visible in OPAC.
     */
    public function findActiveForOpac($limit = 20)
    {
        if (!$this->isSchemaReady()) {
            return array();
        }
        $rows = BiblioDb::fetchAll(
            "SELECT r.recommendation_id, r.bibid, r.badge_label, r.staff_note, r.sort_order,"
            . " b.title, b.title_remainder, b.author, b.call_nmbr1, b.call_nmbr2, b.call_nmbr3,"
            . " COUNT(bc.copyid) AS total_copies,"
            . " SUM(CASE WHEN bc.status_cd = 'in' THEN 1 ELSE 0 END) AS avail_copies"
            . " FROM biblio_recommendation r"
            . " JOIN biblio b ON b.bibid = r.bibid"
            . " LEFT JOIN biblio_copy bc ON bc.bibid = b.bibid"
            . " WHERE r.active_flg = 'Y' AND b.opac_flg = 'Y'"
            . " AND (r.start_dt IS NULL OR r.start_dt <= CURDATE())"
            . " AND (r.end_dt IS NULL OR r.end_dt >= CURDATE())"
            . " GROUP BY r.recommendation_id"
            . " ORDER BY r.sort_order ASC, r.create_dt DESC"
            . " LIMIT ?",
            array((int) $limit)
        );
        return $this->attachGenres($rows);
    }

    /**
     * Finds related OPAC-visible books sharing active genres with $bibid.
     */
    public function findRelatedByGenres($bibid, $limit = 4)
    {
        if (!BiblioDb::tableExists('genre') || !BiblioDb::tableExists('biblio_genre')) {
            return array();
        }
        $recJoin = $this->isSchemaReady()
            ? " LEFT JOIN biblio_recommendation r ON r.bibid = b.bibid AND r.active_flg = 'Y'"
            : "";
        $recSelect = $this->isSchemaReady()
            ? ", r.badge_label"
            : ", NULL AS badge_label";
        $recOrder = $this->isSchemaReady()
            ? "(r.recommendation_id IS NOT NULL) DESC, "
            : "";

        $rows = BiblioDb::fetchAll(
            "SELECT b.bibid, b.title, b.title_remainder, b.author,"
            . " COUNT(DISTINCT bg2.genre_id) AS shared_genres" . $recSelect
            . " FROM biblio_genre bg1"
            . " JOIN genre g ON g.genre_id = bg1.genre_id AND g.active_flg = 'Y'"
            . " JOIN biblio_genre bg2 ON bg2.genre_id = bg1.genre_id AND bg2.bibid <> bg1.bibid"
            . " JOIN biblio b ON b.bibid = bg2.bibid AND b.opac_flg = 'Y'"
            . $recJoin
            . " WHERE bg1.bibid = ?"
            . " GROUP BY b.bibid"
            . " ORDER BY shared_genres DESC, " . $recOrder . "b.title ASC"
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
