<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * BiblioCsrf
 *
 * Session-scoped CSRF token helper for Bibliography Management forms.
 ******************************************************************************
 */
class BiblioCsrf
{
    const SESSION_KEY = 'biblio_mgmt_csrf_token';
    const FIELD_NAME = 'csrf_token';

    public static function token()
    {
        if (empty($_SESSION[static::SESSION_KEY])) {
            $_SESSION[static::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[static::SESSION_KEY];
    }

    public static function field()
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="'
            . htmlspecialchars(static::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function isValid($submitted)
    {
        if (empty($_SESSION[static::SESSION_KEY]) || !is_string($submitted)) {
            return false;
        }
        return hash_equals($_SESSION[static::SESSION_KEY], $submitted);
    }
}
