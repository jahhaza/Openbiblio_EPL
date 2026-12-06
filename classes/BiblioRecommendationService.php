<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioRecommendationRepository.php");

/******************************************************************************
 * BiblioRecommendationService
 *
 * Business logic and validation for curated OPAC recommendations and
 * genre-based book recommendations.
 ******************************************************************************
 */
class BiblioRecommendationService
{
    const STATUSES = array('Y', 'N');
    const BADGE_MAX_LENGTH = 60;
    const NOTE_MAX_LENGTH = 1000;
    const SORT_MIN = -999;
    const SORT_MAX = 9999;

    /** @var BiblioRecommendationRepository */
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new BiblioRecommendationRepository();
    }

    public function isSchemaReady()
    {
        return $this->repository->isSchemaReady();
    }

    public function isValidStatus($status)
    {
        return in_array($status, self::STATUSES, true);
    }

    public function listRecommendations($status = null)
    {
        if ($status !== null && !$this->isValidStatus($status)) {
            $status = null;
        }
        return $this->repository->findAll($status);
    }

    public function statusCounts()
    {
        return $this->repository->countByStatus();
    }

    public function getRecommendation($recommendationId)
    {
        return $this->repository->findById($recommendationId);
    }

    public function getRecommendationByBibid($bibid)
    {
        return $this->repository->findByBibid($bibid);
    }

    public function getActiveRecommendationForOpac($bibid)
    {
        return $this->repository->findActiveByBibidForOpac($bibid);
    }

    public function getBiblioSummary($bibid)
    {
        return $this->repository->findBiblioSummary($bibid);
    }

    public function searchCatalog($query = '')
    {
        return $this->repository->searchCatalog($query);
    }

    public function listFeaturedForOpac($limit = 20)
    {
        return $this->repository->findActiveForOpac($limit);
    }

    public function listRelatedByGenres($bibid, $limit = 4)
    {
        return $this->repository->findRelatedByGenres($bibid, $limit);
    }

    /**
     * Validates and creates a curated recommendation.
     * @return array ['errors' => string[], 'recommendation_id' => int|null, 'title' => string]
     */
    public function createRecommendation(array $input, $staffUserid)
    {
        $bibid = isset($input['bibid']) && ctype_digit((string) $input['bibid']) ? (int) $input['bibid'] : 0;
        $bib = $bibid > 0 ? $this->repository->findBiblioSummary($bibid) : null;
        if ($bib === null) {
            return array('errors' => array('recErrBibNotFound'), 'recommendation_id' => null, 'title' => '');
        }
        if ($this->repository->findByBibid($bibid) !== null) {
            return array('errors' => array('recErrDuplicateBib'), 'recommendation_id' => null, 'title' => (string) $bib['title']);
        }

        list($clean, $errors) = $this->validateFields($input);
        if (count($errors) > 0) {
            return array('errors' => $errors, 'recommendation_id' => null, 'title' => (string) $bib['title']);
        }

        $id = $this->repository->insert(
            $bibid,
            $clean['badge_label'],
            $clean['staff_note'],
            $clean['sort_order'],
            $clean['active_flg'],
            $clean['start_dt'],
            $clean['end_dt'],
            $staffUserid
        );
        return array('errors' => array(), 'recommendation_id' => $id, 'title' => (string) $bib['title']);
    }

    /**
     * Validates and updates a curated recommendation.
     * @return string[] error locale keys
     */
    public function updateRecommendation($recommendationId, array $input, $staffUserid)
    {
        $existing = $this->repository->findById($recommendationId);
        if ($existing === null) {
            return array('recErrNotFound');
        }

        list($clean, $errors) = $this->validateFields($input);
        if (count($errors) > 0) {
            return $errors;
        }

        $this->repository->update(
            $recommendationId,
            $clean['badge_label'],
            $clean['staff_note'],
            $clean['sort_order'],
            $clean['active_flg'],
            $clean['start_dt'],
            $clean['end_dt'],
            $staffUserid
        );
        return array();
    }

    public function deleteRecommendation($recommendationId)
    {
        $existing = $this->repository->findById($recommendationId);
        if ($existing === null) {
            return array('recErrNotFound');
        }
        $this->repository->delete($recommendationId);
        return array();
    }

    private function validateFields(array $input)
    {
        $errors = array();
        $badge = trim(isset($input['badge_label']) ? (string) $input['badge_label'] : '');
        $note = trim(isset($input['staff_note']) ? (string) $input['staff_note'] : '');
        $rawSort = trim(isset($input['sort_order']) ? (string) $input['sort_order'] : '0');
        $startDt = trim(isset($input['start_dt']) ? (string) $input['start_dt'] : '');
        $endDt = trim(isset($input['end_dt']) ? (string) $input['end_dt'] : '');
        $activeFlg = (isset($input['active_flg']) && $input['active_flg'] === 'Y') ? 'Y' : 'N';

        if (strlen($badge) > self::BADGE_MAX_LENGTH) {
            $errors[] = 'recErrBadgeTooLong';
        }
        if (strlen($note) > self::NOTE_MAX_LENGTH) {
            $errors[] = 'recErrNoteTooLong';
        }

        $sortOrder = 0;
        if ($rawSort !== '') {
            if (!preg_match('/^-?\d+$/', $rawSort)) {
                $errors[] = 'recErrSortInvalid';
            } else {
                $sortOrder = (int) $rawSort;
                if ($sortOrder < self::SORT_MIN || $sortOrder > self::SORT_MAX) {
                    $errors[] = 'recErrSortInvalid';
                }
            }
        }

        $dateValid = true;
        if ($startDt !== '' && !self::isValidIsoDate($startDt)) {
            $dateValid = false;
        }
        if ($endDt !== '' && !self::isValidIsoDate($endDt)) {
            $dateValid = false;
        }
        if ($dateValid && $startDt !== '' && $endDt !== '' && $endDt < $startDt) {
            $dateValid = false;
        }
        if (!$dateValid) {
            $errors[] = 'recErrDateInvalid';
        }

        $clean = array(
            'badge_label' => $badge === '' ? null : $badge,
            'staff_note' => $note === '' ? null : $note,
            'sort_order' => $sortOrder,
            'active_flg' => $activeFlg,
            'start_dt' => $startDt === '' ? null : $startDt,
            'end_dt' => $endDt === '' ? null : $endDt,
        );
        return array($clean, $errors);
    }

    private static function isValidIsoDate($date)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
