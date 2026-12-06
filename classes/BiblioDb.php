<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/******************************************************************************
 * BiblioDb
 *
 * Prepared-statement database helper for Bibliography Management (Genre &
 * Recommendation modules). Runs alongside legacy Query/mkSQL() without
 * altering global mysqli error modes for legacy callers.
 ******************************************************************************
 */
class BiblioDb
{
    /** @var mysqli|null */
    private static $connection = null;

    /** @var array<string, bool> */
    private static $tableExistsCache = array();

    /**
     * Returns the shared mysqli connection, supporting host:port in OBIB_HOST.
     * @return mysqli
     * @throws mysqli_sql_exception
     */
    public static function connection()
    {
        if (self::$connection === null) {
            $previousMode = self::strictReporting();
            try {
                $host = OBIB_HOST;
                $port = null;
                if (strpos($host, ':') !== false && substr($host, 0, 1) !== '[') {
                    list($hostPart, $portPart) = explode(':', $host, 2);
                    if (ctype_digit($portPart)) {
                        $host = $hostPart;
                        $port = (int) $portPart;
                    }
                }
                $conn = $port !== null
                    ? new mysqli($host, OBIB_USERNAME, OBIB_PWD, OBIB_DATABASE, $port)
                    : new mysqli($host, OBIB_USERNAME, OBIB_PWD, OBIB_DATABASE);
                $conn->set_charset('utf8mb4');
                self::$connection = $conn;
            } finally {
                mysqli_report($previousMode);
            }
        }
        return self::$connection;
    }

    /**
     * Safely checks whether a database table exists (cached per request).
     * @param string $tableName
     * @return bool
     */
    public static function tableExists($tableName)
    {
        if (isset(self::$tableExistsCache[$tableName])) {
            return self::$tableExistsCache[$tableName];
        }
        try {
            $row = self::fetchOne(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1",
                array((string) $tableName)
            );
            self::$tableExistsCache[$tableName] = ($row !== null);
        } catch (Exception $e) {
            self::$tableExistsCache[$tableName] = false;
        }
        return self::$tableExistsCache[$tableName];
    }

    /**
     * Executes a SELECT query and returns all rows as associative arrays.
     * @param string $sql
     * @param array  $params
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
     * Executes a SELECT query and returns the first row or null.
     * @param string $sql
     * @param array  $params
     * @return array|null
     */
    public static function fetchOne($sql, array $params = array())
    {
        $rows = self::fetchAll($sql, $params);
        return count($rows) > 0 ? $rows[0] : null;
    }

    /**
     * Executes an INSERT/UPDATE/DELETE statement and returns affected row count.
     * @param string $sql
     * @param array  $params
     * @return int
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
     * Executes an INSERT statement and returns the generated auto-increment ID.
     * @param string $sql
     * @param array  $params
     * @return int
     */
    public static function insert($sql, array $params = array())
    {
        $previousMode = self::strictReporting();
        try {
            $stmt = self::run($sql, $params);
            $insertId = (int) $stmt->insert_id;
            $stmt->close();
            return $insertId;
        } finally {
            mysqli_report($previousMode);
        }
    }

    private static function strictReporting()
    {
        $driver = new mysqli_driver();
        $previousMode = $driver->report_mode;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        return $previousMode;
    }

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
