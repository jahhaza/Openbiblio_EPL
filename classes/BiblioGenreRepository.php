<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioDb.php");

/******************************************************************************
 * BiblioGenreRepository
 *
 * Data access layer for `genre` and `biblio_genre` tables.
 ******************************************************************************
 */
class BiblioGenreRepository
{
    public function isSchemaReady()
    {
        return BiblioDb::tableExists('genre') && BiblioDb::tableExists('biblio_genre');
    }

    /**
     * Lists genres ordered by sort_order, name, with bibliography counts.
     * @param string|null $activeFlg 'Y', 'N', or null for all
     * @param bool        $onlyOpacCounts count only OPAC-visible bibliographies
     * @return array
     */
    public function findAll($activeFlg = null, $onlyOpacCounts = false)
    {
        $joinCond = "bg.genre_id = g.genre_id";
        $extraJoin = "";
        if ($onlyOpacCounts) {
            $extraJoin = " LEFT JOIN biblio b ON b.bibid = bg.bibid AND b.opac_flg = 'Y'";
            $countExpr = "COUNT(b.bibid)";
        } else {
            $countExpr = "COUNT(bg.bibid)";
        }

        $sql = "SELECT g.*, " . $countExpr . " AS biblio_count"
            . " FROM genre g"
            . " LEFT JOIN biblio_genre bg ON " . $joinCond
            . $extraJoin;
        $params = array();
        if ($activeFlg !== null) {
            $sql .= " WHERE g.active_flg = ?";
            $params[] = $activeFlg;
        }
        $sql .= " GROUP BY g.genre_id ORDER BY g.sort_order ASC, g.name ASC";
        return BiblioDb::fetchAll($sql, $params);
    }

    public function countByStatus()
    {
        $rows = BiblioDb::fetchAll(
            "SELECT active_flg, COUNT(*) AS total FROM genre GROUP BY active_flg"
        );
        $counts = array('Y' => 0, 'N' => 0);
        foreach ($rows as $row) {
            $counts[$row['active_flg']] = (int) $row['total'];
        }
        return $counts;
    }

    public function findById($genreId)
    {
        return BiblioDb::fetchOne(
            "SELECT g.*, COUNT(bg.bibid) AS biblio_count"
            . " FROM genre g"
            . " LEFT JOIN biblio_genre bg ON bg.genre_id = g.genre_id"
            . " WHERE g.genre_id = ?"
            . " GROUP BY g.genre_id",
            array((int) $genreId)
        );
    }

    public function findByCode($code, $excludeGenreId = null)
    {
        $sql = "SELECT * FROM genre WHERE code = ?";
        $params = array((string) $code);
        if ($excludeGenreId !== null) {
            $sql .= " AND genre_id <> ?";
            $params[] = (int) $excludeGenreId;
        }
        return BiblioDb::fetchOne($sql, $params);
    }

    public function findByName($name, $excludeGenreId = null)
    {
        $sql = "SELECT * FROM genre WHERE LOWER(name) = LOWER(?)";
        $params = array((string) $name);
        if ($excludeGenreId !== null) {
            $sql .= " AND genre_id <> ?";
            $params[] = (int) $excludeGenreId;
        }
        return BiblioDb::fetchOne($sql, $params);
    }

    public function insert($code, $name, $description, $sortOrder, $activeFlg, $staffUserid)
    {
        return BiblioDb::insert(
            "INSERT INTO genre (code, name, description, sort_order, active_flg, create_dt, last_change_dt, last_change_userid)"
            . " VALUES (?, ?, ?, ?, ?, NOW(), NOW(), ?)",
            array($code, $name, $description, (int) $sortOrder, $activeFlg, (int) $staffUserid)
        );
    }

    public function update($genreId, $code, $name, $description, $sortOrder, $activeFlg, $staffUserid)
    {
        return BiblioDb::execute(
            "UPDATE genre"
            . " SET code = ?, name = ?, description = ?, sort_order = ?, active_flg = ?,"
            . " last_change_dt = NOW(), last_change_userid = ?"
            . " WHERE genre_id = ?",
            array($code, $name, $description, (int) $sortOrder, $activeFlg, (int) $staffUserid, (int) $genreId)
        );
    }

    public function delete($genreId)
    {
        BiblioDb::execute("DELETE FROM biblio_genre WHERE genre_id = ?", array((int) $genreId));
        return BiblioDb::execute("DELETE FROM genre WHERE genre_id = ?", array((int) $genreId));
    }

    /**
     * Returns assigned genre IDs for a bibliography.
     * @param int $bibid
     * @return int[]
     */
    public function findGenreIdsByBibid($bibid)
    {
        if (!$this->isSchemaReady()) {
            return array();
        }
        $rows = BiblioDb::fetchAll(
            "SELECT g.genre_id FROM biblio_genre bg"
            . " JOIN genre g ON g.genre_id = bg.genre_id"
            . " WHERE bg.bibid = ?"
            . " ORDER BY g.sort_order ASC, g.name ASC",
            array((int) $bibid)
        );
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['genre_id'];
        }
        return $ids;
    }

    /**
     * Returns full genre rows assigned to a bibliography.
     * @param int  $bibid
     * @param bool $onlyActive
     * @return array
     */
    public function findGenresByBibid($bibid, $onlyActive = false)
    {
        if (!$this->isSchemaReady()) {
            return array();
        }
        $sql = "SELECT g.* FROM biblio_genre bg"
            . " JOIN genre g ON g.genre_id = bg.genre_id"
            . " WHERE bg.bibid = ?";
        $params = array((int) $bibid);
        if ($onlyActive) {
            $sql .= " AND g.active_flg = 'Y'";
        }
        $sql .= " ORDER BY g.sort_order ASC, g.name ASC";
        return BiblioDb::fetchAll($sql, $params);
    }

    /**
     * Replaces the set of genres linked to a bibliography.
     * @param int   $bibid
     * @param array $genreIds
     */
    public function syncBiblioGenres($bibid, array $genreIds)
    {
        if (!$this->isSchemaReady()) {
            return;
        }
        $bibid = (int) $bibid;
        BiblioDb::execute("DELETE FROM biblio_genre WHERE bibid = ?", array($bibid));

        $cleanIds = array();
        foreach ($genreIds as $id) {
            $intId = (int) $id;
            if ($intId > 0) {
                $cleanIds[$intId] = $intId;
            }
        }
        foreach ($cleanIds as $gid) {
            $exists = BiblioDb::fetchOne("SELECT genre_id FROM genre WHERE genre_id = ?", array($gid));
            if ($exists !== null) {
                BiblioDb::execute(
                    "INSERT IGNORE INTO biblio_genre (bibid, genre_id, create_dt) VALUES (?, ?, NOW())",
                    array($bibid, $gid)
                );
            }
        }
    }

    public function deleteByBibid($bibid)
    {
        if (BiblioDb::tableExists('biblio_genre')) {
            BiblioDb::execute("DELETE FROM biblio_genre WHERE bibid = ?", array((int) $bibid));
        }
    }

    /**
     * Lists bibliographies assigned to a given genre.
     * @param int  $genreId
     * @param bool $onlyOpac
     * @param int  $limit
     * @return array
     */
    public function findBibliosByGenre($genreId, $onlyOpac = false, $limit = 100)
    {
        $sql = "SELECT b.bibid, b.title, b.title_remainder, b.author,"
            . " b.call_nmbr1, b.call_nmbr2, b.call_nmbr3, b.opac_flg,"
            . " COUNT(bc.copyid) AS total_copies,"
            . " SUM(CASE WHEN bc.status_cd = 'in' THEN 1 ELSE 0 END) AS avail_copies"
            . " FROM biblio_genre bg"
            . " JOIN biblio b ON b.bibid = bg.bibid"
            . " LEFT JOIN biblio_copy bc ON bc.bibid = b.bibid"
            . " WHERE bg.genre_id = ?";
        $params = array((int) $genreId);
        if ($onlyOpac) {
            $sql .= " AND b.opac_flg = 'Y'";
        }
        $sql .= " GROUP BY b.bibid ORDER BY b.title ASC LIMIT ?";
        $params[] = (int) $limit;
        return BiblioDb::fetchAll($sql, $params);
    }
}
