<?php
  // Currently not in implementation
  function updatePageCount(PDO $db2, string $currentUserCode, string $pageIdentifier): void {
    $maxRetriesForUpdatingPageCount = 3;
    for ($currentAttemptForUpdatingPageCount = 1;
         $currentAttemptForUpdatingPageCount <= $maxRetriesForUpdatingPageCount;
         $currentAttemptForUpdatingPageCount++) {
      try {
        $updatePageCount = $db2->prepare(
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
            db2: $db2,
            errorCode: ERR_DASH_DB_W_001,

            usercode: !empty($currentUserCode) ? $currentUserCode : null,
            userRole: !empty($currentUserCode) ? getUserRoleUsingUsercode(usercode: $currentUserCode) : null,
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
