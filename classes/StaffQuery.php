<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */
 
require_once("../shared/global_constants.php");
require_once("../classes/Query.php");

/******************************************************************************
 * StaffQuery data access component for library staff members
 *
 * @author David Stevens <dave@stevens.name>;
 * @version 1.0
 * @access public
 ******************************************************************************
 */
class StaffQuery extends Query {
  /****************************************************************************
   * Executes a query
   * @param string $userid (optional) userid of staff member to select
   * @return boolean returns false, if error occurs
   * @access public
   ****************************************************************************
   */
  function execSelect($userid="") {
    // [SMELL 12] userid dipaksa angka; tidak ada nilai string yang disisipkan.
    $sql = "select * from staff";
    if ($userid != "") {
      $sql .= " where userid=" . (int) $userid . " ";
    }
    $sql .= " order by last_name, first_name";
    return $this->_query($sql, "Error accessing staff member information.");
  }
  /****************************************************************************
   * Mencari data staf untuk login.
   * @param string $username username staf yang dicari
   * @return Staff|false data staf, atau false jika tidak ada / error
   * @access public
   ****************************************************************************
   */
  // [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
  // SEBELUM : verifySignonMd5() + verifySignonPwdHash() = 2 query per login.
  // SESUDAH : 1 query, langsung mengembalikan objek Staff (atau false).
  function getByUsername($username) {
    // [SMELL 12] prepared statement, bukan mkSQL()
    $row = $this->_authDb()->fetchOne("SELECT * FROM staff WHERE username = lower(?)", array((string) $username));
    return $row === null ? false : $this->_skObj($row);
  }

  /****************************************************************************
   * Mengecek sandi login terhadap sandi staf yang tersimpan.
   * Mendukung hash password_hash() dan hash lama md5(lower(pwd)); hash lama
   * otomatis diubah ke password_hash() saat login berhasil.
   * @param Staff $staff data staf hasil getByUsername()
   * @param string $pwd sandi yang diketik pengguna
   * @return boolean true jika sandi benar
   * @access public
   ****************************************************************************
   */
  // [RE-ENGINEERING C1 | TIPE: IMPROVEMENT]
  // SEBELUM : sandi md5 dibandingkan di SQL; hash lama tidak pernah
  //           diperbarui.
  // SESUDAH : 1) sandi md5 lama dicek dengan hash_equals (aman dari
  //              serangan waktu), lalu otomatis diubah ke password_hash;
  //           2) sandi modern dicek dengan password_verify;
  //           3) hash usang otomatis di-rehash.
  function verifyPassword($staff, $pwd) {
    $stored = (string)$staff->getPwd();
    if ($stored === '') {
      return false;
    }
    if (strlen($stored) == 32 && ctype_xdigit($stored)) {
      // Sandi md5 lama (dari upgrade OpenBiblio versi lama).
      // [SONAR php:S4790] SEBELUM: md5() dihitung di PHP.
      // SESUDAH: PHP tidak lagi membuat hash md5. Database hanya mencocokkan
      // hash lama SATU KALI, lalu sandi langsung diganti password_hash().
      $row = $this->_authDb()->fetchOne(
        "SELECT COUNT(*) AS n FROM staff WHERE userid = ? AND pwd = MD5(LOWER(?))",
        array((int) $staff->getUserid(), (string) $pwd));
      if ($row === null || (int) $row['n'] !== 1) {
        return false;
      }
      return (bool)$this->Change_Md5_Pwd($staff, $pwd);
    }
    if (!password_verify($pwd, $stored)) {
      return false;
    }
    if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
      $this->Change_Md5_Pwd($staff, $pwd);
    }
    return true;
  }

  /****************************************************************************
   * Updates a staff member and sets the timeout.
   * @param string $username username of staff member to suspend
   * @return boolean returns false, if error occurs
   * @access public
   ****************************************************************************
   */
  /****************************************************************************
   * [RE-ENGINEERING C1 | PERBAIKAN BUG 14]
   * SEBELUM : jumlah salah login disimpan di $_SESSION, jadi cukup hapus
   *           cookie untuk mengulang hitungan dari nol (batas bisa diakali).
   * SESUDAH : jumlah salah login disimpan di kolom staff.login_attempts.
   ****************************************************************************
   */
  function ensureLoginAttemptsColumn() {
    require_once(__DIR__ . "/admin/AdminDb.php");
    $col = AdminDb::fetchOne("SHOW COLUMNS FROM staff LIKE 'login_attempts'");
    if ($col === null) {
      AdminDb::execute("ALTER TABLE staff ADD COLUMN login_attempts integer not null default 0");
    }
  }

  /* Tambah 1 hitungan salah login, lalu kembalikan jumlah terbarunya. */
  function registerFailedLogin($userid) {
    $this->ensureLoginAttemptsColumn();
    AdminDb::execute("UPDATE staff SET login_attempts = login_attempts + 1 WHERE userid = ?",
                     array((int) $userid));
    $row = AdminDb::fetchOne("SELECT login_attempts FROM staff WHERE userid = ?", array((int) $userid));
    return $row === null ? 0 : (int) $row['login_attempts'];
  }

  /* Kembalikan hitungan salah login ke 0 (setelah login berhasil / dikunci). */
  function resetLoginAttempts($userid) {
    $this->ensureLoginAttemptsColumn();
    AdminDb::execute("UPDATE staff SET login_attempts = 0 WHERE userid = ?", array((int) $userid));
  }

  function LoginTimeoutStaff($username)
  {
    $this->_authDb()->execute("UPDATE staff SET pwd_timeout = sysdate() WHERE username = lower(?)", array((string) $username));
    return true;
  }

  /****************************************************************************
   * Fetches a row from the query result and populates the Staff object.
   * @return Staff returns staff member or false if no more staff members to fetch
   * @access public
   ****************************************************************************
   */
  function fetchStaff() {
    $array = $this->_conn->fetchRow();
    if ($array == false) {
      return false;
    }
    return $this->_skObj($array);
  }
  
  function _skObj($array) {
    $staff = new Staff();
    $staff->setUserid($array["userid"]);
    $staff->setLastName($array["last_name"]);
    $staff->setFirstName($array["first_name"]);
    $staff->setUsername($array["username"]);
    $staff->setEmail($array["email"]);
    $staff->setPwd($array["pwd"]);
    $staff->setPwdTimeout($array["pwd_timeout"]);
    $staff->setPwdForgotten($array["pwd_forgotten"]);
    $staff->setPwdForgottenTime($array["pwd_forgotten_time"]);
    if ($array["circ_flg"] == "Y") {
      $staff->setCircAuth(true);
    } else {
      $staff->setCircAuth(false);
    }
    if ($array["circ_mbr_flg"] == "Y") {
      $staff->setCircMbrAuth(TRUE);
    } else {
      $staff->setCircMbrAuth(FALSE);
    }
    if ($array["catalog_flg"] == "Y") {
      $staff->setCatalogAuth(true);
    } else {
      $staff->setCatalogAuth(false);
    }
    if ($array["admin_flg"] == "Y") {
      $staff->setAdminAuth(true);
    } else {
      $staff->setAdminAuth(false);
    }
    if ($array["reports_flg"] == "Y") {
      $staff->setReportsAuth(TRUE);
    } else {
      $staff->setReportsAuth(FALSE);
    }
    if ($array["suspended_flg"] == "Y") {
      $staff->setSuspended(true);
    } else {
      $staff->setSuspended(false);
    }
    return $staff;
  }

  /****************************************************************************
   * Returns true if username already exists
   * @param string $username staff member username
   * @param string $userid staff member userid
   * @return boolean returns true if username already exists
   * @access private
   ****************************************************************************
   */
  function _dupUserName($username, $userid=0) {
    $row = $this->_authDb()->fetchOne(
      "SELECT COUNT(*) AS n FROM staff WHERE username = ? AND userid <> ?",
      array((string) $username, (int) $userid));
    return $row !== null && (int) $row['n'] > 0;
  }

  /****************************************************************************
   * Inserts a new staff member into the staff table.
   * @param Staff $staff staff member to insert
   * @return boolean returns false, if error occurs
   * @access public
   ****************************************************************************
   */
  function insert($staff) {
    $dupUsername = $this->_dupUserName($staff->getUsername());
    if ($dupUsername) {
      $this->_error = "Username is already in use.";
      return false;
    }
    // [SMELL 12] prepared statement + daftar kolom eksplisit (aman walau
    // tabel staff mendapat kolom baru seperti login_attempts).
    $pwdhash = password_hash($staff->getPwd(), PASSWORD_DEFAULT);
    $db = $this->_authDb();
    $db->execute(
      "INSERT INTO staff (create_dt, last_change_dt, last_change_userid, username, pwd, pwd_timeout, "
      . "pwd_forgotten, pwd_forgotten_time, last_name, first_name, email, suspended_flg, admin_flg, "
      . "circ_flg, circ_mbr_flg, catalog_flg, reports_flg) "
      . "VALUES (sysdate(), sysdate(), ?, ?, ?, '1970-01-01 12:00:00', ?, '1970-01-01 12:00:00', ?, ?, ?, 'N', ?, ?, ?, ?, ?)",
      array((int) $staff->getLastChangeUserid(), (string) $staff->getUsername(), $pwdhash,
            $staff->getPwdForgotten(), (string) $staff->getLastName(),
            $staff->getFirstName() == "" ? null : (string) $staff->getFirstName(),
            $staff->getEmail() == "" ? null : (string) $staff->getEmail(),
            $staff->hasAdminAuth() ? "Y" : "N", $staff->hasCircAuth() ? "Y" : "N",
            $staff->hasCircMbrAuth() ? "Y" : "N", $staff->hasCatalogAuth() ? "Y" : "N",
            $staff->hasReportsAuth() ? "Y" : "N"));
    return AdminDb::connection()->insert_id;
  }

  /****************************************************************************
   * Update a staff member in the staff table.
   * @param Staff $staff staff member to update
   * @return boolean returns false, if error occurs
   * @access public
   ****************************************************************************
   */
  function update($staff) {
    /**************************************************************
     * If changing username check to see if it already exists.
     **************************************************************/
    $dupUsername = $this->_dupUserName($staff->getUsername(), $staff->getUserid());
    if ($dupUsername) {
      $this->_error = "Username is already in use.";
      return false;
    }
    // [SMELL 12] prepared statement
    $this->_authDb()->execute(
      "UPDATE staff SET last_change_dt = sysdate(), last_change_userid = ?, username = ?, last_name = ?, "
      . "first_name = ?, email = ?, suspended_flg = ?, admin_flg = ?, circ_flg = ?, circ_mbr_flg = ?, "
      . "catalog_flg = ?, reports_flg = ? WHERE userid = ?",
      array((int) $staff->getLastChangeUserid(), (string) $staff->getUsername(), (string) $staff->getLastName(),
            $staff->getFirstName() == "" ? null : (string) $staff->getFirstName(),
            $staff->getEmail() == "" ? null : (string) $staff->getEmail(),
            $staff->isSuspended() ? "Y" : "N", $staff->hasAdminAuth() ? "Y" : "N",
            $staff->hasCircAuth() ? "Y" : "N", $staff->hasCircMbrAuth() ? "Y" : "N",
            $staff->hasCatalogAuth() ? "Y" : "N", $staff->hasReportsAuth() ? "Y" : "N",
            (int) $staff->getUserid()));
    return true;
  }

  /****************************************************************************
   * Resets a staff member password in the staff table.
   * @param Staff $staff staff member to update
   * @return boolean returns false, if error occurs
   * @access public
   ****************************************************************************
   */
  function resetPwd($staff) {
    $pwdhash = password_hash($staff->getPwd(), PASSWORD_DEFAULT);
    if ($staff->getUserid() != NULL) {
      $this->_authDb()->execute("UPDATE staff SET pwd = ? WHERE userid = ?", array($pwdhash, (int) $staff->getUserid()));
    } else if ($staff->getUsername() != NULL) {
      $this->_authDb()->execute("UPDATE staff SET pwd = ? WHERE username = ?", array($pwdhash, (string) $staff->getUsername()));
    } else {
      return false;
    }
    return true;
  }
  
  /****************************************************************************
   * Change a staff member md5 password in a hash password in the staff table.
   * Important in the DB table staff must be changed the column pwd type from
   * char(32) to varchar(255)
   * @param Staff $staff staff member to update
   * @return boolean returns false, if error occurs
   * @access public
   ****************************************************************************
   */
  function Change_Md5_Pwd($staff, $pwd) {
    $pwdhash = password_hash($pwd, PASSWORD_DEFAULT);
    $this->_authDb()->execute("UPDATE staff SET pwd = ? WHERE userid = ?", array($pwdhash, (int) $staff->getUserid()));
    return true;
  }

  /****************************************************************************
   * Deletes a staff member from the staff table.
   * @param string $userid userid of staff member to delete
   * @return boolean returns false, if error occurs
   * @access public
   ****************************************************************************
   */
  // [RE-ENGINEERING | SMELL 12] SEBELUM: DELETE dirakit dengan mkSQL().
  // SESUDAH: diteruskan ke StaffAccountRepository (prepared statement).
  function delete($userid) {
    require_once(__DIR__ . "/admin/StaffAccountRepository.php");
    (new StaffAccountRepository())->delete((int) $userid);
    return true;
  }

  
  /****************************************************************************
  * Count members with this email
  * @param string $email email of member
  * @return Reports the number of members with the same email back
  * @access public
  ****************************************************************************
  */
  function getRow($email)
  {
    $rows = $this->_authDb()->fetchAll("SELECT userid FROM staff WHERE email = ?", array((string) $email));
    return count($rows);
  }
  function getStaff_or($db_column, $value)
  {
    $col = $this->_authColumn($db_column);
    $rows = $this->_authDb()->fetchAll("SELECT * FROM staff WHERE `" . $col . "` = ?", array((string) $value));
    return count($rows) == 0 ? false : $this->_skObj($rows[0]);
  }
  function getStaff_and($db_column_mail, $db_column_username, $mail, $username)
  {
    $colMail = $this->_authColumn($db_column_mail);
    $colUser = $this->_authColumn($db_column_username);
    $rows = $this->_authDb()->fetchAll(
      "SELECT * FROM staff WHERE `" . $colMail . "` = ? AND `" . $colUser . "` = ?",
      array((string) $mail, (string) $username));
    return count($rows) == 0 ? false : $this->_skObj($rows[0]);
  }
  function setPwdForgottenCode($staff)
  {
    $this->_authDb()->execute(
      "UPDATE staff SET pwd_forgotten = ?, pwd_forgotten_time = sysdate() WHERE userid = ?",
      array((string) $staff->getPwdForgotten(), (int) $staff->getUserid()));
    return true;
  }
  function getPwdForgottenCode($username)
  {
    $row = $this->_authDb()->fetchOne(
      "SELECT pwd_forgotten, pwd_forgotten_time FROM staff WHERE username = ?", array((string) $username));
    return $row === null ? false : $row;
  }

  /****************************************************************************
   * Menghapus kode lupa sandi (setelah dipakai) agar tidak bisa dipakai lagi.
   * @param Staff $staff staf dengan userid atau username
   * @return boolean false jika terjadi error
   * @access public
   ****************************************************************************
   */
  // [RE-ENGINEERING C3 | TIPE: IDEA FUSION = IMPROVEMENT + INOVASI]
  // BARU (INOVASI): hapus kode reset setelah dipakai -> kode sekali pakai.
  // SEBELUM : kode tetap tersimpan, link yang sama bisa dipakai berulang.
  function clearPwdForgottenCode($staff)
  {
    if ($staff->getUserid() != NULL) {
      $this->_authDb()->execute("UPDATE staff SET pwd_forgotten = NULL, pwd_forgotten_time = NULL WHERE userid = ?",
                                array((int) $staff->getUserid()));
    } else {
      $this->_authDb()->execute("UPDATE staff SET pwd_forgotten = NULL, pwd_forgotten_time = NULL WHERE username = ?",
                                array((string) $staff->getUsername()));
    }
    return true;
  }

  /****************************************************************************
   * [RE-ENGINEERING C | SMELL 12 - SQL DARI STRING]
   * SEBELUM : query login & reset sandi dirakit dengan mkSQL(); nama kolom
   *           dari pemanggil disisipkan dengan %q (tidak divalidasi).
   * SESUDAH : semua query autentikasi memakai prepared statement (AdminDb)
   *           dan nama kolom dibatasi daftar putih.
   ****************************************************************************
   */
  function _authDb() {
    require_once(__DIR__ . "/admin/AdminDb.php");
    return new AdminDb();
  }
  function _authColumn($column) {
    $allowed = array('userid', 'username', 'email');
    if (!in_array($column, $allowed, true)) {
      (new Fatal)->internalError('Kolom staff tidak diizinkan: ' . $column);
    }
    return $column;
  }

}

?>
