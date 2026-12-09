<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once(__DIR__ . "/CollectionRepository.php");

/******************************************************************************
 * CollectionService
 *
 * [RE-ENGINEERING | SMELL 10]
 * SEBELUM : validasi, SQL, dan HTML koleksi bercampur di collections_edit.php;
 *           Dm::_validateFieldNumericAndPositiveOrZero() memakai variabel
 *           $mustBeGtErrorMsg yang tidak pernah ada (pesan error kosong).
 * SESUDAH : aturan validasi koleksi ada di sini; halaman hanya memanggil.
 ******************************************************************************
 */
class CollectionService
{
    const DESC_MAX_LENGTH = 40;

    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new CollectionRepository();
    }

    /**
     * @return array kunci field => pesan error (kosong berarti valid)
     */
    public function validate($description, $daysDueBack, $dailyLateFee)
    {
        $errors = array();
        if (trim($description) === '') {
            $errors['description'] = 'Description is required.';
        } elseif (strlen($description) > self::DESC_MAX_LENGTH) {
            $errors['description'] = 'Description is too long.';
        }
        if (!ctype_digit((string) $daysDueBack)) {
            $errors['daysDueBack'] = 'Days due back must be a whole number of zero or more.';
        }
        if (!is_numeric($dailyLateFee)) {
            $errors['dailyLateFee'] = 'Daily late fee must be numeric.';
        } elseif ((float) $dailyLateFee < 0) {
            $errors['dailyLateFee'] = 'Daily late fee can not be less than zero.';
        }
        return $errors;
    }

    /**
     * @return array kunci field => pesan error (kosong berarti tersimpan)
     */
    public function update($code, $description, $daysDueBack, $dailyLateFee)
    {
        $description = trim((string) $description);
        $daysDueBack = trim((string) $daysDueBack);
        $dailyLateFee = trim((string) $dailyLateFee);
        $errors = $this->validate($description, $daysDueBack, $dailyLateFee);
        if (!$this->repository->exists($code)) {
            $errors['code'] = 'Collection not found.';
        }
        if (count($errors) === 0) {
            $this->repository->update($code, $description, $daysDueBack, $dailyLateFee);
        }
        return $errors;
    }
}
