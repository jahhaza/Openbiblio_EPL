<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * AdminDb
 *
 * Small database helper for the Admin Management features.
 * It runs next to the legacy Query/mkSQL() layer without changing it:
 * - opens its own mysqli connection from the OBIB_* constants
 * - uses prepared statements only (no string-built SQL)
 * - reports errors as exceptions instead of printing SQL to the user
 *   (the mysqli report mode is switched only during AdminDb calls and then
 *   restored, so the legacy Query classes keep their own error behaviour)
 ******************************************************************************
 */
class AdminDb
{
    /** @var mysqli|null shared connection for all AdminDb users */
    private static $connection = null;

    /**
     * Returns the shared mysqli connection, opening it on first use.
     * @throws mysqli_sql_exception if the connection fails
     */
    public static function connection()
    {
        if (self::$connection === null) {
            $previousMode = self::strictReporting();
            try {
                $conn = new mysqli(OBIB_HOST, OBIB_USERNAME, OBIB_PWD, OBIB_DATABASE);
                $conn->set_charset('utf8mb4');
                self::$connection = $conn;
            } finally {
                mysqli_report($previousMode);
            }
        }
        return self::$connection;
    }

    /**
     * Runs a SELECT and returns all rows as associative arrays.
     * @param string $sql   SQL with ? placeholders
     * @param array  $params values for the placeholders
     * @return array
     */
    public static function fetchAll($sql, array $params = array())
    {
        $previousMode = self::strictReporting();
        try {
            $stmt = self::run($sql, $params);
            $result = $stmt->get_result();
            $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
            $stmt->close();
            return $rows;
        } finally {
            mysqli_report($previousMode);
        }
    }

    /**
     * Runs a SELECT and returns the first row, or null if there is none.
     */
    public static function fetchOne($sql, array $params = array())
    {
        $rows = self::fetchAll($sql, $params);
        return count($rows) > 0 ? $rows[0] : null;
    }

    /**
     * Runs an INSERT/UPDATE/DELETE and returns the number of affected rows.
     */
    public static function execute($sql, array $params = array())
    {
        $previousMode = self::strictReporting();
        try {
            $stmt = self::run($sql, $params);
            $affected = $stmt->affected_rows;
            $stmt->close();
            return $affected;
        } finally {
            mysqli_report($previousMode);
        }
    }

    /**
     * Turns on exception reporting and returns the previous mode.
     */
    private static function strictReporting()
    {
        $driver = new mysqli_driver();
        $previousMode = $driver->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        return $previousMode;
    }

    /**
     * Prepares, binds and executes a statement.
     * Integers are bound as "i", everything else (including null) as "s".
     */
    private static function run($sql, array $params)
    {
        $stmt = self::connection()->prepare($sql);
        if (count($params) > 0) {
            $types = '';
            foreach ($params as $value) {
                $types .= is_int($value) ? 'i' : 's';
            }
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }
}
