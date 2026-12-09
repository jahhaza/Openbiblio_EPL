<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once(__DIR__ . "/StaffAccountRepository.php");

/******************************************************************************
 * StaffAccountService
 *
 * [RE-ENGINEERING | PERBAIKAN BUG 3 + SMELL 10]
 * SEBELUM : staff_del.php menghapus staf langsung dari ?UID= di URL, nama
 *           yang ditampilkan juga diambil dari URL.
 * SESUDAH : aturan di sini: staf harus ada dan staf tidak boleh menghapus
 *           akunnya sendiri yang sedang dipakai login.
 ******************************************************************************
 */
class StaffAccountService
{
    private $repository;

    public function __construct($repository = null)
    {
        $this->repository = $repository !== null ? $repository : new StaffAccountRepository();
    }

    public function find($userid)
    {
        return $this->repository->find($userid);
    }

    /**
     * @return array array('errors' => array(kunci pesan), 'staff' => array|null)
     */
    public function deleteStaff($userid, $currentUserid)
    {
        if (!is_int($userid) || $userid <= 0) {
            return array('errors' => array('adminStaff_delErrNotFound'), 'staff' => null);
        }
        $staff = $this->repository->find($userid);
        if ($staff === null) {
            return array('errors' => array('adminStaff_delErrNotFound'), 'staff' => null);
        }
        if ((int) $currentUserid === $userid) {
            return array('errors' => array('adminStaff_delErrSelf'), 'staff' => $staff);
        }
        $this->repository->delete($userid);
        return array('errors' => array(), 'staff' => $staff);
    }
}
