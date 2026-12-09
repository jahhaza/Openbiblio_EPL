<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/BiblioDb.php");

/******************************************************************************
 * BiblioDeleteRepository
 *
 * [RE-ENGINEERING | PERBAIKAN BUG 2 + SMELL 10 & 12]
 * SEBELUM : query hapus bibliografi dirakit dengan mkSQL() di BiblioQuery
 *           dan dipanggil langsung dari halaman (god script).
 * SESUDAH : semua query hapus bibliografi ada di sini dan memakai
 *           prepared statement lewat BiblioDb.
 ******************************************************************************
 */
class BiblioDeleteRepository
{
    public function findTitle($bibid)
    {
        $row = BiblioDb::fetchOne(
            "SELECT title, title_remainder FROM biblio WHERE bibid = ?",
            array((int) $bibid)
        );
        if ($row === null) {
            return null;
        }
        return trim($row['title'] . ' ' . (string) $row['title_remainder']);
    }

    public function countCopies($bibid)
    {
        $row = BiblioDb::fetchOne("SELECT COUNT(*) AS n FROM biblio_copy WHERE bibid = ?", array((int) $bibid));
        return (int) $row['n'];
    }

    public function countHolds($bibid)
    {
        $row = BiblioDb::fetchOne("SELECT COUNT(*) AS n FROM biblio_hold WHERE bibid = ?", array((int) $bibid));
        return (int) $row['n'];
    }

    /* Hapus bibliografi beserta data turunannya. */
    public function delete($bibid)
    {
        $bibid = (int) $bibid;
        if (BiblioDb::tableExists('biblio_genre')) {
            BiblioDb::execute("DELETE FROM biblio_genre WHERE bibid = ?", array($bibid));
        }
        if (BiblioDb::tableExists('biblio_recommendation')) {
            BiblioDb::execute("DELETE FROM biblio_recommendation WHERE bibid = ?", array($bibid));
        }
        BiblioDb::execute("DELETE FROM biblio_field WHERE bibid = ?", array($bibid));
        return BiblioDb::execute("DELETE FROM biblio WHERE bibid = ?", array($bibid)) > 0;
    }
}
