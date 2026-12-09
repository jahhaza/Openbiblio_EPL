<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

// [RE-ENGINEERING | PERBAIKAN BUG 4]
// SEBELUM : setiap error menampilkan query SQL, pesan DBMS, dan backtrace
//           (termasuk argumen fungsi seperti username/sandi) ke pengguna.
// SESUDAH : detail teknis hanya ditulis ke log server (error_log). Pengguna
//           melihat pesan umum + kode referensi untuk dicocokkan dengan log.
//           Detail hanya ditampilkan jika OBIB_DEBUG_ERRORS = true (lokal).

/* error is the only required method */
class FatalHandler {
  function internalError($msg) {
    $this->fail("Internal error", $msg);
  }
  function dbError($sql, $msg, $dberror) {
    $this->fail("Database error", $msg . " | SQL: " . $sql . " | DBMS: " . $dberror);
  }
  function error($msg) {
    $this->fail("Fatal error", $msg);
  }

  /* Tulis detail ke log, tampilkan pesan umum, lalu berhenti. */
  function fail($kind, $detail) {
    $ref = strtoupper(bin2hex(random_bytes(4)));
    // [SONAR phpsecurity:S5145] baris baru dari input dibuang agar tidak bisa
    // memalsukan baris log baru (log injection).
    // filter_var(FILTER_SANITIZE_SPECIAL_CHARS) mengubah karakter kontrol
    // (termasuk \r dan \n) menjadi entitas, sehingga 1 error = 1 baris log.
    $logDetail = filter_var((string) $detail, FILTER_SANITIZE_SPECIAL_CHARS);
    $logTrace = filter_var($this->backTraceText(), FILTER_SANITIZE_SPECIAL_CHARS);
    error_log("OpenBiblio " . $kind . " [ref " . $ref . "]: " . $logDetail . " | " . $logTrace);
    if (!headers_sent()) {
      http_response_code(500);
    }
    echo "<h1>Terjadi kesalahan pada sistem</h1>\n";
    echo "<p>Permintaan tidak dapat diproses. Silakan coba lagi atau hubungi "
      . "petugas dengan menyebutkan kode referensi <strong>" . H($ref) . "</strong>.</p>\n";
    if ($this->debugEnabled()) {
      echo "<h2>" . H($kind) . "</h2>\n<pre>" . H($detail) . "\n\n"
        . H($this->backTraceText()) . "</pre>\n";
    }
    exit(1);
  }

  function debugEnabled() {
    return defined('OBIB_DEBUG_ERRORS') && OBIB_DEBUG_ERRORS === true;
  }

  /* Backtrace tanpa nilai argumen fungsi, supaya sandi/token tidak ikut tercatat. */
  function backTraceText() {
    $lines = array();
    foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
      $file = isset($frame['file']) ? $frame['file'] : '?file?';
      $line = isset($frame['line']) ? $frame['line'] : '?line?';
      $func = isset($frame['function']) ? $frame['function'] : '?';
      if (isset($frame['class']) && isset($frame['type'])) {
        $func = $frame['class'] . $frame['type'] . $func;
      }
      $lines[] = $file . ':' . $line . ' ' . $func . '()';
    }
    return implode("\n", $lines);
  }

  /* Dipertahankan untuk kompatibilitas pemanggil lama. */
  function printBackTrace() {
    if ($this->debugEnabled()) {
      echo '<pre>' . H($this->backTraceText()) . '</pre>';
    }
  }
}

?>
