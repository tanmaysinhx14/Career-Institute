<?php
  function fetchDashboardNotifications(PDO $db, string $role, array $userRecord): array {
    try {
      if (checkForEquality(value1: $role, value2: 'student', equalityType: 'strict')) {
        $batchDetails = $userRecord['student_batch_details'] ?? null;

        $STMT_fetchStudentNotifications = $db->prepare(
          query: 'SELECT notification_heading,
                  notification_subheading,
                  notification_expire_timestamp,
                  notification_batch_value
          FROM   notification_records
          WHERE  notification_user_role        = :role
            AND  notification_expire_timestamp > NOW()
          ORDER  BY notification_expire_timestamp ASC');
        $STMT_fetchStudentNotifications->bindValue(param: ':role', value: 'student');
        $STMT_fetchStudentNotifications->execute();
        $notificationRows = $STMT_fetchStudentNotifications->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];

        return array_values(array: array_filter(array: $notificationRows, callback: function (array $row) use ($batchDetails): bool {
          $batches = json_decode(json: $row['notification_batch_value'] ?? '[]', associative: true) ?: [];
          return in_array(needle: $batchDetails, haystack: $batches, strict: true);
        }));
      }

      // Faculty → all non-expired faculty notifications (no batch check needed)
      // Admin   → all non-expired notifications of any role
      $whereRole = (checkForEquality(value1: $role, value2: 'faculty', equalityType: 'strict')) ? 'WHERE notification_user_role = :role AND notification_expire_timestamp > NOW()' : 'WHERE notification_expire_timestamp > NOW()'; // admin sees all

      $stmt = $db->prepare(
        query: "SELECT notification_heading,
                notification_subheading,
                notification_expire_timestamp,
                notification_user_role,
                notification_batch_value
        FROM   notification_records
        $whereRole
        ORDER  BY notification_expire_timestamp ASC");
      if (checkForEquality(value1: $role, value2: 'faculty', equalityType: 'strict')) {
        $stmt->bindValue(param: ':role', value: 'faculty');
      }
      $stmt->execute();
      return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    }
    catch (PDOException) {
      return [];
    }
  }