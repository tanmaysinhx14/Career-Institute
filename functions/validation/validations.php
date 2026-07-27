<?php
  # Trim Function is globally implemented across all form inputs.

  # Regex(s) used for the project
  $patternForEmail              = '/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$/';
  $patternForPassword           = '/^(?=.*\d)(?=.*[\W_])\S{8,255}$/';
  $patternForUsercode           = '/^CI-(ST|FC|AD)\d{8}$/';
  $patternForUsername           = '/^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{3,16}$/';
  $patternForPersonName         = '/^[a-zA-Z ]+$/';
  $patternForBatchCode          = '/^\d{1,2}-(CBSE|BSEB|ICSE)(-[A-Za-z]+)?$/';
  $patternForDateFormat         = '/^\d{4}-\d{2}-\d{2}$/';
  $patternForDateTimeFormat     = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/';
  $patternForIndianMobileNumber = '/^[6-9]\d{9}$/';
  $patternForInstitutionName    = '/^[a-zA-Z0-9 .,\'&\-()]{1,255}$/';
  $patternForUserBio            = '/^[a-zA-Z0-9 \-:,.&()\'!#\/?+]{0,255}$/';
  $patternForOTP                = '/^\d{6}$/';

  /** Checks if a string is a valid SQL identifier (alphanumeric and underscore only).
   ** Identifiers are column names.
   * @param string $identifier
   * @return bool
   */
  function isValidSqlIdentifier(string $identifier): bool {
    return (bool)preg_match(pattern: '/^[A-Za-z0-9_]+$/', subject: $identifier);
  }


  /** Required Field always
   ** Minimum: No Lower Bound
   ** Maximum: 255 Characters
   ** Regex Pattern Required: ^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$
   * @param string|null $email
   * @return bool
   */
  function validateEmailForRegistration(?string $email): bool {
    global $patternForEmail;

    if ($email === null || $email === '') return false;

    if (strlen(string: $email) > 255) return false;

    if (!preg_match(pattern: $patternForEmail, subject: $email)) return false;

    if (!filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL)) return false;

    $domain = substr(string: strrchr(haystack: $email, needle: '@'), offset: 1);
    return checkdnsrr(hostname: $domain) // MX
      || checkdnsrr(hostname: $domain, type: 'A') // A
      || checkdnsrr(hostname: $domain, type: 'AAAA'); // AAAA
  }

  /** Required Field always
   ** Minimum: No Lower Bound
   ** Maximum: 255 Characters
   ** Regex Pattern Required: ^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$
   * @param string|null $email
   * @return bool
   */
  function validateEmail(?string $email): bool {
    global $patternForEmail;

    if ($email === null || $email === '') return false;

    if (strlen(string: $email) > 255) return false;

    if (!preg_match(pattern: $patternForEmail, subject: $email)) return false;

    if (!filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL)) return false;

    return true;
  }

  /** Required Field always
   ** Minimum: 8 Characters
   ** Maximum: 255 Characters
   ** Regex Pattern Required: (?=.*\d)(?=.*[\W_])\S{8,255}
   * @param string|null $password
   * @return bool
   */
  function validatePassword(?string $password): bool {
    global $patternForPassword;

    if ($password === null || $password === '') return false;

    if (strlen(string: $password) < 8 || strlen(string: $password) > 255) return false;

    return (bool)preg_match(pattern: $patternForPassword, subject: $password);
  }

  /** Required Field always
   ** No Length Validation. Only Format Validation.
   ** Regex Pattern Required: ^CI-(ST|FC|AD)\d{8}$
   * @param string|null $usercode
   * @return bool
   */
  function validateUserCodeFormat(?string $usercode): bool {
    global $patternForUsercode;

    if ($usercode === null || $usercode === '') return false;

    if (!preg_match(pattern: $patternForUsercode, subject: $usercode)) return false;

    return true;
  }

  /** Required Field always
   ** Minimum: 3 Characters
   ** Maximum: 16 Characters
   ** Regex Pattern Required: ^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]$
   * @param string|null $username
   * @return bool
   */
  function validateUsername(?string $username): bool {
    global $patternForUsername;

    if ($username === null || $username === '') return false;

    if (strlen(string: $username) < 3 || strlen(string: $username) > 16) return false;

    if (!preg_match(pattern: $patternForUsername, subject: $username)) return false;

    return true;
  }

  /** Required Field always
   ** Minimum: 3 Characters
   ** Maximum: 255 Characters
   ** Regex Pattern Required: ^[a-zA-Z ]+$

   * @param string|null $name
   * @return bool
   */
  function validateName(?string $name): bool {
    global $patternForPersonName;

    if ($name === null || $name === '') return false;

    if ((strlen(string: $name) < 3) || (strlen(string: $name) > 255)) return false;

    if (!preg_match(pattern: $patternForPersonName, subject: $name)) return false;

    return true;
  }

  /** Batch code format: {grade}-{board}[-{stream}] e.g. 12-CBSE-Science, 10-BSEB-NULL
   ** Required Field always
   ** No Length Validation. Only Format Validation.
   ** Regex Pattern Required: ^\d{1,2}-(CBSE|BSEB|ICSE)(-[A-Za-z]+)?$
   * @param string|null $code
   * @return bool
   */
  function validateBatchCodeFormat(?string $code): bool {
    global $patternForBatchCode;

    if ($code === null || $code === '') return false;

    return (bool)preg_match(pattern: $patternForBatchCode, subject: $code);
  }

  /** Validate Batch Code against Active Batch List configured by admins.
   * @param PDO $db2
   * @param string|null $batchToCheck
   * @return bool
   */
  function validateBatch(PDO $db2, ?string $batchToCheck): bool {
    if ($batchToCheck === null || $batchToCheck === '') return false;

    $currentActiveBatches  = retrieveActiveBatchlist(db2: $db2);

    foreach ($currentActiveBatches as $activeBatch) {
      if (checkForEquality(value1: $activeBatch, value2: $batchToCheck, equalityType: 'strict')) {
        return true;
      }
    }
    return false;
  }

  /** Plain date: YYYY-MM-DD (used by input type="date">)
   ** Required Field always
   ** No Length Validation. Only Format Validation.
   ** Regex Pattern Required:
   * @param string|null $date
   * @return bool
   */
  function validateDateFormat(?string $date): bool {
    global $patternForDateFormat;

    if ($date === null || $date === '') return false;

    if (!preg_match(pattern: $patternForDateFormat, subject: $date)) return false;

    [$y, $m, $d] = explode('-', $date);
    
    return checkdate((int)$m, (int)$d, (int)$y);
  }

  /** Datetime-local: YYYY-MM-DDTHH:MM
   ** Required Field always
   ** No Length Validation. Only Format Validation.
   ** Regex Pattern Required: ^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$
   * @param string|null $datetime
   * @return bool
   */
  function validateDatetimeLocalFormat(?string $datetime): bool {
    global $patternForDateTimeFormat;

    if ($datetime === null || $datetime === '') return false;

    if (!preg_match(pattern: $patternForDateTimeFormat, subject: $datetime)) return false;

    [$datePart, $timePart] = explode('T', $datetime);
    
    [$y, $m, $d] = explode('-', $datePart);
    if (!checkdate((int)$m, (int)$d, (int)$y)) return false;

    [$h, $i] = explode(':', $timePart);
    
    return (int)$h >= 0 && (int)$h <= 23 && (int)$i >= 0 && (int)$i <= 59;
  }

  /** Non-Negative integer validation
   ** Validated on the RAW string before any (int) cast is applied.
   ** Per requirement: format validation only, no schema-derived ceiling.
   * @param int|string|null $value
   * @return bool
   */
  function validateNonNegativeInteger(int|string|null $value): bool {
    if ($value === null || $value === '') return false;

    if (is_int($value)) return $value >= 0;
    
    if (!is_string($value) || !ctype_digit($value)) return false;
    return (int)$value >= 0;
  }

  /** Non-zero integer validation
   ** Validated on the RAW string before any (int) cast is applied.
   ** Per requirement: format validation only, no schema-derived ceiling.
   * @param mixed $value
   * @return bool
   */
  function validateNonZeroInteger(int|string|null $value): bool {
    if ($value === null || $value === '') return false;

    if (is_int($value)) return $value > 0;

    if (!is_string($value)  || !ctype_digit($value)) return false;

    return true;
  }

  /** India-only mobile: 10 digits, first digit 6-9.
   ** Required Field always
   ** Minimum: 10 characters
   ** Maximum: 10 characters
   ** Regex Pattern Required:
   * @param string|null $number
   * @return bool
   */
  function validateMobileNumber(?string $number): bool {
    global $patternForIndianMobileNumber;

    if ($number === null || $number === '') return false;
    
    if(!preg_match(pattern: $patternForIndianMobileNumber, subject: $number)) return false;

    return true;
  }

  /** Institution/school names: alphanumeric + common punctuation, distinct from person names.
   ** Required Field always
   ** Minimum: 2 Characters
   ** Maximum: 255 Characters
   ** Regex Pattern: Letters, numbers, and common punctuation only.
   * @param string|null $name
   * @return bool
   */
  function validateInstitutionName(?string $name): bool {
    global $patternForInstitutionName;
    
    if ($name === null || $name === '') return false;

    if (!preg_match(pattern: $patternForInstitutionName, subject: $name)) return false;

    return true;
  }

  /** Optional Field always
   ** Minimum: No Lower Bound
   ** Maximum: 255 Characters
   ** Regex Pattern Required: ^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$
   * @param string|null $bio
   * @return bool
   */
  function validateBioField(?string $bio): bool {
    global $patternForUserBio;

    if ($bio === null || $bio === '') return true; // Always return true for empty optional field

    if (strlen(string: $bio) > 255) return false;

    if (!preg_match(pattern: $patternForUserBio, subject: $bio)) return false;

    return true;
  }

  function validateOTPFormat(?string $otp): bool {
    global $patternForOTP;

    if ($otp === null || $otp === '') return false;

    if (!preg_match(pattern: $patternForOTP, subject: $otp)) return false;

    return true;
  }
  /** Generic required short text with bounds — notification heading/subheading etc.
   ** Required Field always
   ** Minimum: Variable|Parameterized Lower Bound
   ** Maximum: Variable|Parameterized Upper Bound
   ** Regex Pattern Required:
   * @param string|null $text
   * @param int $min
   * @param int $max
   * @return bool
   */
  function validateDoublyCappedRequiredText(?string $text, int $min = 1, int $max = 255): bool {
    if ($text === null || $text === '') return false;

    $len = strlen(string: $text);
    if ($len < $min || $len > $max) return false;

    $patternForDoublyCappedRequiredText = "~^[a-zA-Z0-9 \-:,.&()'!#/?+]{" . $min . "," . $max . "}$~";

    return (bool)preg_match(pattern: $patternForDoublyCappedRequiredText, subject: $text);
  }

  /** Generic short text with upper bound only — notification heading/subheading etc.
   ** Required Field always
   ** Minimum: No Lower Bound
   ** Maximum: Variable|Parameterized Upper Bound
   ** Regex Pattern Required: ~^[a-zA-Z0-9 \-:,.&()\'!#/?+]{0,' . $max . '}$~
   * @param string|null $text
   * @param int $max
   * @return bool
   */
  function validateHigherCappedRequiredText(?string $text, int $max = 255): bool {
    if ($text === null || $text === '') return false;

    if (strlen(string: $text) > $max) return false;

    $patternForHigherCappedRequiredText = "~^[a-zA-Z0-9 \-:,.&()'!#/?+]{0," . $max . "}$~";

    return (bool)preg_match(pattern: $patternForHigherCappedRequiredText, subject: $text);
  }

  /**
   * @param string|null $role
   * @return bool
   */
  function validateLoginUserRole(?string $role): bool {
    if ($role === null || $role === '') return false;

    return checkForEquality(value1: $role, value2: 'student', equalityType: 'strict') ||
           checkForEquality(value1: $role, value2: 'faculty', equalityType: 'strict') ||
           checkForEquality(value1: $role, value2: 'admin', equalityType: 'strict');
  }

  /**
   * @param array $fields
   * @return bool
   */
  function validateRequiredFormFields(array $fields): bool
  {
    foreach ($fields as $field) {
      if (is_array(value: $field)) {
        if (count(value: $field) === 0) return false;
      }
      elseif (is_string(value: $field)) {
        if (trim(string: $field) === '') return false;
      }
      elseif (is_null(value: $field)) {
        return false;
      }
    }
    return true;
  }