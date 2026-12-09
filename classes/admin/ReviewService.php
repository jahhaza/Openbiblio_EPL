<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/ReviewRepository.php");

/******************************************************************************
 * ReviewService
 *
 * Business rules for moderating book reviews. Pages call this class;
 * this class calls the repository. No HTML and no SQL here.
 *
 * Moderation actions:
 *   approve: pending  -> approved, or rejected -> approved (reinstate)
 *   reject:  pending  -> rejected, or approved -> rejected (hide)
 * The OPAC shows only approved reviews.
 ******************************************************************************
 */
class ReviewService
{
    const STATUSES = array('pending', 'approved', 'rejected');

    const ACTIONS = array(
        'approve' => array('from' => array('pending', 'rejected'), 'to' => 'approved'),
        'reject' => array('from' => array('pending', 'approved'), 'to' => 'rejected'),
    );

    /** @var ReviewRepository */
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new ReviewRepository();
    }

    public function isValidStatus($status)
    {
        return in_array($status, self::STATUSES, true);
    }

    /**
     * Moderation actions available for a review in the given status.
     * @return array list of action names ('approve', 'reject')
     */
    public function availableActions($currentStatus)
    {
        $actions = array();
        foreach (self::ACTIONS as $action => $rule) {
            if (in_array($currentStatus, $rule['from'], true)) {
                $actions[] = $action;
            }
        }
        return $actions;
    }

    /**
     * @param string|null $status filter; invalid values are treated as "all"
     */
    public function listReviews($status = null)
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

    /**
     * Applies a moderation action.
     * @return array list of error keys (empty on success). Keys are locale
     *               keys from locale/<lang>/admin_review.php
     */
    public function moderate($reviewId, $action, $staffUserid)
    {
        if (!isset(self::ACTIONS[$action])) {
            return array('reviewErrBadAction');
        }
        $review = $this->repository->findById($reviewId);
        if ($review === null) {
            return array('reviewErrNotFound');
        }
        if (!in_array($review['status'], self::ACTIONS[$action]['from'], true)) {
            return array('reviewErrBadAction');
        }
        $this->repository->updateStatus($reviewId, self::ACTIONS[$action]['to'], $staffUserid);
        return array();
    }
}
