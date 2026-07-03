<?php
  /** Establishes a PDO database connection using environment config with retry logic; returns null on failure or missing credentials.
   *
   * @param string $dbPrefix
   * @param int $connectionMode
   * @return PDO|null
   */
  function connectDatabase(string $dbPrefix, int $connectionMode = PDO::ERRMODE_EXCEPTION): ?PDO {
    $dbhost = $_ENV["{$dbPrefix}_HOST"] ?? null;
    $dbusername = $_ENV["{$dbPrefix}_USERNAME"] ?? null;
    $dbpassword = $_ENV["{$dbPrefix}_PASSWORD"] ?? null;
    $dbname = $_ENV["{$dbPrefix}_NAME"] ?? null;

    if (is_null(value: $dbhost) || is_null(value: $dbusername) || is_null(value: $dbpassword) || is_null(value: $dbname)) {
      return null;
    }

    $options = [PDO::ATTR_ERRMODE => $connectionMode, PDO::ATTR_TIMEOUT => 15, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_PERSISTENT => false, PDO::ATTR_EMULATE_PREPARES => false,];

    $maxRetriesForDatabaseConnection = 3;

    for ($currentAttemptForDatabaseConnection = 1; $currentAttemptForDatabaseConnection <= $maxRetriesForDatabaseConnection; $currentAttemptForDatabaseConnection++) {
      try {
        return new PDO(
          dsn: "mysql:host=$dbhost;dbname=$dbname;charset=utf8mb4", username: $dbusername, password: $dbpassword, options: $options);
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          return null;
        }

        if ($currentAttemptForDatabaseConnection === $maxRetriesForDatabaseConnection) {
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForDatabaseConnection);
      }
    }

    return null;
  }

  /** Returns the database map for a given role; returns null if the role is not recognized.
   *
   * @param string $userRole
   * @return array|null
   */
  function getRoleDatabaseMap(string $userRole): ?array {
    return match ($userRole) {
      'student' => [
        'role' => 'student',
        'prefix' => 'ST',
        'details_table' => 'student_details',
        'config_table' => 'student_configurations',
        'timestamps_table' => 'student_timestamps',
        'url_table' => null,
        'device_table' => 'student_devicedetails',
        'id_column' => 'student_id',
        'usercode_column' => 'student_usercode',
        'email_column' => 'student_email',
        'password_column' => 'student_password',
        'batch_details' => 'student_batch_details',
        'current_session_column' => 'student_current_active_session',
        'device_session_column' => 'student_session_ID',
        'password_updated_column' => 'student_has_updated_password',
        'remember_me_column' => 'student_opted_for_remember_me',
        'last_login_column' => 'student_last_login_timestamp',
      ],
      'faculty' => [
        'role' => 'faculty',
        'prefix' => 'FC',
        'details_table' => 'faculty_details',
        'config_table' => 'faculty_configurations',
        'timestamps_table' => 'faculty_timestamps',
        'url_table' => null,
        'device_table' => 'faculty_devicedetails',
        'id_column' => 'faculty_id',
        'usercode_column' => 'faculty_usercode',
        'email_column' => 'faculty_email',
        'password_column' => 'faculty_password',
        'current_session_column' => 'faculty_current_active_session',
        'device_session_column' => 'faculty_session_ID',
        'password_updated_column' => 'faculty_has_updated_password',
        'remember_me_column' => 'faculty_opted_for_remember_me',
        'last_login_column' => 'faculty_last_login_timestamp',
      ],
      'admin' => [
        'role' => 'admin',
        'prefix' => 'AD',
        'details_table' => 'admin_details',
        'config_table' => 'admin_configurations',
        'timestamps_table' => 'admin_timestamps',
        'url_table' => null,
        'device_table' => 'admin_devicedetails',
        'id_column' => 'admin_id',
        'usercode_column' => 'admin_usercode',
        'email_column' => 'admin_email',
        'password_column' => 'admin_password',
        'current_session_column' => 'admin_current_active_session',
        'device_session_column' => 'admin_session_ID',
        'password_updated_column' => 'admin_has_updated_password',
        'remember_me_column' => 'admin_opted_for_remember_me', 'last_login_column' => 'admin_last_login_timestamp',
      ],
      default   => null,
    };
  }

  /** Returns an array of table names associated with a given user type; returns null if the user type is not recognized.
   *
   * @param string $userRole
   * @return array|null
   */
  function getTableArray(string $userRole): ?array {
    $roleMap = getRoleDatabaseMap(userRole: $userRole);

    if (is_null(value: $roleMap)) {
      return null;
    }

    return array_values(array: array_filter(array: [$roleMap['config_table'], $roleMap['details_table'], $roleMap['timestamps_table'], $roleMap['url_table']]));
  }

  /** Determines if a PDO exception is retryable based on its error code.
   *
   * @param PDOException $ex
   * @return bool
   */
  function isRetryablePdoException(PDOException $ex): bool {
    // MySQL error codes that MAY succeed on retry (transient failures)
    $retryable = [
      1205, // Lock wait timeout exceeded
      1213, // Deadlock found
      2006, // MySQL server has gone away
      2013, // Lost connection to MySQL server during query
      1040, // Too many connections
      1158, // Network error reading from socket
      1159, // Network error writing to socket
      1161, // Got an error writing communication packets
      1180, // Error during COMMIT
      1181, // Error during ROLLBACK
    ];

    if (!isset($ex->errorInfo[1])) {
      return false;
    }
    return in_array(needle: $ex->errorInfo[1], haystack: $retryable, strict: true);
  }