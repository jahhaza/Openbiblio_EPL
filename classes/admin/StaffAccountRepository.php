<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once(__DIR__ . "/AdminDb.php");

/******************************************************************************
 * StaffAccountRepository
 *
 * [RE-ENGINEERING | PERBAIKAN BUG 3 + SMELL 10 & 12]
 * Query akun staf untuk halaman hapus staf, memakai prepared statement.
 ******************************************************************************
 */
class StaffAccountRepository
{
    public function find($userid)
    {
        return AdminDb::fetchOne(
            "SELECT userid, username, first_name, last_name FROM staff WHERE userid = ?",
            array((int) $userid)
        );
    }

    public function delete($userid)
    {
        return AdminDb::execute("DELETE FROM staff WHERE userid = ?", array((int) $userid)) > 0;
    }
}
