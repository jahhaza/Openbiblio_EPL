<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * PwdResetToken - shared helper for "password forgotten" / "create password"
 * tokens used by both staff (admin/staff_pwd_*) and members (opac/mbr_pwd_*).
 *
 * The plain code is only ever sent to the user by e-mail. The database only
 * stores its SHA-256 hash (columns pwd_forgotten / pwd_forgotten_time).
 *
 * @access public
 ******************************************************************************
 */
class PwdResetToken
{
    const HASH_ALGO = 'sha256';

    /* Error keys (locale "shared") returned by check() */
    const ERR_INVALID = 'errInvalidPwdForgottenURL';
    const ERR_EXPIRED = 'errExpiredPwdForgottenCode';

    /****************************************************************************
     * Creates a new random plain-text code (32 hex characters).
     * @return string
     * @access public
     ****************************************************************************
     */
    static function generate()
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes(16));
        }
        if (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes(16));
        }
        // Last resort only - replace OBIB_PWD_FORGOTTEN_KEY with a secret > 12 chars.
        return md5(uniqid(OBIB_PWD_FORGOTTEN_KEY, true));
    }

    /****************************************************************************
     * @param string $code plain code
     * @return string hash which is stored in the database
     * @access public
     ****************************************************************************
     */
    static function hash($code)
    {
        return hash(self::HASH_ALGO, (string)$code);
    }

    /****************************************************************************
     * Timing-safe comparison of a plain code with the stored hash.
     * @return boolean
     * @access public
     ****************************************************************************
     */
    static function matches($code, $storedHash)
    {
        if ($code === null || $code === '' || $storedHash === null || $storedHash === '') {
            return false;
        }
        return hash_equals((string)$storedHash, self::hash($code));
    }

    /****************************************************************************
     * @param string $issuedAt datetime the code was created (pwd_forgotten_time)
     * @param integer $durationHours validity of the code in hours
     * @return boolean true if the code is no longer valid
     * @access public
     ****************************************************************************
     */
    static function isExpired($issuedAt, $durationHours, $now = null)
    {
        if ($issuedAt === null || $issuedAt === '') {
            return true;
        }
        try {
            $validUntil = new DateTimeImmutable($issuedAt);
        } catch (Exception $e) {
            return true;
        }
        $validUntil = $validUntil->add(new DateInterval('PT' . max(0, intval($durationHours)) . 'H'));
        if ($now === null) {
            $now = new DateTimeImmutable('now');
        }
        return $validUntil < $now;
    }

    /****************************************************************************
     * Checks a code against a row (pwd_forgotten, pwd_forgotten_time).
     * @param array|false $row result of StaffQuery/MemberQuery::getPwdForgottenCode
     * @param string $code plain code from the URL
     * @param integer $durationHours validity of the code in hours
     * @return string|null locale key of the error, or null if the code is valid
     * @access public
     ****************************************************************************
     */
    static function check($row, $code, $durationHours)
    {
        if (!is_array($row) || !self::matches($code, $row['pwd_forgotten'])) {
            return self::ERR_INVALID;
        }
        if (self::isExpired($row['pwd_forgotten_time'], $durationHours)) {
            return self::ERR_EXPIRED;
        }
        return null;
    }

    /****************************************************************************
     * Reads the validity of a code (hours) from the table mail_settings.
     * @return integer
     * @access public
     ****************************************************************************
     */
    static function getDurationHours()
    {
        require_once("../classes/email/EmailSettings.php");
        require_once("../classes/email/EmailSettingsQuery.php");
        require_once("../functions/errorFuncs.php");

        $mailSetQ = new MailSettingsQuery();
        $mailSetQ->connect_e();
        if ($mailSetQ->errorOccurred()) {
            $mailSetQ->close();
            displayErrorPage($mailSetQ);
        }
        $mailSetQ->execSelect();
        if ($mailSetQ->errorOccurred()) {
            $mailSetQ->close();
            displayErrorPage($mailSetQ);
        }
        $mailSet = $mailSetQ->fetchRow();
        $mailSetQ->close();
        if ($mailSet == false) {
            return 0;
        }
        return intval($mailSet->getPwdForgottenCodeDuration());
    }

    /****************************************************************************
     * Builds an absolute URL to a page of this installation.
     * @param string $currentScript path of the running script relative to the
     *                              installation root, e.g. '/admin/staff_new.php'
     * @param string $targetPath    target relative to the root, e.g. '/opac/x.php'
     * @param array  $params        query parameters
     * @return string
     * @access public
     ****************************************************************************
     */
    static function buildUrl($currentScript, $targetPath, $params)
    {
        $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != '' && strtolower($_SERVER['HTTPS']) != 'off';
        $base = str_replace($currentScript, '', $_SERVER['PHP_SELF']);
        return ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']
            . $base . $targetPath . '?' . http_build_query($params);
    }
}

?>
