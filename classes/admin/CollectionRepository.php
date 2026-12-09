<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once(__DIR__ . "/AdminDb.php");

/******************************************************************************
 * CollectionRepository
 *
 * [RE-ENGINEERING | SMELL 10 & 12]
 * SEBELUM : collections_edit.php memanggil DmQuery::update() yang merakit
 *           UPDATE dengan mkSQL().
 * SESUDAH : query koleksi ada di sini dan memakai prepared statement.
 ******************************************************************************
 */
class CollectionRepository
{
    public function exists($code)
    {
        return AdminDb::fetchOne("SELECT code FROM collection_dm WHERE code = ?", array((string) $code)) !== null;
    }

    public function update($code, $description, $daysDueBack, $dailyLateFee)
    {
        return AdminDb::execute(
            "UPDATE collection_dm SET description = ?, default_flg = 'N', days_due_back = ?, daily_late_fee = ? WHERE code = ?",
            array($description, (int) $daysDueBack, (string) $dailyLateFee, (string) $code)
        );
    }
}
