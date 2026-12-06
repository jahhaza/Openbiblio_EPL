<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * PwdResetToken - helper bersama untuk kode/token "lupa sandi" dan
 * "buat sandi", dipakai oleh staf (admin/staff_pwd_*) dan anggota
 * (opac/mbr_pwd_*).
 *
 * Kode asli HANYA dikirim ke pengguna lewat e-mail. Database hanya
 * menyimpan hash SHA-256-nya (kolom pwd_forgotten / pwd_forgotten_time).
 *
 * @access public
 ******************************************************************************
 */
// [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
// =====================================================================
// Komponen BARU: semua urusan kode reset sandi dikumpulkan di sini.
// SEBELUM : membuat kode, hash, cek kedaluwarsa, dan membuat link
//           di-copy-paste di 8 file (Staff, Member, *_pwd_forget,
//           *_new, *_pwd_newset_form). Ubah 1 aturan = ubah 8 tempat.
// SESUDAH : 1 file = 1 sumber kebenaran.
// ALASAN TIPE IMPROVEMENT: mekanisme token TETAP sama (kode acak via
//           e-mail, DB menyimpan hash SHA-256); yang dibuang adalah
//           pemborosan berupa duplikasi kode.
// =====================================================================
class PwdResetToken
{
    const HASH_ALGO = 'sha256';

    /* Kunci pesan error (locale "shared") yang dikembalikan oleh check() */
    const ERR_INVALID = 'errInvalidPwdForgottenURL';
    const ERR_EXPIRED = 'errExpiredPwdForgottenCode';

    /****************************************************************************
     * Membuat kode acak baru (32 karakter heksadesimal).
     * @return string kode asli
     * @access public
     ****************************************************************************
     */
    // [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
    // Membuat kode acak 32 karakter (dulu: random_string() di Staff & Member).
    static function generate()
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes(16));
        }
        if (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes(16));
        }
        // Cadangan terakhir saja - ganti OBIB_PWD_FORGOTTEN_KEY dengan rahasia > 12 karakter.
        return md5(uniqid(OBIB_PWD_FORGOTTEN_KEY, true));
    }

    /****************************************************************************
     * @param string $code kode asli
     * @return string hash yang disimpan di database
     * @access public
     ****************************************************************************
     */
    // [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
    // Kode asli hanya dikirim via e-mail; yang disimpan di DB hanya hash-nya.
    static function hash($code)
    {
        return hash(self::HASH_ALGO, (string)$code);
    }

    /****************************************************************************
     * Membandingkan kode asli dengan hash di database secara aman
     * (timing-safe).
     * @return boolean true jika cocok
     * @access public
     ****************************************************************************
     */
    // [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
    // SEBELUM : dibandingkan dengan != (bisa ditebak dari lama waktu respon).
    // SESUDAH : hash_equals() = perbandingan yang aman (timing-safe).
    static function matches($code, $storedHash)
    {
        if ($code === null || $code === '' || $storedHash === null || $storedHash === '') {
            return false;
        }
        return hash_equals((string)$storedHash, self::hash($code));
    }

    /****************************************************************************
     * @param string $issuedAt waktu kode dibuat (pwd_forgotten_time)
     * @param integer $durationHours masa berlaku kode dalam jam
     * @return boolean true jika kode sudah tidak berlaku
     * @access public
     ****************************************************************************
     */
    // [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
    // Cek apakah kode sudah lewat masa berlaku (jam, dari pengaturan e-mail).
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
     * Mengecek kode terhadap data di database (pwd_forgotten, pwd_forgotten_time).
     * @param array|false $row hasil StaffQuery/MemberQuery::getPwdForgottenCode
     * @param string $code kode asli dari link
     * @param integer $durationHours masa berlaku kode dalam jam
     * @return string|null kunci pesan error, atau null jika kode valid
     * @access public
     ****************************************************************************
     */
    // [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
    // Gabungan: kode cocok? belum kedaluwarsa? -> null berarti VALID.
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
     * Membaca masa berlaku kode (jam) dari tabel mail_settings.
     * @return integer jumlah jam
     * @access public
     ****************************************************************************
     */
    // [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
    // SEBELUM : query mail_settings ditulis ulang di tiap halaman newset.
    // SESUDAH : cukup panggil fungsi ini.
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
     * Membuat URL lengkap ke halaman di instalasi ini.
     * @param string $currentScript path script yang sedang berjalan, relatif
     *                              ke root, contoh '/admin/staff_new.php'
     * @param string $targetPath    halaman tujuan relatif ke root, contoh '/opac/x.php'
     * @param array  $params        parameter URL
     * @return string URL lengkap
     * @access public
     ****************************************************************************
     */
    // [RE-ENGINEERING C2 | TIPE: IMPROVEMENT]
    // SEBELUM : link dirangkai manual, parameter tidak di-encode.
    // SESUDAH : http_build_query() -> username dengan karakter khusus aman.
    static function buildUrl($currentScript, $targetPath, $params)
    {
        $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != '' && strtolower($_SERVER['HTTPS']) != 'off';
        $base = str_replace($currentScript, '', $_SERVER['PHP_SELF']);
        return ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']
            . $base . $targetPath . '?' . http_build_query($params);
    }
}

?>
