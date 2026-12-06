<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/AdminDb.php");

/******************************************************************************
 * BookRequestRepository
 *
 * Data access for the book_request table (see docs/ADMIN_DATA_CONTRACT.md).
 * Only SQL lives here; business rules are in BookRequestService.
 ******************************************************************************
 */
class BookRequestRepository
{
    /**
     * Lists requests, newest first, optionally filtered by status.
     * @param string|null $status one of BookRequestService::STATUSES, or null for all
     * @return array rows as associative arrays
     */
    public function findAll($status = null, $limit = 50, $offset = 0)
    {
        $sql = "SELECT request_id, mbrid, requester_name, requester_email, title, author,"
            . " isbn, status, create_dt, last_change_dt"
            . " FROM book_request";
        $params = array();
        if ($status !== null) {
            $sql .= " WHERE status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY create_dt DESC, request_id DESC LIMIT ? OFFSET ?";
        $params[] = (int) $limit;
        $params[] = (int) $offset;
        return AdminDb::fetchAll($sql, $params);
    }

    /**
     * Counts requests per status.
     * @return array status => count (statuses without rows are missing)
     */
    public function countByStatus()
    {
        $rows = AdminDb::fetchAll(
            "SELECT status, COUNT(*) AS total FROM book_request GROUP BY status"
        );
        $counts = array();
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /**
     * Returns one request with all columns plus the username of the staff
     * member who last changed it, or null if it does not exist.
     */
    public function findById($requestId)
    {
        return AdminDb::fetchOne(
            "SELECT r.*, s.username AS last_change_username"
            . " FROM book_request r"
            . " LEFT JOIN staff s ON s.userid = r.last_change_userid"
            . " WHERE r.request_id = ?",
            array((int) $requestId)
        );
    }

    /**
     * Updates status and staff note.
     * @return int number of updated rows
     */
    public function updateStatus($requestId, $status, $staffNote, $staffUserid)
    {
        return AdminDb::execute(
            "UPDATE book_request"
            . " SET status = ?, staff_note = ?, last_change_dt = NOW(), last_change_userid = ?"
            . " WHERE request_id = ?",
            array($status, $staffNote, (int) $staffUserid, (int) $requestId)
        );
    }
}
