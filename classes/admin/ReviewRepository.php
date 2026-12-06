<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/AdminDb.php");

/******************************************************************************
 * ReviewRepository
 *
 * Data access for the review table (see docs/ADMIN_DATA_CONTRACT.md).
 * Book title/author come from biblio, reviewer name from member (JOIN).
 * Only SQL lives here; business rules are in ReviewService.
 ******************************************************************************
 */
class ReviewRepository
{
    /**
     * Lists reviews with book and member details, newest first.
     * @param string|null $status one of ReviewService::STATUSES, or null for all
     * @return array rows as associative arrays
     */
    public function findAll($status = null, $limit = 50, $offset = 0)
    {
        $sql = "SELECT r.review_id, r.bibid, r.mbrid, r.rating, r.review_text, r.status,"
            . " r.create_dt, r.last_change_dt,"
            . " b.title, b.author,"
            . " m.first_name, m.last_name, m.barcode_nmbr,"
            . " s.username AS last_change_username"
            . " FROM review r"
            . " LEFT JOIN biblio b ON b.bibid = r.bibid"
            . " LEFT JOIN member m ON m.mbrid = r.mbrid"
            . " LEFT JOIN staff s ON s.userid = r.last_change_userid";
        $params = array();
        if ($status !== null) {
            $sql .= " WHERE r.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY r.create_dt DESC, r.review_id DESC LIMIT ? OFFSET ?";
        $params[] = (int) $limit;
        $params[] = (int) $offset;
        return AdminDb::fetchAll($sql, $params);
    }

    /**
     * Counts reviews per status.
     * @return array status => count (statuses without rows are missing)
     */
    public function countByStatus()
    {
        $rows = AdminDb::fetchAll(
            "SELECT status, COUNT(*) AS total FROM review GROUP BY status"
        );
        $counts = array();
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /**
     * Returns one review row, or null if it does not exist.
     */
    public function findById($reviewId)
    {
        return AdminDb::fetchOne(
            "SELECT review_id, status FROM review WHERE review_id = ?",
            array((int) $reviewId)
        );
    }

    /**
     * Sets a new status.
     * @return int number of updated rows
     */
    public function updateStatus($reviewId, $status, $staffUserid)
    {
        return AdminDb::execute(
            "UPDATE review"
            . " SET status = ?, last_change_dt = NOW(), last_change_userid = ?"
            . " WHERE review_id = ?",
            array($status, (int) $staffUserid, (int) $reviewId)
        );
    }
}
