<?php
  function fetchDashboardNotifications(PDO $db2, string $role, array $userRecord): array {
    $maxRetriesForRetrievingNotifications = 3;

    for ($currentAttemptForRetrievingNotifications = 1; $currentAttemptForRetrievingNotifications <= $maxRetriesForRetrievingNotifications; $currentAttemptForRetrievingNotifications++) {
      try {
        // 1. Unified Base Query
        $STMT_fetchNotificationRecords = "SELECT notification_heading,
                                                 notification_subheading,
                                                 notification_expire_timestamp,
                                                 notification_user_role,
                                                 notification_batch_value
                                          FROM   notification_records
                                          WHERE  notification_expire_timestamp > NOW()";

        // 2. Append for Non-Admin Roles
        if ($role === 'student' || $role === 'faculty') {
          $STMT_fetchNotificationRecords .= " AND notification_user_role = :role";
        }
        $STMT_fetchNotificationRecords .= " ORDER BY notification_expire_timestamp";

        $fetchNotificationRecords = $db2->prepare(query: $STMT_fetchNotificationRecords);

        if ($role === 'student' || $role === 'faculty') {
          $fetchNotificationRecords->bindValue(param: ':role', value: $role);
        }

        $fetchNotificationRecords->execute();
        $notificationRows = $fetchNotificationRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];

        // 3. Post-Process for Student acc. to batch details
        if ($role === 'student') {
          $batchDetails = $userRecord['student_batch_details'] ?? null;

          return array_values(array: array_filter(array: $notificationRows, callback: function (array $row) use ($batchDetails): bool {
            $batches = json_decode(json: $row['notification_batch_value'] ?? '[]', associative: true) ?: [];
            return in_array(needle: $batchDetails, haystack: $batches, strict: true);
          }));
        }

        // 4. Unaltered Row for Admins
        return $notificationRows;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DASH_DB_R_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching Dashboard Notifications: ' . $ex->getMessage(),
          );
          setToast(message: ERR_DASH_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_DASH_DB_R_001['code']);
          return [];
        }

      }
      if ($currentAttemptForRetrievingNotifications === $maxRetriesForRetrievingNotifications) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DASH_DB_R_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching Dashboard Notifications: Max retry attempts exhausted.',
        );
        setToast(message: ERR_DASH_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_DASH_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForRetrievingNotifications);
    }

    return []; // Defense for Return Type
  }
