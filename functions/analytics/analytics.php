<?php
  function updatePageCount(PDO $db, string $pageIdentifier): bool {
    $currentAttemptForUpdatingPageCount = 0;
    $maxRetriesForUpdatingPageCount = 3;
    while ($currentAttemptForUpdatingPageCount < $maxRetriesForUpdatingPageCount) {
      try {
        $STMT_updatePageCount = $db->prepare(
          query: "UPDATE app_requestCounter
                  SET page_request_count = page_request_count + 1
                  WHERE page_identifier = :page_identifier"
        );

        $STMT_updatePageCount->bindValue(param: ':page_identifier', value: $pageIdentifier);
        $STMT_updatePageCount->execute();

        return $STMT_updatePageCount->rowCount() === 1;
      } 
      catch (PDOException) {
        $currentAttemptForUpdatingPageCount++;
        sleep(seconds: 5);
      }
    }
    return false;
  }
?>
