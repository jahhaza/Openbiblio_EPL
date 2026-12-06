<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * Csrf
 *
 * Per-session CSRF token for the Admin Management pages.
 * Usage:
 *   in a form:    echo Csrf::field();
 *   in a handler: if (!Csrf::isValid($_POST['csrf_token'] ?? '')) { ... }
 * Requires session_start() (done by shared/common.php).
 ******************************************************************************
 */
class Csrf
{
    const SESSION_KEY = 'admin_csrf_token';
    const FIELD_NAME = 'csrf_token';

    /**
     * Returns the token for this session, creating it on first use.
     */
    public static function token()
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Returns a hidden input holding the token, ready to echo inside a form.
     */
    public static function field()
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Checks a submitted token against the session token.
     */
    public static function isValid($submitted)
    {
        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($submitted)) {
            return false;
        }
        return hash_equals($_SESSION[self::SESSION_KEY], $submitted);
    }
}
