<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioDeleteRepository.php");

/******************************************************************************
 * BiblioDeleteService
 *
 * [RE-ENGINEERING | PERBAIKAN BUG 2 + SMELL 10]
 * SEBELUM : aturan "tidak boleh hapus jika masih ada eksemplar/reservasi"
 *           hanya dicek di halaman konfirmasi; biblio_del.php bisa dipanggil
 *           langsung lewat URL dan melewati aturan itu.
 * SESUDAH : aturan bisnis ada di Service, jadi selalu dicek sebelum hapus.
 ******************************************************************************
 */
class BiblioDeleteService
{
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new BiblioDeleteRepository();
    }

    /**
     * @return array array('errors' => array(kunci pesan), 'title' => string)
     */
    public function deleteBiblio($bibid)
    {
        if (!is_int($bibid) || $bibid <= 0) {
            return array('errors' => array('biblioDelErrNotFound'), 'title' => '');
        }
        $title = $this->repository->findTitle($bibid);
        if ($title === null) {
            return array('errors' => array('biblioDelErrNotFound'), 'title' => '');
        }
        if ($this->repository->countCopies($bibid) > 0 || $this->repository->countHolds($bibid) > 0) {
            return array('errors' => array('biblioDelErrHasCopies'), 'title' => $title);
        }
        $this->repository->delete($bibid);
        return array('errors' => array(), 'title' => $title);
    }
}
