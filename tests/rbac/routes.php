<?php

declare(strict_types=1);

/*
 * Protected-route and state-changing-action inventory.
 *
 * Each action probe intentionally sends an invalid CSRF token. It verifies that
 * the endpoint rejects a mutation before using the supplied form data.
 */
return [
  'roles' => ['student', 'faculty', 'admin'],
  'routes' => [
    [
      'name' => 'Application configuration',
      'path' => '/appConfigurator/',
      'roles' => ['admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'submitActiveBatchlist'],
        ['role' => 'admin', 'field' => 'submitAppStatus'],
        ['role' => 'admin', 'field' => 'submitActiveSubjectlist'],
      ],
    ],
    [
      'name' => 'Student approval manager',
      'path' => '/approvalManager/',
      'roles' => ['admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'approveStudentRecord'],
        ['role' => 'admin', 'field' => 'deleteApprovalRecord'],
      ],
    ],
    [
      'name' => 'Attendance',
      'path' => '/attendance/',
      'roles' => ['student', 'admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'createAttendance'],
        ['role' => 'admin', 'field' => 'updateAttendance'],
        ['role' => 'admin', 'field' => 'deleteAttendance'],
      ],
    ],
    [
      'name' => 'Course materials',
      'path' => '/courseMaterials/',
      'roles' => ['student', 'faculty', 'admin'],
    ],
    [
      'name' => 'Daily class records',
      'path' => '/dailyClassRecords/',
      'roles' => ['faculty', 'admin'],
      'actions' => [
        ['role' => 'faculty', 'field' => 'submitClassRecord'],
        ['role' => 'faculty', 'field' => 'deleteClassRecord'],
        ['role' => 'admin', 'field' => 'markRecordsPaid'],
      ],
    ],
    [
      'name' => 'Daily class record chapter API',
      'path' => '/dailyClassRecords/ajax/getChapters.php?batch_code=RBAC-TEST&subject=RBAC-TEST',
      'roles' => ['faculty'],
    ],
    [
      'name' => 'Daily class record topic API',
      'path' => '/dailyClassRecords/ajax/getTopics.php?batch_code=RBAC-TEST&subject=RBAC-TEST&chapter=RBAC-TEST',
      'roles' => ['faculty'],
    ],
    [
      'name' => 'Dashboard',
      'path' => '/dashboard/',
      'roles' => ['student', 'faculty', 'admin'],
    ],
    [
      'name' => 'Student deactivation',
      'path' => '/deactivation/',
      'roles' => ['student'],
      'actions' => [
        ['role' => 'student', 'field' => 'deactivateUserBtn'],
      ],
    ],
    [
      'name' => 'Enquiry manager',
      'path' => '/enquiryManager/',
      'roles' => ['admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'submitEnquiryBtn'],
        ['role' => 'admin', 'field' => 'editEnquiryBtn'],
        ['role' => 'admin', 'field' => 'toggleReviewedBtn'],
        ['role' => 'admin', 'field' => 'deleteEnquiryBtn'],
      ],
    ],
    [
      'name' => 'Faculty manager',
      'path' => '/facultyManager/',
      'roles' => ['admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'createFacultyBtn'],
        ['role' => 'admin', 'field' => 'editFacultyBtn'],
        ['role' => 'admin', 'field' => 'deleteFacultyBtn'],
      ],
    ],
    [
      'name' => 'Logout',
      'path' => '/logout/',
      'roles' => ['student', 'faculty', 'admin'],
      'actions' => [
        ['role' => 'student', 'field' => 'logoutUser'],
        ['role' => 'faculty', 'field' => 'logoutUser'],
        ['role' => 'admin', 'field' => 'logoutUser'],
        ['role' => 'student', 'field' => 'clearRememberMe'],
        ['role' => 'faculty', 'field' => 'clearRememberMe'],
        ['role' => 'admin', 'field' => 'clearRememberMe'],
      ],
    ],
    [
      'name' => 'Notification manager',
      'path' => '/notifications/',
      'roles' => ['admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'createNotificationBtn'],
        ['role' => 'admin', 'field' => 'editNotificationBtn'],
        ['role' => 'admin', 'field' => 'deleteNotificationBtn'],
      ],
    ],
    [
      'name' => 'Profile',
      'path' => '/profile/',
      'roles' => ['student', 'faculty', 'admin'],
      'actions' => [
        ['role' => 'student', 'field' => 'saveAdditionalDetails'],
        ['role' => 'faculty', 'field' => 'saveFacultyProfileBtn'],
        ['role' => 'student', 'field' => 'saveConfigurations'],
        ['role' => 'faculty', 'field' => 'saveConfigurations'],
        ['role' => 'admin', 'field' => 'saveConfigurations'],
        ['role' => 'student', 'field' => 'revokeSession'],
        ['role' => 'faculty', 'field' => 'revokeSession'],
        ['role' => 'admin', 'field' => 'revokeSession'],
        ['role' => 'student', 'field' => 'revokeAllOtherSessions'],
        ['role' => 'faculty', 'field' => 'revokeAllOtherSessions'],
        ['role' => 'admin', 'field' => 'revokeAllOtherSessions'],
      ],
    ],
    [
      'name' => 'Test results',
      'path' => '/testResults/',
      'roles' => ['student', 'faculty', 'admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'createTest'],
        ['role' => 'admin', 'field' => 'updateTest'],
        ['role' => 'admin', 'field' => 'deleteTest'],
      ],
    ],
    [
      'name' => 'User manager',
      'path' => '/userManager/',
      'roles' => ['admin'],
      'actions' => [
        ['role' => 'admin', 'field' => 'editStudentRecord'],
        ['role' => 'admin', 'field' => 'editFacultyRecord'],
        ['role' => 'admin', 'field' => 'deleteStudentRecord'],
        ['role' => 'admin', 'field' => 'deleteFacultyRecord'],
      ],
    ],
    [
      'name' => 'Restricted account page',
      'path' => '/restricted/',
      'roles' => [],
      'special_state' => 'Requires a student account that is already malpractice-locked.',
    ],
  ],
];
