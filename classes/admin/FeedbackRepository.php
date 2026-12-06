<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/AdminDb.php");

/******************************************************************************
 * FeedbackRepository
 *
 * Data access for the feedback table (see docs/ADMIN_DATA_CONTRACT.md).
 * Member name/e-mail come from the member table (JOIN).
 * Only SQL lives here; business rules are in FeedbackService.
 ******************************************************************************
 */
class FeedbackRepository
{
    /**
     * Lists feedback with member details, newest first.
     * @param string|null $type   feedback_type filter, or null for all
     * @param string|null $status status filter, or null for all
     */
    public function findAll($type = null, $status = null, $limit = 50, $offset = 0)
    {
        $sql = "SELECT f.feedback_id, f.feedback_type, f.mbrid, f.rating, f.message, f.status,"
            . " f.staff_reply, f.create_dt,"
            . " m.first_name, m.last_name, m.barcode_nmbr"
            . " FROM feedback f"
            . " LEFT JOIN member m ON m.mbrid = f.mbrid";
        $where = array();
        $params = array();
        if ($type !== null) {
            $where[] = "f.feedback_type = ?";
            $params[] = $type;
        }
        if ($status !== null) {
            $where[] = "f.status = ?";
            $params[] = $status;
        }
        if (count($where) > 0) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        $sql .= " ORDER BY f.create_dt DESC, f.feedback_id DESC LIMIT ? OFFSET ?";
        $params[] = (int) $limit;
        $params[] = (int) $offset;
        return AdminDb::fetchAll($sql, $params);
    }

    /**
     * Summary per feedback type: open count, total count, average rating.
     * @return array type => array('open' => int, 'total' => int, 'avg_rating' => float|null, 'rated' => int)
     */
    public function summaryByType()
    {
        $rows = AdminDb::fetchAll(
            "SELECT feedback_type,"
            . " SUM(status = 'open') AS open_count,"
            . " COUNT(*) AS total_count,"
            . " AVG(rating) AS avg_rating,"
            . " COUNT(rating) AS rated_count"
            . " FROM feedback GROUP BY feedback_type"
        );
        $summary = array();
        foreach ($rows as $row) {
            $summary[$row['feedback_type']] = array(
                'open' => (int) $row['open_count'],
                'total' => (int) $row['total_count'],
                'avg_rating' => $row['avg_rating'] === null ? null : (float) $row['avg_rating'],
                'rated' => (int) $row['rated_count'],
            );
        }
        return $summary;
    }

    /**
     * Returns one feedback row with member and last-change details, or null.
     */
    public function findById($feedbackId)
    {
        return AdminDb::fetchOne(
            "SELECT f.*, m.first_name, m.last_name, m.barcode_nmbr, m.email AS member_email,"
            . " s.username AS last_change_username"
            . " FROM feedback f"
            . " LEFT JOIN member m ON m.mbrid = f.mbrid"
            . " LEFT JOIN staff s ON s.userid = f.last_change_userid"
            . " WHERE f.feedback_id = ?",
            array((int) $feedbackId)
        );
    }

    /**
     * Saves the staff reply and status.
     * @return int number of updated rows
     */
    public function update($feedbackId, $status, $staffReply, $staffUserid)
    {
        return AdminDb::execute(
            "UPDATE feedback"
            . " SET status = ?, staff_reply = ?, last_change_dt = NOW(), last_change_userid = ?"
            . " WHERE feedback_id = ?",
            array($status, $staffReply, (int) $staffUserid, (int) $feedbackId)
        );
    }
}
