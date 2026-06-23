<?php
  function validateEmail(string $email): bool{
    $email = trim(string: $email);
    $domain = substr(string: strrchr(haystack: $email, needle: "@"), offset: 1);

    if (!filter_var(value: $email, filter: FILTER_VALIDATE_EMAIL)) {
      return false;
    }
    elseif (!checkdnsrr(hostname: $domain) && !checkdnsrr(hostname: $domain, type: "A")) {
      return false;
    }
    else {
      return true;
    }
  }

  function validatePassword(string $password): bool {
    return strlen(string: $password) >= 8
      && preg_match(pattern: '/\d/', subject: $password)
      && preg_match(pattern: '/[\W_]/', subject: $password);
  }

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

  function validateRequiredFormFields(array $fields): bool
  {
    foreach ($fields as $field) {
      if (is_array(value: $field)) {
        if (count(value: $field) === 0) return false;
      } elseif (is_string(value: $field)) {
        if (trim(string: $field) === '') return false;
      } elseif (is_null(value: $field)) {
        return false;
      }
    }
    return true;
  }