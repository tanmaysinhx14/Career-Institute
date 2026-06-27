<?php
  function logAppError(PDO $db, string|null $usercode, string $url, string $type, string $desc) : bool {
    $maxRetriesForErrorInsertion = 3;

    for ($currentAttemptForErrorInsertion = 1;
         $currentAttemptForErrorInsertion <= $maxRetriesForErrorInsertion;
         $currentAttemptForErrorInsertion++) {
      try {

        $insertAppError = $db->prepare(
          query: 'INSERT INTO app_errorLog (error_usercode, error_url, error_type, error_desc)
                                    VALUES (:error_usercode, :error_url, :error_type, :error_desc)');

        $insertAppError->bindValue(param: ':error_usercode', value: $usercode);
        $insertAppError->bindValue(param: ':error_url', value: $url);
        $insertAppError->bindValue(param: ':error_type', value: $type);
        $insertAppError->bindValue(param: ':error_desc', value: $desc);

        return $insertAppError->execute();
      }
      catch(PDOException $ex) {
        if(!isRetryablePdoException(ex: $ex)) {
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