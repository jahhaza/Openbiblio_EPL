<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/BookRequestRepository.php");

/******************************************************************************
 * BookRequestService
 *
 * Business rules for handling book requests. Pages call this class;
 * this class calls the repository. No HTML and no SQL here.
 *
 * Status lifecycle:
 *   new     -> ordered | rejected
 *   ordered -> fulfilled | rejected
 *   rejected, fulfilled: final
 ******************************************************************************
 */
class BookRequestService
{
    const STATUSES = array('new', 'ordered', 'rejected', 'fulfilled');

    const TRANSITIONS = array(
        'new' => array('ordered', 'rejected'),
        'ordered' => array('fulfilled', 'rejected'),
        'rejected' => array(),
        'fulfilled' => array(),
    );

    const STAFF_NOTE_MAX_LENGTH = 2000;

    /** @var BookRequestRepository */
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new BookRequestRepository();
    }

    public function isValidStatus($status)
    {
        return in_array($status, self::STATUSES, true);
    }

    /**
     * Statuses a request may move to from its current status.
     */
    public function allowedNextStatuses($currentStatus)
    {
        return isset(self::TRANSITIONS[$currentStatus]) ? self::TRANSITIONS[$currentStatus] : array();
    }

    /**
     * @param string|null $status filter; invalid values are treated as "all"
     */
    public function listRequests($status = null)
    {
        if ($status !== null && !$this->isValidStatus($status)) {
            $status = null;
        }
        return $this->repository->findAll($status);
    }

    /**
     * @return array status => count, with every status present (0 if none)
     */
    public function statusCounts()
    {
        $counts = $this->repository->countByStatus();
        $result = array();
        foreach (self::STATUSES as $status) {
            $result[$status] = isset($counts[$status]) ? $counts[$status] : 0;
        }
        return $result;
    }

    public function getRequest($requestId)
    {
        return $this->repository->findById($requestId);
    }

    /**
     * Applies a status change and staff note.
     * @return array list of error keys (empty on success). Keys are locale
     *               keys from locale/<lang>/admin_book_request.php
     */
    public function changeStatus($requestId, $newStatus, $staffNote, $staffUserid)
    {
        $request = $this->repository->findById($requestId);
        if ($request === null) {
            return array('bookRequestErrNotFound');
        }

        $staffNote = trim((string) $staffNote);
        $errors = array();

        if ($newStatus !== $request['status']
            && !in_array($newStatus, $this->allowedNextStatuses($request['status']), true)) {
            $errors[] = 'bookRequestErrBadStatus';
        }
        if (strlen($staffNote) > self::STAFF_NOTE_MAX_LENGTH) {
            $errors[] = 'bookRequestErrNoteTooLong';
        }
        if (count($errors) > 0) {
            return $errors;
        }

        $this->repository->updateStatus(
            $requestId,
            $newStatus,
            $staffNote === '' ? null : $staffNote,
            $staffUserid
        );
        return array();
    }
}
