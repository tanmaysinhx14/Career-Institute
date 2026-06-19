<?php
function validateEmail(string $email)
{
  $email = trim($email);
  $domain = substr(strrchr($email, "@"), 1);

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    return false;
  } elseif (!checkdnsrr($domain, "MX") && !checkdnsrr($domain, "A")) {
    return false;
  } else {
    return true;
  }
}

function validatePassword(string $password)
{
  return strlen($password) >= 8
    && preg_match('/\d/', $password)
    && preg_match('/[\W_]/', $password);
}

function validateUsername(string $username)
{
  if (strlen($username) < 3 || strlen($username) > 16) {
    return false;
  }

  if (!preg_match('/^[A-Za-z0-9]+$/', $username)) {
    return false;
  }

  if (!preg_match('/[A-Za-z]/', $username)) {
    return false;
  }

  if (!preg_match('/[0-9]/', $username)) {
    return false;
  }

  return true;
}

function validateRequiredFormFields(array $fields): bool
{
  foreach ($fields as $field) {
    if (is_array($field)) {
      if (count($field) === 0) return false;
    } elseif (is_string($field)) {
      if (trim($field) === '') return false;
    } elseif (is_null($field)) {
      return false;
    }
  }
  return true;
}
?>