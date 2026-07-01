<?php
  // Currently not in implementation
  function updatePageCount(PDO $db, string $currentUserCode, string $pageIdentifier): void {
    $maxRetriesForUpdatingPageCount = 3;
    for ($currentAttemptForUpdatingPageCount = 1;
         $currentAttemptForUpdatingPageCount <= $maxRetriesForUpdatingPageCount;
         $currentAttemptForUpdatingPageCount++) {
      try {
        $updatePageCount = $db->prepare(
          query: "UPDATE app_requestCounter
                  SET page_request_count = page_request_count + 1
                  WHERE page_identifier = :page_identifier");

        $updatePageCount->bindValue(param: ':page_identifier', value: $pageIdentifier);
        $updatePageCount->execute();

        return;
      }
      catch (PDOException $ex) {
        if(!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db,
            errorCode: ERR_DASH_DB_W_001,
            usercode: $currentUserCode,
            userRole: getUserRoleUsingUsercode(usercode: $currentUserCode),
            url: getCurrentURL(),
            detail: 'Error updating page count: ' . $ex->getMessage()
          );
          return;
        }
      }
      if($currentAttemptForUpdatingPageCount === $maxRetriesForUpdatingPageCount) {
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingPageCount);
    }
  }
