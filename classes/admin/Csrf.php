<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once(__DIR__ . "/../BiblioCsrf.php");

/******************************************************************************
 * Csrf
 *
 * Per-session CSRF token for the Admin Management pages.
 * Usage:
 *   in a form:    echo Csrf::field();
 *   in a handler: if (!Csrf::isValid($_POST['csrf_token'] ?? '')) { ... }
 * [RE-ENGINEERING | SONAR duplicated lines]
 * SEBELUM : salinan BiblioCsrf. SESUDAH: mewarisi BiblioCsrf, hanya kunci
 *           sesinya yang berbeda.
 ******************************************************************************
 */
class Csrf extends BiblioCsrf
{
    const SESSION_KEY = 'admin_csrf_token';
}
