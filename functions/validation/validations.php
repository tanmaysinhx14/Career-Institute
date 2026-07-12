<?php
  /** Checks if a string is a valid SQL identifier (alphanumeric and underscore only).
   ** Identifiers are column names.
   * @param string $identifier
   * @return bool
   */
  function isValidSqlIdentifier(string $identifier): bool {
    return (bool)preg_match(pattern: '/^[A-Za-z0-9_]+$/', subject: $identifier);
  }

  /**
   * @param string $email
   * @return bool
   */
  function validateEmailForRegistration(string $email): bool{
    $email = trim(string: $email);

    if (strlen(string: $email) > 255) return false;

    if (!filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL)) {
      return false;
    }

    $domain = substr(string: strrchr(haystack: $email, needle: '@'), offset: 1);
    return checkdnsrr(hostname: $domain) // MX
      || checkdnsrr(hostname: $domain, type: 'A') // A
      || checkdnsrr(hostname: $domain, type: 'AAAA'); // AAAA
  }

  /**
   * @param string $email
   * @return bool
   */
  function validateEmail(string $email): bool{
    if (strlen(string: $email) > 255) return false;

    $email = trim(string: $email);
    if (!filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL)) {
      return false;
    }

    return true;
  }

  /**
   * @param string $password
   * @return bool
   */
  function validatePassword(string $password): bool {
    if (strlen(string: $password) < 8 || strlen(string: $password) > 255) {
      return false;
    }

    # Reject Whitespaces
    # User modified the client-side to enter whitespace into the password field
    if (preg_match(pattern: '/\s/', subject: $password)) {
      return false;
    }

    // At least one number and one symbol
    if (!preg_match(pattern: '/\d/', subject: $password) || !preg_match(pattern: '/[\W_]/', subject: $password)) {
      return false;
    }
    return true;
  }

  /**
   * @param string $userCode
   * @return bool
   */
  function validateUserCode(string $userCode): bool {
    return preg_match(pattern: '/^CI-(ST|FC|AD)\d{8}$/', subject: $userCode) === 1;
  }

  /**
   * @param string|null $username
   * @return bool
   */
  function validateUsername(?string $username): bool {
    if ($username === null) {
      return false;
    }
    if (strlen(string: $username) < 3 || strlen(string: $username) > 16) {
      return false;
    }
    elseif (!preg_match(pattern: '/^[A-Za-z0-9]+$/', subject: $username)) {
      return false;
    }
    elseif (!preg_match(pattern: '/[A-Za-z]/', subject: $username)) {
      return false;
    }
    elseif (!preg_match(pattern: '/[0-9]/', subject: $username)) {
      return false;
    }
    return true;
  }

  /**
   * @param string|null $name
   * @return bool
   */
  function validateName(?string $name): bool {
    if ($name === null) {
      return false;
    }

    $name = trim(string: $name);

    if ((strlen(string: $name) < 3) || (strlen(string: $name) > 255)) {
      return false;
    }

    if (!preg_match(pattern: '/^[a-zA-Z ]+$/', subject: $name)) {
      return false;
    }

    return true;
  }

  /** Batch code format: {grade}-{board}[-{stream}] e.g. 12-CBSE-Science, 10-BSEB-NULL
   * @param string $code
   * @return bool
   */
  function validateBatchCodeFormat(string $code): bool {
    return (bool)preg_match(pattern: '/^\d{1,2}-(CBSE|BSEB|ICSE)(-[A-Za-z]+)?$/', subject: $code);
  }

  /**
   * @param PDO $db2
   * @param string $batchToCheck
   * @return bool
   */
  function validateBatch(PDO $db2, string $batchToCheck): bool {
    $currentActiveBatches  = retrieveActiveBatchlist(db2: $db2);

    foreach ($currentActiveBatches as $activeBatch) {
      if (checkForEquality(value1: $activeBatch, value2: $batchToCheck, equalityType: 'strict')) {
        return true;
      }
    }
    return false;
  }

  /** Plain date: YYYY-MM-DD (used by <input type="date">)
   * @param string $date
   * @return bool
   */
  function validateDateFormat(string $date): bool {
    return (bool)preg_match(pattern: '/^\d{4}-\d{2}-\d{2}$/', subject: $date);
  }

  /** Datetime-local: YYYY-MM-DDTHH:MM (used by <input type="datetime-local">)
   * @param string $datetime
   * @return bool
   */
  function validateDatetimeLocalFormat(string $datetime): bool {
    return (bool)preg_match(pattern: '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', subject: $datetime);
  }

  /** Positive integer, validated on the RAW string before any (int) cast is applied.
   ** Per requirement: format validation only, no schema-derived ceiling.
   * @param mixed $value
   * @return bool
   */
  function validateFullMarksValue(mixed $value): bool {
    if (is_int($value)) return $value > 0;
    if (!is_string($value) || $value === '' || !ctype_digit($value)) return false;
    return (int)$value > 0;
  }

  /** Non-negative integer (years of experience, minimum fee, etc.)
   * @param mixed $value
   * @return bool
   */
  function validateNonNegativeInteger(mixed $value): bool {
    if (is_int($value)) return $value >= 0;
    if (!is_string($value) || $value === '' || !ctype_digit($value)) return false;
    return true;
  }

  /** India-only mobile: 10 digits, first digit 6-9.
   * @param string $number
   * @return bool
   */
  function validateMobileNumber(string $number): bool {
    return (bool)preg_match(pattern: '/^[6-9]\d{9}$/', subject: $number);
  }

  /** Institution/school names: alphanumeric + common punctuation, distinct from person names.
   * @param string|null $name
   * @return bool
   */
  function validateInstitutionName(?string $name): bool {
    if ($name === null) return false;
    $name = trim(string: $name);
    if (strlen(string: $name) < 2 || strlen(string: $name) > 255) return false;
    return (bool)preg_match(pattern: "/^[a-zA-Z0-9 .,'&\-()]+$/", subject: $name);
  }

  /** Optional free-text bio fields — student_bio, faculty_bio, admin_bio all varchar(255).
   * @param string|null $bio
   * @param int $maxLength
   * @return bool
   */
  function validateBioField(?string $bio, int $maxLength = 255): bool {
    if ($bio === null || $bio === '') return true;
    return strlen(string: $bio) <= $maxLength;
  }

  /** Generic required short text with bounds — notification heading/subheading etc.
   * @param string $text
   * @param int $min
   * @param int $max
   * @return bool
   */
  function validateShortRequiredText(string $text, int $min, int $max): bool {
    $len = strlen(string: trim(string: $text));
    return $len >= $min && $len <= $max;
  }

  /** Generic short text with upper bound only — notification heading/subheading etc.
   * @param string $text
   * @param int $max
   * @return bool
   */
  function validateShortText(string $text, int $max): bool {
    $len = strlen(string: trim(string: $text));
    return $len <= $max;
  }

  /**
   * @param string $role
   * @return bool
   */
  function validateLoginUserRole(string $role): bool {
    return checkForEquality(value1: $role, value2: 'student', equalityType: 'strict') ||
           checkForEquality(value1: $role, value2: 'faculty', equalityType: 'strict') ||
           checkForEquality(value1: $role, value2: 'admin', equalityType: 'strict');
  }

  /**
   * @param string $string
   * @return bool
   */
  function validateDCRFields(string $string): bool { // DCR Chapter and Topic Field Validator
    if (strlen(string: $string) < 1 || strlen(string: $string) > 255) {
      return false;
    }

    if (!preg_match(pattern: '/^[a-zA-Z0-9 \-:,.&()\'!#\/?+]+$/', subject: $string)) {
      return false;
    }

    return true;
  }

  /**
   * @param string $string
   * @return bool
   */
  function validateDCRDescriptionFields(string $string): bool { // DCR Description Field Validator
    if (strlen(string: $string) > 1000) {
      return false;
    }

    if (!preg_match(pattern: '/^[a-zA-Z0-9 \-:,.&()\'"!#\/?+\r\n]+$/', subject: $string)) {
      return false;
    }

    return true;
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

