<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/admin/FeedbackRepository.php");

/******************************************************************************
 * FeedbackService
 *
 * Business rules for the Admin Feedback Dashboard. Pages call this class;
 * this class calls the repository. No HTML and no SQL here.
 *
 * Rules:
 * - status: open -> handled (handled is final; the reply can still be edited)
 * - a "question" can only be marked handled when it has a staff reply,
 *   because the reply is the answer the member sees on the OPAC
 * - experience and facility feedback may be handled without a reply
 ******************************************************************************
 */
class FeedbackService
{
    const TYPES = array('question', 'experience', 'facility');
    const STATUSES = array('open', 'handled');
    const RATED_TYPES = array('experience', 'facility');
    const REPLY_MAX_LENGTH = 2000;

    /** @var FeedbackRepository */
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new FeedbackRepository();
    }

    public function isValidType($type)
    {
        return in_array($type, self::TYPES, true);
    }

    public function isValidStatus($status)
    {
        return in_array($status, self::STATUSES, true);
    }

    /**
     * Invalid filter values are treated as "all".
     */
    public function listFeedback($type = null, $status = null)
    {
        if ($type !== null && !$this->isValidType($type)) {
            $type = null;
        }
        if ($status !== null && !$this->isValidStatus($status)) {
            $status = null;
        }
        return $this->repository->findAll($type, $status);
    }

    /**
     * Dashboard summary with every type present.
     * @return array type => array('open', 'total', 'avg_rating', 'rated')
     */
    public function summary()
    {
        $raw = $this->repository->summaryByType();
        $result = array();
        foreach (self::TYPES as $type) {
            $result[$type] = isset($raw[$type])
                ? $raw[$type]
                : array('open' => 0, 'total' => 0, 'avg_rating' => null, 'rated' => 0);
        }
        return $result;
    }

    public function getFeedback($feedbackId)
    {
        return $this->repository->findById($feedbackId);
    }

    /**
     * Statuses the feedback may have after saving.
     */
    public function allowedStatuses($currentStatus)
    {
        return $currentStatus === 'open' ? array('open', 'handled') : array('handled');
    }

    /**
     * Saves the staff reply and (optionally) marks the feedback handled.
     * @return array list of error keys (empty on success). Keys are locale
     *               keys from locale/<lang>/admin_feedback.php
     */
    public function save($feedbackId, $newStatus, $staffReply, $staffUserid)
    {
        $feedback = $this->repository->findById($feedbackId);
        if ($feedback === null) {
            return array('feedbackErrNotFound');
        }

        $staffReply = trim((string) $staffReply);
        $errors = array();

        if (!in_array($newStatus, $this->allowedStatuses($feedback['status']), true)) {
            $errors[] = 'feedbackErrBadStatus';
        }
        if ($newStatus === 'handled' && $feedback['feedback_type'] === 'question' && $staffReply === '') {
            $errors[] = 'feedbackErrReplyRequired';
        }
        if (strlen($staffReply) > self::REPLY_MAX_LENGTH) {
            $errors[] = 'feedbackErrReplyTooLong';
        }
        if (count($errors) > 0) {
            return $errors;
        }

        $this->repository->update(
            $feedbackId,
            $newStatus,
            $staffReply === '' ? null : $staffReply,
            $staffUserid
        );
        return array();
    }
}
