<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once(__DIR__ . "/../BiblioDb.php");

/******************************************************************************
 * AdminDb
 *
 * Database helper for the Admin Management features.
 * [RE-ENGINEERING | SONAR duplicated lines]
 * SEBELUM : salinan hampir identik dari BiblioDb (koneksi, fetchAll,
 *           fetchOne, execute, prepared statement) - 76 baris duplikat.
 * SESUDAH : mewarisi BiblioDb, sehingga Bagian A dan B memakai satu
 *           implementasi prepared statement dan satu koneksi.
 ******************************************************************************
 */
class AdminDb extends BiblioDb
{
}
