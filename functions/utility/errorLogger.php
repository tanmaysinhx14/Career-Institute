<?php 
  function logAppError(PDO $db, string|null $usercode, string $url, string $type, string $desc) : bool{
    $maxRetriesForErrorInsertion = 3;
    for($currentAttemptForErrorInsertion = 0; 
        $currentAttemptForErrorInsertion < $maxRetriesForErrorInsertion; 
        $currentAttemptForErrorInsertion++) {
      try {
        $STMT_InsertAppError = 'INSERT INTO app_errorLog (error_usercode, error_url, error_type, error_desc)
                                VALUES (:error_usercode, :error_url, :error_type, :error_desc)';
        $insertAppError = $db->prepare(query: $STMT_InsertAppError);

        $insertAppError->bindValue(param: ':error_usercode', value: $usercode);
        $insertAppError->bindValue(param: ':error_url', value: $url);
        $insertAppError->bindValue(param: ':error_type', value: $type);
        $insertAppError->bindValue(param: ':error_desc', value: $desc);

        return $insertAppError->execute();
      }
      catch(PDOException $ex) {
        if(!isRetryablePdoException(ex: $ex) || ($currentAttemptForErrorInsertion === $maxRetriesForErrorInsertion - 1)) {
          return false;
        }
        sleep(seconds: 5);
      }
    }
    return false;
  }