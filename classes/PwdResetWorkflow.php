<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

require_once("../classes/PwdResetToken.php");

/******************************************************************************
 * PwdResetWorkflow - one password reset workflow for staff and members.
 *
 * Used by
 *   - admin/staff_pwd_reset.php, circ/mbr_pwd_reset.php   (reset by an admin)
 *   - admin/staff_pwd_forget.php, opac/mbr_pwd_forget.php (request a code)
 *   - admin/staff_new.php, circ/mbr_new.php               (welcome code)
 *   - shared/pwd_newset.php                               (set pwd with code)
 *
 * Differences between staff and members (classes, setter names, identifier
 * used in the e-mail link, target page) are encapsulated here.
 *
 * @access public
 ******************************************************************************
 */
class PwdResetWorkflow
{
    const STAFF = 'staff';
    const MEMBER = 'member';

    var $_type;
    var $_error = '';
    var $_errorKey = '';

    function __construct($type)
    {
        if ($type != self::STAFF && $type != self::MEMBER) {
            trigger_error('Unknown password reset type: ' . $type, E_USER_ERROR);
        }
        $this->_type = $type;
        if ($type == self::STAFF) {
            require_once("../classes/Staff.php");
            require_once("../classes/StaffQuery.php");
        } else {
            require_once("../classes/Member.php");
            require_once("../classes/MemberQuery.php");
        }
    }

    static function forStaff()
    {
        return new PwdResetWorkflow(self::STAFF);
    }

    static function forMember()
    {
        return new PwdResetWorkflow(self::MEMBER);
    }

    function isStaff()
    {
        return $this->_type == self::STAFF;
    }

    /****************************************************************************
     * @param Localize $loc localizer of the section "shared"
     * @return string last error message, localized
     * @access public
     ****************************************************************************
     */
    function getErrorText($loc)
    {
        if ($this->_errorKey != '') {
            return $loc->getText($this->_errorKey);
        }
        return $this->_error;
    }

    function _resetError()
    {
        $this->_error = '';
        $this->_errorKey = '';
    }

    /****************************************************************************
     * Name of the GET parameter which identifies the account in the e-mail link.
     * @return string
     * @access public
     ****************************************************************************
     */
    function getLinkIdParam()
    {
        return $this->isStaff() ? 'username' : 'mbrid';
    }

    /****************************************************************************
     * @return string path (relative to the root) of the "set new password" page
     * @access public
     ****************************************************************************
     */
    function getNewsetPath()
    {
        return $this->isStaff() ? '/admin/staff_pwd_newset_form.php' : '/opac/mbr_pwd_newset_form.php';
    }

    function _newQuery()
    {
        $q = $this->isStaff() ? new StaffQuery() : new MemberQuery();
        $q->connect_e();
        return $q;
    }

    /****************************************************************************
     * Creates an (empty) account object identified the same way as in the link.
     * @param string $identifier username (staff) or mbrid (member)
     * @return Staff|Member
     * @access public
     ****************************************************************************
     */
    function accountFromLinkId($identifier)
    {
        if ($this->isStaff()) {
            $account = new Staff();
            $account->setUsername($identifier);
        } else {
            $account = new Member();
            $account->setMbrid($identifier);
        }
        return $account;
    }

    function _linkIdOf($account)
    {
        return $this->isStaff() ? $account->getUsername() : $account->getMbrid();
    }

    /****************************************************************************
     * Validates and stores a new password. A pending "password forgotten" code
     * is invalidated afterwards, so it cannot be used a second time.
     * @param Staff|Member $account account with userid/username or mbrid set
     * @param string $pwd
     * @param string $pwdRepeat
     * @return boolean false on error, see getErrorText()
     * @access public
     ****************************************************************************
     */
    function changePassword($account, $pwd, $pwdRepeat)
    {
        $this->_resetError();
        $account->setPwd($pwd);
        if ($this->isStaff()) {
            $account->setPwd2($pwdRepeat);
        } else {
            $account->setPwdRepeat($pwdRepeat);
        }
        if (!$account->validatePwd()) {
            $this->_error = $account->getPwdError();
            return false;
        }

        $q = $this->_newQuery();
        if ($q->errorOccurred() || !$q->resetPwd($account)) {
            $this->_error = $q->getError();
            $q->close();
            return false;
        }
        $q->clearPwdForgottenCode($account);
        $q->close();
        return true;
    }

    /****************************************************************************
     * Creates a new code, stores its hash and returns the plain code.
     * @param Staff|Member $account account with userid or mbrid set
     * @return string|false plain code (only to be sent by e-mail) or false
     * @access public
     ****************************************************************************
     */
    function issueToken($account)
    {
        $this->_resetError();
        $code = PwdResetToken::generate();
        $account->setPwdForgotten(PwdResetToken::hash($code));
        $q = $this->_newQuery();
        $ok = $q->setPwdForgottenCode($account);
        $q->close();
        if (!$ok) {
            $this->_errorKey = 'errNoPwdForgottenCode';
            return false;
        }
        return $code;
    }

    /****************************************************************************
     * @param Staff|Member $account
     * @param string $code plain code from issueToken()
     * @param string $currentScript running script relative to the root,
     *                              e.g. '/admin/staff_pwd_forget.php'
     * @return string absolute URL of the "set new password" page
     * @access public
     ****************************************************************************
     */
    function buildResetUrl($account, $code, $currentScript)
    {
        return PwdResetToken::buildUrl($currentScript, $this->getNewsetPath(), array(
            $this->getLinkIdParam() => $this->_linkIdOf($account),
            'code' => $code));
    }

    /****************************************************************************
     * @param string $identifier username (staff) or mbrid (member) from the link
     * @param string $code plain code from the link
     * @return string|null locale key ("shared") of the error, null if valid
     * @access public
     ****************************************************************************
     */
    function checkToken($identifier, $code)
    {
        if ($identifier === null || $identifier === '' || $code === null || $code === '') {
            return PwdResetToken::ERR_INVALID;
        }
        if (!$this->isStaff() && !ctype_digit((string)$identifier)) {
            return PwdResetToken::ERR_INVALID;
        }
        $q = $this->_newQuery();
        $row = $q->getPwdForgottenCode($identifier);
        $q->close();
        return PwdResetToken::check($row, $code, PwdResetToken::getDurationHours());
    }

    /****************************************************************************
     * Sets a new password with a code from an e-mail link. The code is checked
     * again here, a password is never changed without a valid code.
     * @return boolean false on error, see getErrorText()
     * @access public
     ****************************************************************************
     */
    function resetWithToken($identifier, $code, $pwd, $pwdRepeat)
    {
        $this->_resetError();
        $tokenError = $this->checkToken($identifier, $code);
        if ($tokenError !== null) {
            $this->_errorKey = $tokenError;
            return false;
        }
        return $this->changePassword($this->accountFromLinkId($identifier), $pwd, $pwdRepeat);
    }
}

?>
