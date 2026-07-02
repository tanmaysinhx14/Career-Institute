<?php
  /** Return a legacy fallback error definition for deprecated logger calls.
   * @param string $type
   * @return array
   **/
  function getLegacyErrorDefinition(string $type): array {
    return match (strtoupper(string: trim(string: $type))) {
      'DATABASE' => ERR_ROUT_DB_W_001,
      'MAIL' => ERR_ROUT_ML_S_001,
      default => ERR_ROUT_SV_001,
    };
  }

  /** Insert a structured application error log row with retry support.
   * @param PDO $db2
   * @param array $errorCode
   * @param string|null $usercode
   * @param string|null $userRole
   * @param string $url
   * @param string $detail
   * @return bool
   */
  function logStructuredAppError(PDO $db2, array $errorCode, ?string $usercode, ?string $userRole, string $url, string $detail): bool {
    $maxRetriesForErrorInsertion = 3;
    $description = $errorCode['admin_msg'] . ': ' . $detail;

    for ($currentAttemptForErrorInsertion = 1;
         $currentAttemptForErrorInsertion <= $maxRetriesForErrorInsertion;
         $currentAttemptForErrorInsertion++) {
      try {
        $insertAppError = $db2->prepare(
          query: 'INSERT INTO app_errorLog
                  (error_code, error_usercode, error_user_role, error_url, error_type, error_desc, error_severity)
                  VALUES
                  (:error_code, :error_usercode, :error_user_role, :error_url, :error_type, :error_desc, :error_severity)'
        );

        $insertAppError->bindValue(param: ':error_code', value: $errorCode['code']);
        $insertAppError->bindValue(param: ':error_usercode', value: $usercode);
        $insertAppError->bindValue(param: ':error_user_role', value: $userRole);
        $insertAppError->bindValue(param: ':error_url', value: $url);
        $insertAppError->bindValue(param: ':error_type', value: $errorCode['type']);
        $insertAppError->bindValue(param: ':error_desc', value: $description);
        $insertAppError->bindValue(param: ':error_severity', value: $errorCode['severity']);

        return $insertAppError->execute();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          return false;
        }

        if ($currentAttemptForErrorInsertion === $maxRetriesForErrorInsertion) {
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForErrorInsertion);
      }
    }

    return false;
  }

  /** Log an application error using the structured registry, with deprecated legacy support.
   * @param PDO $db2
   * @param array|string|null $errorCode
   * @param string|null $usercode
   * @param string|null $userRole
   * @param string $url
   * @param string $detail
   * @return bool
   */
  function logAppError(PDO $db2, array|string|null $errorCode, ?string $usercode = null, ?string $userRole = null, string $url = '', string $detail = ''): bool {
    if (is_array(value: $errorCode)) {
      return logStructuredAppError(
        db2: $db2,
        errorCode: $errorCode,
        usercode: !empty($usercode) ? $usercode : null,
        userRole: !empty($userRole) ? $userRole : null,
        url: $url,
        detail: $detail
      );
    }

    $legacyUsercode = is_string(value: $errorCode) ? $errorCode : null;
    $legacyUrl = $usercode ?? '';
    $legacyType = $userRole ?? 'SERVER';
    $legacyDesc = $url;
    $legacyRole = !is_null(value: $legacyUsercode) ? getUserRoleUsingUsercode(usercode: $legacyUsercode) : null;

    return logStructuredAppError(
      db2: $db2,
      errorCode: getLegacyErrorDefinition(type: $legacyType),
      usercode: $legacyUsercode,
      userRole: $legacyRole,
      url: $legacyUrl,
      detail: '[DEPRECATED] ' . $legacyDesc
    );
  }
