<?php
  # Checks if a string is a valid SQL identifier (alphanumeric and underscore only).
  # Identifiers are column names.
  /**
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
    $email = trim(string: $email);
    if (!filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL)) {
      return false;
    }

    $domain = substr(string: strrchr(haystack: $email, needle: '@'), offset: 1);
    return checkdnsrr(hostname: $domain) // MX
      || checkdnsrr(hostname: $domain, type: 'A') // A
      || checkdnsrr(hostname: $domain, type: 'AAAA'); // AAAA
  }

  /**
   * @param string $password
   * @return bool
   */
  function validatePassword(string $password): bool {
    return strlen(string: $password) >= 8
      && preg_match(pattern: '/\d/', subject: $password)
      && preg_match(pattern: '/[\W_]/', subject: $password);
  }

  /**
   * @param string $username
   * @return bool
   */
  function validateUsername(string $username): bool {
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