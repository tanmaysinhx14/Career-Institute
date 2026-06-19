<?php 
  function logAppError(PDO $db, string|null $usercode, string $url, string $type, string $desc) {
    $maxRetriesForErrorInsertion = 3;
    for($currentAttemptForErrorInsertion = 0; 
        $currentAttemptForErrorInsertion < $maxRetriesForErrorInsertion; 
        $currentAttemptForErrorInsertion++) {
      try {
        $STMT_InsertAppError = 'INSERT INTO app_errorLog (error_usercode, error_url, error_type, error_desc)
                                VALUES (:error_usercode, :error_url, :error_type, :error_desc)';
        $insertAppError = $db->prepare($STMT_InsertAppError);

        $insertAppError->bindValue(':error_usercode', $usercode, PDO::PARAM_STR);
        $insertAppError->bindValue(':error_url', $url, PDO::PARAM_STR);
        $insertAppError->bindValue(':error_type', $type, PDO::PARAM_STR);
        $insertAppError->bindValue(':error_desc', $desc, PDO::PARAM_STR);

        return $insertAppError->execute();
      }
      catch(PDOException $ex) {
        if(!isRetryablePdoException($ex) || ($currentAttemptForErrorInsertion === $maxRetriesForErrorInsertion - 1)) {
          return false;
        }
        sleep(5);
      }
    }
    return null;
  }
?>