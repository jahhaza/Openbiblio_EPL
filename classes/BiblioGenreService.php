<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioGenreRepository.php");

/******************************************************************************
 * BiblioGenreService
 *
 * Business logic and validation for Genre Management and bibliography-genre
 * assignments. Returns locale keys from `bibliography_management` on errors.
 ******************************************************************************
 */
class BiblioGenreService
{
    const STATUSES = array('Y', 'N');
    const NAME_MAX_LENGTH = 100;
    const CODE_MAX_LENGTH = 40;
    const DESC_MAX_LENGTH = 1000;
    const SORT_MIN = -999;
    const SORT_MAX = 9999;

    /** @var BiblioGenreRepository */
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new BiblioGenreRepository();
    }

    public function isSchemaReady()
    {
        return $this->repository->isSchemaReady();
    }

    public function isValidStatus($status)
    {
        return in_array($status, self::STATUSES, true);
    }

    public function listGenres($status = null)
    {
        if ($status !== null && !$this->isValidStatus($status)) {
            $status = null;
        }
        return $this->repository->findAll($status, false);
    }

    /**
     * Returns genres suitable for selection on the bibliography add/edit form:
     * all active genres plus any inactive genres already linked to the record.
     */
    public function listSelectableGenres(array $selectedGenreIds = array())
    {
        if (!$this->isSchemaReady()) {
            return array();
        }
        $all = $this->repository->findAll(null, false);
        $selectedLookup = array_flip(array_map('intval', $selectedGenreIds));
        $result = array();
        foreach ($all as $genre) {
            if ($genre['active_flg'] === 'Y' || isset($selectedLookup[(int) $genre['genre_id']])) {
                $result[] = $genre;
            }
        }
        return $result;
    }

    /**
     * Active genres with OPAC book counts for OPAC browsing.
     */
    public function listActiveForOpac()
    {
        if (!$this->isSchemaReady()) {
            return array();
        }
        return $this->repository->findAll('Y', true);
    }

    public function statusCounts()
    {
        return $this->repository->countByStatus();
    }

    public function getGenre($genreId)
    {
        return $this->repository->findById($genreId);
    }

    public function getGenreByCode($code)
    {
        if (!$this->isSchemaReady()) {
            return null;
        }
        return $this->repository->findByCode($code);
    }

    public function getBibliosInGenre($genreId, $onlyOpac = false)
    {
        return $this->repository->findBibliosByGenre($genreId, $onlyOpac);
    }

    public function getGenresForBiblio($bibid, $onlyActive = false)
    {
        return $this->repository->findGenresByBibid($bibid, $onlyActive);
    }

    public function getGenreIdsForBiblio($bibid)
    {
        return $this->repository->findGenreIdsByBibid($bibid);
    }

    public function syncBiblioGenres($bibid, array $genreIds)
    {
        $this->repository->syncBiblioGenres($bibid, $genreIds);
    }

    /**
     * Generates a URL-friendly slug from a display name.
     */
    public static function slugify($text)
    {
        $slug = strtolower(trim((string) $text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string) $slug, '-');
        if (strlen($slug) > self::CODE_MAX_LENGTH) {
            $slug = rtrim(substr($slug, 0, self::CODE_MAX_LENGTH), '-');
        }
        return $slug;
    }

    /**
     * Validates and creates a new genre.
     * @return array ['errors' => string[], 'genre_id' => int|null]
     */
    public function createGenre(array $input, $staffUserid)
    {
        list($clean, $errors) = $this->validateInput($input, null);
        if (count($errors) > 0) {
            return array('errors' => $errors, 'genre_id' => null);
        }
        $id = $this->repository->insert(
            $clean['code'],
            $clean['name'],
            $clean['description'],
            $clean['sort_order'],
            $clean['active_flg'],
            $staffUserid
        );
        return array('errors' => array(), 'genre_id' => $id);
    }

    /**
     * Validates and updates an existing genre.
     * @return string[] error locale keys
     */
    public function updateGenre($genreId, array $input, $staffUserid)
    {
        $existing = $this->repository->findById($genreId);
        if ($existing === null) {
            return array('genreErrNotFound');
        }
        list($clean, $errors) = $this->validateInput($input, (int) $genreId);
        if (count($errors) > 0) {
            return $errors;
        }
        $this->repository->update(
            $genreId,
            $clean['code'],
            $clean['name'],
            $clean['description'],
            $clean['sort_order'],
            $clean['active_flg'],
            $staffUserid
        );
        return array();
    }

    public function deleteGenre($genreId)
    {
        $existing = $this->repository->findById($genreId);
        if ($existing === null) {
            return array('genreErrNotFound');
        }
        $this->repository->delete($genreId);
        return array();
    }

    private function validateInput(array $input, $excludeGenreId)
    {
        $errors = array();
        $name = trim(isset($input['name']) ? (string) $input['name'] : '');
        $rawCode = trim(isset($input['code']) ? (string) $input['code'] : '');
        $code = $rawCode !== '' ? strtolower($rawCode) : self::slugify($name);
        $description = trim(isset($input['description']) ? (string) $input['description'] : '');
        $rawSort = trim(isset($input['sort_order']) ? (string) $input['sort_order'] : '0');
        $activeFlg = (isset($input['active_flg']) && $input['active_flg'] === 'Y') ? 'Y' : 'N';

        if ($name === '' || strlen($name) > self::NAME_MAX_LENGTH) {
            $errors[] = 'genreErrNameReq';
        }
        if ($code === '' || strlen($code) > self::CODE_MAX_LENGTH || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $code)) {
            $errors[] = 'genreErrCodeInvalid';
        }
        if (strlen($description) > self::DESC_MAX_LENGTH) {
            $errors[] = 'genreErrDescTooLong';
        }

        $sortOrder = 0;
        if ($rawSort === '') {
            $sortOrder = 0;
        } elseif (!preg_match('/^-?\d+$/', $rawSort)) {
            $errors[] = 'genreErrSortInvalid';
        } else {
            $sortOrder = (int) $rawSort;
            if ($sortOrder < self::SORT_MIN || $sortOrder > self::SORT_MAX) {
                $errors[] = 'genreErrSortInvalid';
            }
        }

        if (count($errors) === 0) {
            if ($this->repository->findByName($name, $excludeGenreId) !== null) {
                $errors[] = 'genreErrDuplicateName';
            }
            if ($this->repository->findByCode($code, $excludeGenreId) !== null) {
                $errors[] = 'genreErrDuplicateCode';
            }
        }

        $clean = array(
            'name' => $name,
            'code' => $code,
            'description' => $description === '' ? null : $description,
            'sort_order' => $sortOrder,
            'active_flg' => $activeFlg,
        );
        return array($clean, $errors);
    }
}
