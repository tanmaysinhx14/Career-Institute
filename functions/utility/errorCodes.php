<?php
  // Module Prefixes
  /* Module                       Prefix
   * App Configurator              CFGR
   * Approval Manager              APPR
   * Attendance                    ATTD
   * Change Password               CPWD
   * Cron Jobs                     CRON
   * Daily Class Records           DCRS
   * Dashboard                     DASH
   * Deactivation                  DEAC
   * Enquiry Manager               ENQR
   * Faculty Manager               FACM
   * Functions                     FUNC
   * Login                         AUTH
   * Logout                        LGOT
   * Notifications                 NOTF
   * Profile                       PROF
   * Register                      REGS
   * Routines                      ROUT
   * Test Results                  TSTR
   * User Manager                  USRM
   */

  // Type Suffixes:
  /* Type                                 Code
   * Database read failure                DB_R
   * Database write failure               DB_W
   * Transaction failure                  DB_T
   * Mail send failure                    ML_S
   * Mail parse failure                   ML_P
   * Server / runtime error               SV
   * Security/crypto primitive failure    SC
   * Backend Validation failure           VL
   */

  /*
   * Code               | Module                | File/URL                                  | Trigger Condition                                              | Severity
   * CI-CFGR-DB_W-001   | App Configurator      | functions/workers/appConfigurator.php     | Active batch list update fails.
   * CI-CFGR-DB_W-002   | App Configurator      | functions/workers/appConfigurator.php     | Active batch list update retries are exhausted.                | error
   * CI-CFGR-DB_W-003   | App Configurator      | functions/workers/appConfigurator.php     | App status update fails.                                       | error
   * CI-CFGR-DB_W-004   | App Configurator      | functions/workers/appConfigurator.php     | App status update retries are exhausted.                       | error
   * CI-CFGR-DB_W-005   | App Configurator      | functions/workers/appConfigurator.php     | Subject list update fails.                                     | error
   * CI-CFGR-DB_W-006   | App Configurator      | functions/workers/appConfigurator.php     | Subject list update retries are exhausted.                     | error
   *
   * CI-APPR-DB_R-001   | Approval Manager      | functions/workers/approvalManager.php     | Approval list fetch fails.
   * CI-APPR-DB_R-002   | Approval Manager      | functions/workers/approvalManager.php     | Approval list fetch retries are exhausted.                     | error
   * CI-APPR-ML_S-001   | Approval Manager      | functions/workers/approvalManager.php     | Approval success mail sent retries are exhausted.              | error
   * CI-APPR-DB_W-001   | Approval Manager      | functions/workers/approvalManager.php     | Student approval transaction fails.                            | error
   * CI-APPR-DB_W-002   | Approval Manager      | functions/workers/approvalManager.php     | Student approval retries are exhausted.                        | error
   * CI-APPR-DB_W-003   | Approval Manager      | functions/workers/approvalManager.php     | Approval record delete fails.                                  | error
   * CI-APPR-DB_W-004   | Approval Manager      | functions/workers/approvalManager.php     | Approval record delete retries are exhausted.                  | error
   *
   * CI-ATTD-DB_R-001   | Attendance            | functions/workers/attendance.php          | Attendance using batch code fetch fails.                       | error
   * CI-ATTD-DB_R-002   | Attendance            | functions/workers/attendance.php          | Attendance using batch code fetch retries are exhausted.       | error
   * CI-ATTD-DB_R-003   | Attendance            | functions/workers/attendance.php          | Attendance record presence check fails.                        | error
   * CI-ATTD-DB_R-004   | Attendance            | functions/workers/attendance.php          | Attendance record presence check retries are exhausted.        | error
   * CI-ATTD-DB_R-005   | Attendance            | functions/workers/attendance.php          | Student attendance record fetch fails.                         | error
   * CI-ATTD-DB_R-006   | Attendance            | functions/workers/attendance.php          | Student attendance record fetch retries are exhausted.         | error
   * CI-ATTD-DB_W-001   | Attendance            | functions/workers/attendance.php          | Attendance insert fails.                                       | error
   * CI-ATTD-DB_W-002   | Attendance            | functions/workers/attendance.php          | Attendance insert retries are exhausted.                       | error
   * CI-ATTD-DB_W-003   | Attendance            | functions/workers/attendance.php          | Attendance update fails.                                       | error
   * CI-ATTD-DB_W-004   | Attendance            | functions/workers/attendance.php          | Attendance update retries are exhausted.                       | error
   * CI-ATTD-DB_W-005   | Attendance            | functions/workers/attendance.php          | Attendance delete fails.                                       | error
   * CI-ATTD-DB_W-006   | Attendance            | functions/workers/attendance.php          | Attendance delete retries are exhausted.                       | error
   *
   * CI-CPWD-DB_W-001   | Change Password       | functions/workers/changePassword.php      | Password update query fails.                                   | error
   * CI-CPWD-DB_W-002   | Change Password       | functions/workers/changePassword.php      | Password update query retries are exhausted.                   | error
   * CI-CPWD-ML_S-001   | Change Password       | functions/workers/changePassword.php      | Password reset OTP email queue fails.                          | error
   * CI-CPWD-ML_S-002   | Change Password       | functions/workers/changePassword.php      | Password reset OTP email queue retries are exhausted.          | error
   * CI-CPWD-ML_S-003   | Change Password       | functions/workers/changePassword.php      | Password reset success email could not be queued.              | warning
   *
   * CI-CRON-ML_S-001   | Cron Jobs             | cronJobs/sendQueuedEmails.php             | Queued email cron records a mail processing failure.           | warning
   * CI-CRON-DB_W-001   | Cron Jobs             | cronJobs/clearDeviceDetails.php           | Device session cleanup delete fails.                           | warning
   * CI-CRON-DB_W-002   | Cron Jobs             | cronJobs/clearExpiredNotifications.php    | Expired notification delete fails.                             | warning
   * CI-CRON-DB_W-003   | Cron Jobs             | cronJobs/deleteDeactivatedUsers.php       | Deactivated student delete fails.                              | warning
   * CI-CRON-DB_W-004   | Cron Jobs             | cronJobs/deleteDeactivatedUsers.php       | Student Deactivation script threw an exception.                | error
   * CI-CRON-DB_W-005   | Cron Jobs             | cronJobs/decayMalpracticeCounters.php     | Malpractice counter decay operation fails.                     | error
   * CI-CRON-DB_W-006   | Cron Jobs             | cronJobs/decayMalpracticeCounters.php     | Malpractice activity report generation fails.                  | error
   * CI-CRON-DB_W-007   | Cron Jobs             | cronJobs/decayMalpracticeCounters.php     | Rate limit cleanup fails.                                      | error
   *
   * CI-DCRS-DB_R-001   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty Batch-Subject Pair fetch fails.                        | error
   * CI-DCRS-DB_R-002   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty Batch-Subject Pair fetch retries are exhausted.        | error
   * CI-DCRS-DB_R-003   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty Class Records fetch fails.                             | error
   * CI-DCRS-DB_R-004   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty Class Records fetch retries are exhausted.             | error
   * CI-DCRS-DB_R-005   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty DCR Stats fetch fails.                                 | error
   * CI-DCRS-DB_R-006   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty DCR Stats fetch retries are exhausted.                 | error
   * CI-DCRS-DB_R-007   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty User Details fetch fails.                              | error
   * CI-DCRS-DB_R-008   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Faculty User Details fetch retries are exhausted.              | error
   * CI-DCRS-DB_R-009   | Daily Class Records   | functions/workers/dailyClassRecords.php   | DCR Records fetch fails.                                       | error
   * CI-DCRS-DB_R-010   | Daily Class Records   | functions/workers/dailyClassRecords.php   | DCR Records fetch retries are exhausted.                       | error
   * CI-DCRS-DB_R-011   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Payment Preview fetch fails.                                   | error
   * CI-DCRS-DB_R-012   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Payment Preview fetch retries are exhausted.                   | error
   * CI-DCRS-DB_T-001   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Payment marking transaction fails.                             | error
   * CI-DCRS-DB_T-002   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Payment marking transaction retries are exhausted.             | error
   * CI-DCRS-DB_W-001   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Daily class record insert fails.                               | error
   * CI-DCRS-DB_W-002   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Daily class record insert retries are exhausted.               | error
   * CI-DCRS-DB_W-003   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Daily class record delete fails.                               | error
   * CI-DCRS-DB_W-004   | Daily Class Records   | functions/workers/dailyClassRecords.php   | Daily class record delete retries are exhausted.               | error
   * CI-DCRS-SV-001     | Daily Class Records   | functions/workers/dailyClassRecords.php   | Payment reference generation fails.                            | error
   *
   * CI-DASH-DB_R-001   | Dashboard             | functions/workers/dashboard.php           | Dashboard Notifications fetch fails.                           | error
   * CI-DASH-DB_R-002   | Dashboard             | functions/workers/dashboard.php           | Dashboard Notifications fetch retries are exhausted.           | error
   *
   * CI-DEAC-ML_S-001   | Deactivation          | functions/workers/deactivation.php        | Deactivation attempt email could not be queued.                | warning
   * CI-DEAC-ML_S-002   | Deactivation          | functions/workers/deactivation.php        | Exception thrown while queueing deactivation attempt email.    | warning
   * CI-DEAC-DB_W-001   | Deactivation          | functions/workers/deactivation.php        | User deactivation update fails.                                | error
   * CI-DEAC-DB_W-002   | Deactivation          | functions/workers/deactivation.php        | User deactivation update retries are exhausted.                | error
   *
   * CI-ENQR-DB_W-001   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry create fails.                                          | error
   * CI-ENQR-DB_W-002   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry create retries are exhausted.                          | error
   * CI-ENQR-DB_W-003   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry update fails.                                          | error
   * CI-ENQR-DB_W-004   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry update retries are exhausted.                          | error
   * CI-ENQR-DB_W-005   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry delete fails.                                          | error
   * CI-ENQR-DB_W-006   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry delete retries are exhausted.                          | error
   * CI-ENQR-DB_W-007   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry status update fails.                                   | error
   * CI-ENQR-DB_W-008   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry status update retries are exhausted.                   | error
   * CI-ENQR-DB_R-001   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry list fetch fails.                                      | error
   * CI-ENQR-DB_R-002   | Enquiry Manager       | functions/workers/enquiryManager.php      | Enquiry list fetch retries are exhausted.                      | error
   *
   * CI-FACM-ML_S-001   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty activation email send retries are exhausted.           | error
   * CI-FACM-DB_W-001   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty account create fails.                                  | error
   * CI-FACM-DB_W-002   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty account create retries are exhausted.                  | error
   * CI-FACM-DB_W-003   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty record update fails.                                   | error
   * CI-FACM-DB_W-004   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty record update retries are exhausted.                   | error
   * CI-FACM-DB_R-001   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty record fetch fails.                                    | error
   * CI-FACM-DB_R-002   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty record fetch retries are exhausted.                    | error
   * CI-FACM-DB_R-003   | Faculty Manager       | functions/workers/facultyManager.php      | Faculty duplicate check fails.                                 | error
   *
   * CI-FUNC-DB_R-001   | Functions             | functions/database/dataRetrievers.php     | Check User Record fails.                                       | error
   * CI-FUNC-DB_R-002   | Functions             | functions/database/dataRetrievers.php     | Check User Record retries are exhausted.                       | error
   * CI-FUNC-DB_R-003   | Functions             | functions/database/dataRetrievers.php     | Fetch User Record fails.                                       | error
   * CI-FUNC-DB_R-004   | Functions             | functions/database/dataRetrievers.php     | Fetch User Record retries are exhausted.                       | error
   * CI-FUNC-DB_R-005   | Functions             | functions/database/dataRetrievers.php     | Fetch Multiple User Record fails.                              | error
   * CI-FUNC-DB_R-006   | Functions             | functions/database/dataRetrievers.php     | Fetch Multiple User Record retries are exhausted.              | error
   * CI-FUNC-DB_R-007   | Functions             | functions/database/dataRetrievers.php     | App status availability check fails.                           | error
   * CI-FUNC-DB_R-008   | Functions             | functions/database/dataRetrievers.php     | App status availability check retries are exhausted.           | error
   * CI-FUNC-DB_R-009   | Functions             | functions/database/dataRetrievers.php     | Active batch list fetch fails.                                 | error
   * CI-FUNC-DB_R-010   | Functions             | functions/database/dataRetrievers.php     | Active batch list fetch retries are exhausted.                 | error
   * CI-FUNC-DB_R-029   |
   *
   *
   * Edit all DB_Rs
   *
   *
   * CI-FUNC-DB_R-030   |
   * CI-FUNC-DB_R-011   | Functions             | functions/database/dataRetrievers.php     | Active subject list fetch fails.                               | error
   * CI-FUNC-DB_R-012   | Functions             | functions/database/dataRetrievers.php     | Active subject list fetch retries are exhausted.               | error
   * CI-FUNC-DB_T-001   | Functions             | functions/database/userLifecycle.php      | User Record deletion fails.                                    | error
   * CI-FUNC-DB_T-002   | Functions             | functions/database/userLifecycle.php      | User Record deletion retries are exhausted.                    | error
   * CI-FUNC-DB_R-013   | Functions             | functions/time/rateLimiting.php           | Database rate limit status fetch fails.                        | error
   * CI-FUNC-DB_R-014   | Functions             | functions/time/rateLimiting.php           | Database rate limit status fetch retries are exhausted.        | error
   * CI-FUNC-DB_R-015   | Functions             | functions/time/rateLimiting.php           | Database rate limit failure registration fails.                | error
   * CI-FUNC-DB_R-016   | Functions             | functions/time/rateLimiting.php           | Database rate limit failure registration retries are exhausted.| error
   * CI-FUNC-DB_R-017   | Functions             | functions/time/rateLimiting.php           | Database rate limit clearance fails.                           | error
   * CI-FUNC-DB_R-018   | Functions             | functions/time/rateLimiting.php           | Database rate limit clearance retries are exhausted.           | error
   * CI-FUNC-DB_R-019   | Functions             | functions/time/rateLimiting.php           | Database column existence check fails.                         | error
   * CI-FUNC-DB_R-020   | Functions             | functions/time/rateLimiting.php           | Database column existence check retries are exhausted.         | error
   * CI-FUNC-DB_R-021   | Functions             | functions/time/rateLimiting.php           | User timestamp rate limit status fetch fails.                  | error
   * CI-FUNC-DB_R-022   | Functions             | functions/time/rateLimiting.php           | User timestamp rate limit status fetch retries are exhausted.  | error
   * CI-FUNC-DB_R-023   | Functions             | functions/time/rateLimiting.php           | User rate limit timestamp update fails.                        | error
   * CI-FUNC-DB_R-024   | Functions             | functions/time/rateLimiting.php           | User rate limit timestamp update retries are exhausted.        | error
   * CI-FUNC-DB_W-001   | Functions             | functions/time/timestamps.php             | OTP Request Timestamp update fails.                            | error
   * CI-FUNC-DB_W-002   | Functions             | functions/time/timestamps.php             | OTP Request Timestamp update retries are exhausted.            | error
   * CI-FUNC-DB_T-003   | Functions             | functions/utility/sessionHandler.php      | Remember me session rotation fails.                            | error
   * CI-FUNC-DB_T-004   | Functions             | functions/utility/sessionHandler.php      | Remember me session rotation retries are exhausted.            | error
   * CI-FUNC-DB_R-025   | Functions             | functions/utility/sessionHandler.php      | Touching User Rate Limit timestamp fails.                      | error
   * CI-FUNC-DB_R-026   | Functions             | functions/utility/sessionHandler.php      | Touching User Rate Limit timestamp retries are exhausted.      | error
   * CI-FUNC-DB_R-027   | Functions             | functions/utility/sessionHandler.php      | Device session record fetch fails.                             | error
   * CI-FUNC-DB_R-028   | Functions             | functions/utility/sessionHandler.php      | Device session record fetch retries are exhausted.             | error
   * CI-FUNC-DB_W-003   | Functions             | functions/utility/sessionHandler.php      | Session activity update fails.                                 | error
   * CI-FUNC-DB_W-004   | Functions             | functions/utility/sessionHandler.php      | Session activity update retries are exhausted.                 | error
   * CI-FUNC-DB_W-005   | Functions             | functions/utility/sessionHandler.php      | Remember-me data deletion fails.                               | error
   * CI-FUNC-DB_W-006   | Functions             | functions/utility/sessionHandler.php      | Remember-me data deletion retries are exhausted.               | error
   * CI-FUNC-DB_W-007   | Functions             | functions/utility/sessionHandler.php      | Remember-me device specific deletion fails.                    | error
   * CI-FUNC-DB_W-008   | Functions             | functions/utility/sessionHandler.php      | Remember-me device specific deletion retries are exhausted.    | error
   * CI-FUNC-DB_T-005   | Functions             | functions/utility/sessionHandler.php      | Saving Device Details fails.                                   | error
   * CI-FUNC-DB_T-006   | Functions             | functions/utility/sessionHandler.php      | Saving Device Details retries are exhausted.                   | error
   * CI-FUNC-SV-001     | Routines              | functions/mail/mailer.php                 | Mailer bootstrap configuration fails.                          | error
   * CI-FUNC-DB_W-009   | Functions             | functions/mail/mailer.php                 | Queuing email record fails.                                    | error
   * CI-FUNC-DB_W-010   | Functions             | functions/mail/mailer.php                 | Queuing email record retries are exhausted.                    | error
   * CI-FUNC-ML_P-001   | Functions             | functions/mail/mailer.php                 | Outgoing email recipient parsing fails.                        | error
   * CI-FUNC-SV-002     | Functions             | functions/utility/utilities.php           | Password-reset OTP generation fails.                           | error
   * CI-FUNC-SC-001     | Functions             | functions/utility/sessionHandler.php      | Remember-me token encryption fails.                            | error
   * CI-FUNC-DB_W-009   | Functions             | functions/mail/mailer.php                 | Queued email record insert fails.                              | error
   * CI-FUNC-DB_W-010   | Functions             | functions/mail/mailer.php                 | Queued email record insert retries are exhausted.              | error
   *
   * CI-AUTH-DB_W-001   | Authentication        | functions/workers/login.php               | Student account reactivation update fails.                     | error
   * CI-AUTH-DB_W-002   | Authentication        | functions/workers/login.php               | Student account reactivation update retries are exhausted.     | error
   * CI-AUTH-ML_S-001   | Authentication        | functions/workers/login.php               | Login attempt notification queuing retries are exhausted.      | error
   * CI-AUTH-ML_S-002   | Authentication        | functions/workers/login.php               | Reactivation notification could not be queued.                 | warning
   *
   * CI-NOTF-DB_R-001   | Notifications         | functions/workers/notifications.php       | Notification record fetch fails.                               | error
   * CI-NOTF-DB_W-001   | Notifications         | functions/workers/notifications.php       | Notification create fails.                                     | error
   * CI-NOTF-DB_W-002   | Notifications         | functions/workers/notifications.php       | Notification update fails.                                     | error
   * CI-NOTF-DB_W-003   | Notifications         | functions/workers/notifications.php       | Notification delete fails.                                     | error
   *
   * CI-PROF-DB_W-001   | Profile               | functions/workers/profile.php             | Student first-time profile creation fails.                     | error
   * CI-PROF-DB_W-002   | Profile               | functions/workers/profile.php             | Student profile detail update fails.                           | error
   * CI-PROF-DB_W-003   | Profile               | functions/workers/profile.php             | Student email preference update fails.                         | error
   * CI-PROF-DB_W-004   | Profile               | functions/workers/profile.php             | Faculty first-time profile save fails.                         | error
   * CI-PROF-DB_W-005   | Profile               | functions/workers/profile.php             | Faculty profile update fails.                                  | error
   * CI-PROF-DB_W-006   | Profile               | functions/workers/profile.php             | Faculty email preference update fails.                         | error
   * CI-PROF-DB_W-007   | Profile               | functions/workers/profile.php             | Admin email preference update fails.                           | error
   * CI-PROF-DB_R-001   | Profile               | functions/workers/profile.php             | Active session fetch fails.                                    | error
   * CI-PROF-DB_R-002   | Profile               | functions/workers/profile.php             | Active session fetch retries are exhausted.                    | error
   *
   * CI-REGS-DB_W-001   | Registration          | functions/workers/register.php            | Approval registration record insert fails.                     | error
   * CI-REGS-DB_W-002   | Registration          | functions/workers/register.php            | Approval registration record insert retries are exhausted.     | error
   * CI-REGS-ML_P-001   | Registration          | functions/workers/register.php            | Registration activation email address parsing fails.           | error
   * CI-REGS-ML_S-001   | Registration          | functions/workers/register.php            | Registration activation mail send fails.                       | error
   *
   * CI-ROUT-ML_S-001   | Routines              | functions/mail/mailer.php                 | Outgoing email send fails.                                     | error
   * CI-ROUT-DB_W-001   | Routines              | functions/utility/errorLogger.php         | Deprecated legacy database logger fallback is used.            | error
   * CI-ROUT-ML_S-001   | Routines              | functions/utility/errorLogger.php         | Deprecated legacy mail logger fallback is used.                | error
   * CI-ROUT-SV-001     | Routines              | functions/utility/errorLogger.php         | Deprecated legacy server logger fallback is used.              | error
   *
   * CI-TSTR-DB_W-001   | Test Results          | functions/workers/testResults.php         | Batch Rank Cache invalidation fails.                           | error
   * CI-TSTR-DB_W-002   | Test Results          | functions/workers/testResults.php         | Batch Rank Cache invalidation retries are exhausted.           | error
   * CI-TSTR-DB_R-001   | Test Results          | functions/workers/testResults.php         | Rank Table computation fails.                                  | error
   * CI-TSTR-DB_R-002   | Test Results          | functions/workers/testResults.php         | Rank Table computation retries are exhausted.                  | error
   * CI-TSTR-DB_T-001   | Test Results          | functions/workers/testResults.php         | Test Definition insertion fails.                               | error
   * CI-TSTR-DB_T-002   | Test Results          | functions/workers/testResults.php         | Test Definition insertion retries are exhausted.               | error
   * CI-TSTR-DB_T-003   | Test Results          | functions/workers/testResults.php         | Test Definition update fails.                                  | error
   * CI-TSTR-DB_T-004   | Test Results          | functions/workers/testResults.php         | Test Definition update retries are exhausted.                  | error
   * CI-TSTR-DB_W-003   | Test Results          | functions/workers/testResults.php         | Test Definition deletion fails.                                | error
   * CI-TSTR-DB_W-004   | Test Results          | functions/workers/testResults.php         | Test Definition deletion retries are exhausted.                | error
   * CI-TSTR-DB_R-003   | Test Results          | functions/workers/testResults.php         | Batch Test Definition fetch fails.                             | error
   * CI-TSTR-DB_R-004   | Test Results          | functions/workers/testResults.php         | Batch Test Definition fetch retries are exhausted.             | error
   * CI-TSTR-DB_R-005   | Test Results          | functions/workers/testResults.php         | Batch Test Scores fetch fails.                                 | error
   * CI-TSTR-DB_R-006   | Test Results          | functions/workers/testResults.php         | Batch Test Scores fetch retries are exhausted.                 | error
   * CI-TSTR-DB_R-007   | Test Results          | functions/workers/testResults.php         | Faculty Batch-Subject map fetch fails.                         | error
   * CI-TSTR-DB_R-008   | Test Results          | functions/workers/testResults.php         | Faculty Batch-Subject map fetch retries are exhausted.         | error
   * CI-TSTR-SV-001     | Test Results          | functions/workers/testResults.php         | Datetime for Student Monthly Trends generation fails.          | error
   * CI-TSTR-DB_R-009   | Test Results          | functions/workers/testResults.php         | Student monthly trend fetch fails.                             | error
   * CI-TSTR-DB_R-010   | Test Results          | functions/workers/testResults.php         | Student monthly trend fetch retries are exhausted.             | error
   * CI-TSTR-DB_R-011   | Test Results          | functions/workers/testResults.php         | Student subject trend fetch fails.                             | error
   * CI-TSTR-DB_R-012   | Test Results          | functions/workers/testResults.php         | Student subject trend fetch retries are exhausted.             | error
   * CI-TSTR-DB_R-013   | Test Results          | functions/workers/testResults.php         | Cached Batch Rank Table fetch fails.                           | error
   * CI-TSTR-DB_R-014   | Test Results          | functions/workers/testResults.php         | Cached Batch Rank Table fetch retries are exhausted.           | error
   * CI-TSTR-DB_R-015   | Test Results          | functions/workers/testResults.php         | Yearly Batch Test record fetch fails.                          | error
   * CI-TSTR-DB_R-016   | Test Results          | functions/workers/testResults.php         | Yearly Batch Test record fetch retries are exhausted.          | error
   *
   * CI-USRM-DB_W-001   | User Manager          | functions/workers/userManager.php         | Student record delete fails.                                   | error
   * CI-USRM-DB_W-002   | User Manager          | functions/workers/userManager.php         | Faculty record delete fails.                                   | error
   * CI-USRM-DB_R-001   | User Manager          | functions/workers/userManager.php         | Student record fetch fails.                                    | error
   * CI-USRM-DB_R-002   | User Manager          | functions/workers/userManager.php         | Student record fetch retries are exhausted.                    | error
   * CI-USRM-DB_R-003   | User Manager          | functions/workers/userManager.php         | Faculty record fetch fails.                                    | error
   * CI-USRM-DB_R-004   | User Manager          | functions/workers/userManager.php         | Faculty record fetch retries are exhausted.                    | error
   * CI-USRM-DB_R-005   | User Manager          | functions/workers/userManager.php         | Administrator record fetch fails.                              | error
   * CI-USRM-DB_R-006   | User Manager          | functions/workers/userManager.php         | Administrator record fetch retries are exhausted.              | error
   * CI-USRM-DB_R-007   | User Manager          | functions/workers/userManager.php         | Student email record check fails.                              | error
   * CI-USRM-DB_R-008   | User Manager          | functions/workers/userManager.php         | Student email record check retries are exhausted.              | error
   * CI-USRM-DB_R-009   | User Manager          | functions/workers/userManager.php         | Student username record check fails.                           | error
   * CI-USRM-DB_R-010   | User Manager          | functions/workers/userManager.php         | Student username record check retries are exhausted.           | error
   * CI-USRM-DB_R-011   | User Manager          | functions/workers/userManager.php         | Faculty email record check fails.                              | error
   * CI-USRM-DB_R-012   | User Manager          | functions/workers/userManager.php         | Faculty email record check retries are exhausted.              | error
   * CI-USRM-DB_R-013   | User Manager          | functions/workers/userManager.php         | Faculty username record check fails.                           | error
   * CI-USRM-DB_R-014   | User Manager          | functions/workers/userManager.php         | Faculty username record check retries are exhausted.           | error
   * CI-USRM-DB_R-015   | User Manager          | functions/workers/userManager.php         | Managed usercode fetch fails.                                  | error
   * CI-USRM-DB_R-016   | User Manager          | functions/workers/userManager.php         | Managed usercode fetch retries are exhausted.                  | error
   * CI-USRM-DB_T-001   | User Manager          | functions/workers/userManager.php         | Student record update fails.                                   | error
   * CI-USRM-DB_T-002   | User Manager          | functions/workers/userManager.php         | Student record update retries are exhausted.                   | error
   * CI-USRM-DB_T-003   | User Manager          | functions/workers/userManager.php         | Faculty record update fails.                                   | error
   * CI-USRM-DB_T-004   | User Manager          | functions/workers/userManager.php         | Faculty record update retries are exhausted.                   | error
   */

  const ERR_CFGR_DB_W_001 = [
    'code' => 'CI-CFGR-DB_W-001',
    'module' => 'App Configurator',
    'type' => 'DB_W',
    'admin_msg' => 'Active batch list update fails.',
    'public_msg' => 'We could not update the batch list right now. Please try again.',
    'severity' => 'error'];

  const ERR_CFGR_DB_W_002 = [
    'code' => 'CI-CFGR-DB_W-002',
    'module' => 'App Configurator',
    'type' => 'DB_W',
    'admin_msg' => 'Active batch list update retries are exhausted.',
    'public_msg' => 'We could not update the batch list right now. Please try again.',
    'severity' => 'error'];

  const ERR_CFGR_DB_W_003 = [
    'code' => 'CI-CFGR-DB_W-003',
    'module' => 'App Configurator',
    'type' => 'DB_W',
    'admin_msg' => 'App status update fails.',
    'public_msg' => 'We could not update the app status right now. Please try again.',
    'severity' => 'error'];

  const ERR_CFGR_DB_W_004 = [
    'code' => 'CI-CFGR-DB_W-004',
    'module' => 'App Configurator',
    'type' => 'DB_W',
    'admin_msg' => 'App status update retries are exhausted.',
    'public_msg' => 'We could not update the app status right now. Please try again.',
    'severity' => 'error'];

  const ERR_CFGR_DB_W_005 = [
    'code' => 'CI-CFGR-DB_W-005',
    'module' => 'App Configurator',
    'type' => 'DB_W',
    'admin_msg' => 'Subject list update fails.',
    'public_msg' => 'We could not update the subject list right now. Please try again.',
    'severity' => 'error'];

  const ERR_CFGR_DB_W_006 = [
    'code' => 'CI-CFGR-DB_W-006',
    'module' => 'App Configurator',
    'type' => 'DB_W',
    'admin_msg' => 'Subject list update retries are exhausted.',
    'public_msg' => 'We could not update the subject list right now. Please try again.',
    'severity' => 'error'];

  const ERR_APPR_DB_R_001 = [
    'code' => 'CI-APPR-DB_R-001',
    'module' => 'Approval Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Approval list fetch fails.',
    'public_msg' => 'We could not load approval records right now. Please try again.',
    'severity' => 'error'];

  const ERR_APPR_DB_R_002 = [
    'code' => 'CI-APPR-DB_R-002',
    'module' => 'Approval Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Approval list fetch retries are exhausted.',
    'public_msg' => 'We could not load approval records right now. Please try again.',
    'severity' => 'error'];
  const ERR_APPR_ML_S_001 = [
    'code' => 'CI-APPR-ML_S-001',
    'module' => 'Approval Manager',
    'type' => 'ML_S',
    'admin_msg' => 'Approval success mail sent retries are exhausted.',
    'public_msg' => 'We could not send approval mail right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_APPR_DB_W_001 = [
    'code' => 'CI-APPR-DB_W-001',
    'module' => 'Approval Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Student approval transaction fails.',
    'public_msg' => 'We could not approve the student right now. Please try again.',
    'severity' => 'error'];

  const ERR_APPR_DB_W_002 = [
    'code' => 'CI-APPR-DB_W-002',
    'module' => 'Approval Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Student approval retries are exhausted.',
    'public_msg' => 'We could not approve the student right now. Please try again later.',
    'severity' => 'error'];

  const ERR_APPR_DB_W_003 = [
    'code' => 'CI-APPR-DB_W-003',
    'module' => 'Approval Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Approval record delete fails.',
    'public_msg' => 'We could not delete the approval record right now. Please try again.',
    'severity' => 'error'];

  const ERR_APPR_DB_W_004 = [
    'code' => 'CI-APPR-DB_W-004',
    'module' => 'Approval Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Approval record delete retries are exhausted.',
    'public_msg' => 'We could not delete the approval record right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_R_001 = [
    'code' => 'CI-ATTD-DB_R-001',
    'module' => 'Attendance',
    'type' => 'DB_R',
    'admin_msg' => 'Attendance using batch code fetch fails.',
    'public_msg' => 'We could not load attendance records right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_R_002 = [
    'code' => 'CI-ATTD-DB_R-002',
    'module' => 'Attendance',
    'type' => 'DB_R',
    'admin_msg' => 'Attendance using batch code fetch retries are exhausted.',
    'public_msg' => 'We could not load attendance records right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_R_003 = [
    'code' => 'CI-ATTD-DB_R-003',
    'module' => 'Attendance',
    'type' => 'DB_R',
    'admin_msg' => 'Attendance record presence check fails.',
    'public_msg' => 'We could not load attendance records right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_R_004 = [
    'code' => 'CI-ATTD-DB_R-004',
    'module' => 'Attendance',
    'type' => 'DB_R',
    'admin_msg' => 'Attendance record presence check retries are exhausted.',
    'public_msg' => 'We could not load attendance records right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_R_005 = [
    'code' => 'CI-ATTD-DB_R-005',
    'module' => 'Attendance',
    'type' => 'DB_R',
    'admin_msg' => 'Student attendance record fetch fails.',
    'public_msg' => 'We could not load attendance records right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_R_006 = [
    'code' => 'CI-ATTD-DB_R-006',
    'module' => 'Attendance',
    'type' => 'DB_R',
    'admin_msg' => 'Student attendance record fetch retries are exhausted.',
    'public_msg' => 'We could not load attendance records right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_W_001 = [
    'code' => 'CI-ATTD-DB_W-001',
    'module' => 'Attendance',
    'type' => 'DB_W',
    'admin_msg' => 'Attendance insert fails.',
    'public_msg' => 'We could not save attendance right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_W_002 = [
    'code' => 'CI-ATTD-DB_W-002',
    'module' => 'Attendance',
    'type' => 'DB_W',
    'admin_msg' => 'Attendance insert retries are exhausted.',
    'public_msg' => 'We could not save attendance right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_W_003 = [
    'code' => 'CI-ATTD-DB_W-003',
    'module' => 'Attendance',
    'type' => 'DB_W',
    'admin_msg' => 'Attendance update fails.',
    'public_msg' => 'We could not update attendance right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_W_004 = [
    'code' => 'CI-ATTD-DB_W-004',
    'module' => 'Attendance',
    'type' => 'DB_W',
    'admin_msg' => 'Attendance update retries are exhausted.',
    'public_msg' => 'We could not update attendance right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_W_005 = [
    'code' => 'CI-ATTD-DB_W-005',
    'module' => 'Attendance',
    'type' => 'DB_W',
    'admin_msg' => 'Attendance delete fails.',
    'public_msg' => 'We could not delete attendance right now. Please try again.',
    'severity' => 'error'];

  const ERR_ATTD_DB_W_006 = [
    'code' => 'CI-ATTD-DB_W-006',
    'module' => 'Attendance',
    'type' => 'DB_W',
    'admin_msg' => 'Attendance delete retries are exhausted.',
    'public_msg' => 'We could not delete attendance right now. Please try again.',
    'severity' => 'error'];

  const ERR_CPWD_ML_S_001 = [
    'code' => 'CI-CPWD-ML_S-001',
    'module' => 'Change Password',
    'type' => 'ML_S',
    'admin_msg' => 'Password reset OTP queue fails.',
    'public_msg' => 'We could not send the password reset code right now. Please try again.',
    'severity' => 'error'];

  const ERR_CPWD_ML_S_002 = [
    'code' => 'CI-CPWD-ML_S-002',
    'module' => 'Change Password',
    'type' => 'ML_S',
    'admin_msg' => 'Password reset OTP queue retries are exhausted.',
    'public_msg' => 'We could not send the password reset code right now. Please try again.',
    'severity' => 'error'];

  const ERR_CPWD_ML_S_003 = [
    'code' => 'CI-CPWD-ML_S-003',
    'module' => 'Change Password',
    'type' => 'ML_S',
    'admin_msg' => 'Password reset success email could not be queued.',
    'public_msg' => 'Your password was changed, but the confirmation email could not be queued.',
    'severity' => 'warning'];

  const ERR_CPWD_DB_W_001 = [
    'code' => 'CI-CPWD-DB_W-001',
    'module' => 'Change Password',
    'type' => 'DB_W',
    'admin_msg' => 'Password update query fails.',
    'public_msg' => 'We could not update the password right now. Please try again.',
    'severity' => 'error'];

  const ERR_CPWD_DB_W_002 = [
    'code' => 'CI-CPWD-DB_W-002',
    'module' => 'Change Password',
    'type' => 'DB_W',
    'admin_msg' => 'Password update query retries are exhausted.',
    'public_msg' => 'We could not update the password right now. Please try again.',
    'severity' => 'error'];

  const ERR_CRON_ML_S_001 = [
    'code' => 'CI-CRON-ML_S-001',
    'module' => 'Cron Jobs',
    'type' => 'ML_S',
    'admin_msg' => 'Queued email cron captured a mail processing failure.',
    'public_msg' => 'A scheduled email task fails.',
    'severity' => 'warning'];

  const ERR_CRON_DB_W_001 = [
    'code' => 'CI-CRON-DB_W-001',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Device session cleanup delete fails.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];

  const ERR_CRON_DB_W_002 = [
    'code' => 'CI-CRON-DB_W-002',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Expired notification delete fails.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];

  const ERR_CRON_DB_W_003 = [
    'code' => 'CI-CRON-DB_W-003',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Deactivated student delete fails.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_004 = [
    'code' => 'CI-CRON-DB_W-004',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Student Deactivation script threw an exception.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_005 = [
    'code' => 'CI-CRON-DB_W-005',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Malpractice counter decay operation fails.',
    'public_msg' => 'A scheduled maintenance task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_006 = [
    'code' => 'CI-CRON-DB_W-006',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Malpractice activity report generation fails.',
    'public_msg' => 'A scheduled reporting task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_007 = [
    'code' => 'CI-CRON-DB_W-007',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Rate limit cleanup fails.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];

  const ERR_DCRS_DB_W_001 = [
    'code' => 'CI-DCRS-DB_W-001',
    'module' => 'Daily Class Records',
    'type' => 'DB_W',
    'admin_msg' => 'Daily class record insert fails.',
    'public_msg' => 'We could not save the class record right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_W_002 = [
    'code' => 'CI-DCRS-DB_W-002',
    'module' => 'Daily Class Records',
    'type' => 'DB_W',
    'admin_msg' => 'Daily class record insert retries are exhausted.',
    'public_msg' => 'We could not save the class record right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_W_003 = [
    'code' => 'CI-DCRS-DB_W-003',
    'module' => 'Daily Class Records',
    'type' => 'DB_W',
    'admin_msg' => 'Daily class record delete fails.',
    'public_msg' => 'We could not delete the class record right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_W_004 = [
    'code' => 'CI-DCRS-DB_W-004',
    'module' => 'Daily Class Records',
    'type' => 'DB_W',
    'admin_msg' => 'Daily class record delete retries are exhausted.',
    'public_msg' => 'We could not delete the class record right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_SV_001 = [
    'code' => 'CI-DCRS-SV-001',
    'module' => 'Daily Class Records',
    'type' => 'SV',
    'admin_msg' => 'Payment reference generation fails.',
    'public_msg' => 'We could not process the payment request right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_T_001 = [
    'code' => 'CI-DCRS-DB_T-001',
    'module' => 'Daily Class Records',
    'type' => 'DB_T',
    'admin_msg' => 'Payment marking transaction fails.',
    'public_msg' => 'We could not process the payment request right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_T_002 = [
    'code' => 'CI-DCRS-DB_T-002',
    'module' => 'Daily Class Records',
    'type' => 'DB_T',
    'admin_msg' => 'Payment marking transaction retries are exhausted.',
    'public_msg' => 'We could not process the payment request right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_001 = [
    'code' => 'CI-DCRS-DB_R-001',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty Batch-Subject Details fetch fails.',
    'public_msg' => 'We could not load batch-subject details right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_002 = [
    'code' => 'CI-DCRS-DB_R-002',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty Batch-Subject Details fetch retries are exhausted.',
    'public_msg' => 'We could not load batch-subject details right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_003 = [
    'code' => 'CI-DCRS-DB_R-003',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty class record fetch fails.',
    'public_msg' => 'We could not load class records right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_004 = [
    'code' => 'CI-DCRS-DB_R-004',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty class record fetch retries are exhausted.',
    'public_msg' => 'We could not load class records right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_005 = [
    'code' => 'CI-DCRS-DB_R-005',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty DCR statistics fetch fails.',
    'public_msg' => 'We could not load class record statistics right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_006 = [
    'code' => 'CI-DCRS-DB_R-006',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty DCR statistics fetch retries are exhausted.',
    'public_msg' => 'We could not load class record statistics right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_007 = [
    'code' => 'CI-DCRS-DB_R-007',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty user detail fetch fails.',
    'public_msg' => 'We could not load the faculty details right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_008 = [
    'code' => 'CI-DCRS-DB_R-008',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty user detail fetch retries are exhausted.',
    'public_msg' => 'We could not load the faculty details right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_009 = [
    'code' => 'CI-DCRS-DB_R-009',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Class record fetch fails.',
    'public_msg' => 'We could not load class records right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_010 = [
    'code' => 'CI-DCRS-DB_R-010',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Class record fetch retries are exhausted.',
    'public_msg' => 'We could not load class records right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_011 = [
    'code' => 'CI-DCRS-DB_R-011',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Payment preview fetch fails.',
    'public_msg' => 'We could not load the payment preview right now. Please try again.',
    'severity' => 'error'];

  const ERR_DCRS_DB_R_012 = [
    'code' => 'CI-DCRS-DB_R-012',
    'module' => 'Daily Class Records',
    'type' => 'DB_R',
    'admin_msg' => 'Payment preview fetch retries are exhausted.',
    'public_msg' => 'We could not load the payment preview right now. Please try again.',
    'severity' => 'error'];


  const ERR_DASH_DB_R_001 = [
    'code' => 'CI-DASH-DB_R-001',
    'module' => 'Dashboard',
    'type' => 'DB_R',
    'admin_msg' => 'Dashboard Notifications fetch fails.',
    'public_msg' => 'We could not update dashboard notifications right now. Plesae try again.',
    'severity' => 'error'
  ];

  const ERR_DASH_DB_R_002 = [
    'code' => 'CI-DASH-DB_R-002',
    'module' => 'Dashboard',
    'type' => 'DB_R',
    'admin_msg' => 'Dashboard Notifications fetch retries are exhausted.',
    'public_msg' => 'We could not update dashboard notifications right now. Plesae try again.',
    'severity' => 'error'
  ];

  const ERR_DEAC_ML_S_001 = [
    'code' => 'CI-DEAC-ML_S-001',
    'module' => 'Deactivation',
    'type' => 'ML_S',
    'admin_msg' => 'Deactivation attempt email could not be queued.',
    'public_msg' => 'Your request was processed, but the confirmation email could not be queued.',
    'severity' => 'warning'];

  const ERR_DEAC_ML_S_002 = [
    'code' => 'CI-DEAC-ML_S-002',
    'module' => 'Deactivation',
    'type' => 'ML_S',
    'admin_msg' => 'Deactivation attempt email queueing threw an exception.',
    'public_msg' => 'Your request was processed, but the confirmation email could not be queued.',
    'severity' => 'warning'];

  const ERR_DEAC_DB_W_001 = [
    'code' => 'CI-DEAC-DB_W-001',
    'module' => 'Deactivation',
    'type' => 'DB_W',
    'admin_msg' => 'User deactivation update fails.',
    'public_msg' => 'We could not deactivate the account right now. Please try again.',
    'severity' => 'error'];

  const ERR_DEAC_DB_W_002 = [
    'code' => 'CI-DEAC-DB_W-002',
    'module' => 'Deactivation',
    'type' => 'DB_W',
    'admin_msg' => 'User deactivation update retries are exhausted.',
    'public_msg' => 'We could not deactivate the account right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_001 = [
    'code' => 'CI-ENQR-DB_W-001',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry create fails.',
    'public_msg' => 'We could not submit the enquiry right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_002 = [
    'code' => 'CI-ENQR-DB_W-002',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry create retries retries are exhausted.',
    'public_msg' => 'We could not submit the enquiry right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_003 = [
    'code' => 'CI-ENQR-DB_W-003',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry update fails.',
    'public_msg' => 'We could not update the enquiry right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_004 = [
    'code' => 'CI-ENQR-DB_W-004',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry update retries are exhausted.',
    'public_msg' => 'We could not update the enquiry right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_005 = [
    'code' => 'CI-ENQR-DB_W-005',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry delete fails.',
    'public_msg' => 'We could not delete the enquiry right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_006 = [
    'code' => 'CI-ENQR-DB_W-006',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry delete retries are exhausted.',
    'public_msg' => 'We could not delete the enquiry right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_007 = [
    'code' => 'CI-ENQR-DB_W-007',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry status update fails.',
    'public_msg' => 'We could not update the enquiry status right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_W_008 = [
    'code' => 'CI-ENQR-DB_W-008',
    'module' => 'Enquiry Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Enquiry status update retries are exhausted.',
    'public_msg' => 'We could not update the enquiry status right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_R_001 = [
    'code' => 'CI-ENQR-DB_R-001',
    'module' => 'Enquiry Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Enquiry list fetch fails.',
    'public_msg' => 'We could not load enquiries right now. Please try again.',
    'severity' => 'error'];

  const ERR_ENQR_DB_R_002 = [
    'code' => 'CI-ENQR-DB_R-002',
    'module' => 'Enquiry Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Enquiry list fetch retries are exhausted.',
    'public_msg' => 'We could not load enquiries right now. Please try again.',
    'severity' => 'error'];

  const ERR_FACM_ML_S_001 = [
    'code' => 'CI-FACM-ML_S-001',
    'module' => 'Faculty Manager',
    'type' => 'ML_S',
    'admin_msg' => 'Faculty activation email send retries are exhausted.',
    'public_msg' => 'The faculty account was created, but the activation email could not be sent right now.',
    'severity' => 'error'];

  const ERR_FACM_DB_W_001 = [
    'code' => 'CI-FACM-DB_W-001',
    'module' => 'Faculty Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty account create fails.',
    'public_msg' => 'We could not create the faculty account right now. Please try again.',
    'severity' => 'error'];

  const ERR_FACM_DB_W_002 = [
    'code' => 'CI-FACM-DB_W-002',
    'module' => 'Faculty Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty account create retries are exhausted.',
    'public_msg' => 'We could not create the faculty account right now. Please try again.',
    'severity' => 'error'];

  const ERR_FACM_DB_W_003 = [
    'code' => 'CI-FACM-DB_W-003',
    'module' => 'Faculty Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty record update fails.',
    'public_msg' => 'We could not update the faculty record right now. Please try again.',
    'severity' => 'error'];

  const ERR_FACM_DB_W_004 = [
    'code' => 'CI-FACM-DB_W-004',
    'module' => 'Faculty Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty record update retries are exhausted.',
    'public_msg' => 'We could not update the faculty record right now. Please try again.',
    'severity' => 'error'];

  const ERR_FACM_DB_R_001 = [
    'code' => 'CI-FACM-DB_R-001',
    'module' => 'Faculty Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty record fetch fails.',
    'public_msg' => 'We could not load faculty records right now. Please try again.',
    'severity' => 'error'];

  const ERR_FACM_DB_R_002 = [
    'code' => 'CI-FACM-DB_R-002',
    'module' => 'Faculty Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty record fetch retries are exhausted.',
    'public_msg' => 'We could not load faculty records right now. Please try again.',
    'severity' => 'error'];

  const ERR_FACM_DB_R_003 = [
    'code' => 'CI-FACM-DB_R-003',
    'module' => 'Faculty Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty duplicate check fails.',
    'public_msg' => 'We could not validate the faculty record right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_001 = [
    'code' => 'CI-FUNC-DB_R-001',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Check User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_002 = [
    'code' => 'CI-FUNC-DB_R-002',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Check User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_003 = [
    'code' => 'CI-FUNC-DB_R-003',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_004 = [
    'code' => 'CI-FUNC-DB_R-004',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_005 = [
    'code' => 'CI-FUNC-DB_R-005',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch Multiple User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_006 = [
    'code' => 'CI-FUNC-DB_R-006',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch Multiple User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_007 = [
    'code' => 'CI-FUNC-DB_R-007',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'App status availability check fails.',
    'public_msg' => 'We could not load the app status right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_008 = [
    'code' => 'CI-FUNC-DB_R-008',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'App status availability check retries are exhausted.',
    'public_msg' => 'We could not load the app status right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_009 = [
    'code' => 'CI-FUNC-DB_R-009',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active batch list fetch fails.',
    'public_msg' => 'We could not load the batch list right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_010 = [
    'code' => 'CI-FUNC-DB_R-010',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active batch list fetch fails.',
    'public_msg' => 'We could not load the batch list right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_029 = [
    'code' => 'CI-FUNC-DB_R-029',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Malpractice threshold fetch fails.',
    'public_msg' => 'We could not load a system configuration value right now.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_030 = [
    'code' => 'CI-FUNC-DB_R-030',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Malpractice threshold fetch retries are exhausted.',
    'public_msg' => 'We could not load a system configuration value right now.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_011 = [
    'code' => 'CI-FUNC-DB_R-011',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active subject list fetch fails.',
    'public_msg' => 'We could not load the subject list right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_012 = [
    'code' => 'CI-FUNC-DB_R-012',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active subject list fetch retries are exhausted.',
    'public_msg' => 'We could not load the subject list right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_T_001 = [
    'code' => 'CI-FUNC-DB_T-001',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'User Record cleanup fails.',
    'public_msg' => 'We could not perform user cleanup operation. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_T_002 = [
    'code' => 'CI-FUNC-DB_T-002',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'User Record cleanup retries are exhausted.',
    'public_msg' => 'We could not perform user cleanup operation. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_013 = [
    'code' => 'CI-FUNC-DB_R-013',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Student List using batch code fetch fails.',
    'public_msg' => 'We could not load student list right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_014 = [
    'code' => 'CI-FUNC-DB_R-014',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Student List using batch code fetch retries are exhausted.',
    'public_msg' => 'We could not load student list right now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_015 = [
    'code' => 'CI-FUNC-DB_R-015',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit status fetch fails.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_016 = [
    'code' => 'CI-FUNC-DB_R-016',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit status fetch retries are exhausted.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'];

  const ERR_FUNC_DB_R_017 = [
    'code' => 'CI-FUNC-DB_R-017',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit failure registration fails.',
    'public_msg' => 'We could not register the rate limit failure now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_018 = [
    'code' => 'CI-FUNC-DB_R-018',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit failure registration retries are exhausted.',
    'public_msg' => 'We could not register the rate limit failure now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_019 = [
    'code' => 'CI-FUNC-DB_R-019',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit clearance fails.',
    'public_msg' => 'We could not clear the rate limit status now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_020 = [
    'code' => 'CI-FUNC-DB_R-020',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit clearance retries are exhausted.',
    'public_msg' => 'We could not clear the rate limit status now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_021 = [
    'code' => 'CI-FUNC-DB_R-021',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database column existence check fails.',
    'public_msg' => 'We encountered an error processing your request. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_022 = [
    'code' => 'CI-FUNC-DB_R-022',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database column existence check retries are exhausted.',
    'public_msg' => 'We encountered an error processing your request. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_023 = [
    'code' => 'CI-FUNC-DB_R-023',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User timestamp rate limit status fetch fails.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_024 = [
    'code' => 'CI-FUNC-DB_R-024',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User timestamp rate limit status fetch retries are exhausted.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_025 = [
    'code' => 'CI-FUNC-DB_R-025',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User rate limit timestamp update fails.',
    'public_msg' => 'We encountered an error recording your request. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_026 = [
    'code' => 'CI-FUNC-DB_R-026',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User rate limit timestamp update retries are exhausted.',
    'public_msg' => 'We encountered an error recording your request. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_T_003 = [
    'code' => 'CI-FUNC-DB_T-003',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Remember me session rotation fails.',
    'public_msg' => 'We encountered an error updating your session. Please log in again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_T_004 = [
    'code' => 'CI-FUNC-DB_T-004',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Remember me session rotation retries are exhausted.',
    'public_msg' => 'We encountered an error updating your session. Please log in again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_027 = [
    'code' => 'CI-FUNC-DB_R-027',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Device session record fetch fails.',
    'public_msg' => 'We could not retrieve your session details. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_R_028 = [
    'code' => 'CI-FUNC-DB_R-028',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Device session record fetch retries are exhausted.',
    'public_msg' => 'We could not retrieve your session details. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_001 = [
    'code' => 'CI-FUNC-DB_W-001',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'OTP Request Timestamp update fails.',
    'public_msg' => 'We could not register OTP Request Timestamp. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_002 = [
    'code' => 'CI-FUNC-DB_W-002',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'OTP Request Timestamp update fails.',
    'public_msg' => 'We could not register OTP Request Timestamp. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_003 = [
    'code' => 'CI-FUNC-DB_W-003',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Session activity update fails.',
    'public_msg' => 'We encountered an error processing your session. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_004 = [
    'code' => 'CI-FUNC-DB_W-004',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Session activity update retries are exhausted.',
    'public_msg' => 'We encountered an error processing your session. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_005 = [
    'code' => 'CI-FUNC-DB_W-005',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me data deletion fails.',
    'public_msg' => 'We encountered an error removing your device session. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_006 = [
    'code' => 'CI-FUNC-DB_W-006',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me data deletion retries are exhausted.',
    'public_msg' => 'We encountered an error removing your device session. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_007 = [
    'code' => 'CI-FUNC-DB_W-007',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me device-specific deletion fails.',
    'public_msg' => 'We encountered an error removing this device from your account. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_008 = [
    'code' => 'CI-FUNC-DB_W-008',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me device-specific deletion retries are exhausted.',
    'public_msg' => 'We encountered an error removing this device from your account. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_T_005 = [
    'code' => 'CI-FUNC-DB_T-005',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Save Device Details fails.',
    'public_msg' => 'We could not save your device details right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_T_006 = [
    'code' => 'CI-FUNC-DB_T-006',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Save Device Details fails.',
    'public_msg' => 'We could not save your device details right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_SV_001 = [
    'code' => 'CI-FUNC-SV-001',
    'module' => 'Functions',
    'type' => 'SV',
    'admin_msg' => 'Configured mailer setup fails.',
    'public_msg' => 'We could not prepare the email right now.',
    'severity' => 'error'];

  const ERR_FUNC_DB_W_009 = [
    'code' => 'CI-FUNC-DB_W-009',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Queued email record insert fails.',
    'public_msg' => 'We could not queue the email right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_DB_W_010 = [
    'code' => 'CI-FUNC-DB_W-010',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Queued email record insert retries are exhausted.',
    'public_msg' => 'We could not queue the email right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_FUNC_SV_002 = [
    'code' => 'CI-FUNC-SV-002',
    'module' => 'Functions',
    'type' => 'SV',
    'admin_msg' => 'Password-reset OTP generation fails.',
    'public_msg' => 'We could not generate a password-reset code right now.',
    'severity' => 'error'];

  const ERR_FUNC_ML_P_001 = [
    'code' => 'CI-FUNC-ML_P-001',
    'module' => 'Functions',
    'type' => 'ML_P',
    'admin_msg' => 'Outgoing email recipient parsing fails.',
    'public_msg' => 'We could not prepare the email right now.',
    'severity' => 'error'];

  const ERR_FUNC_ML_S_001 = [
    'code' => 'CI-FUNC-ML_S-001',
    'module' => 'Functions',
    'type' => 'ML_S',
    'admin_msg' => 'Outgoing email send fails.',
    'public_msg' => 'We could not send the email right now.',
    'severity' => 'error'];

  const ERR_FUNC_SC_001 = [
    'code' => 'CI-FUNC-SC-001',
    'module' => 'Functions',
    'type' => 'SC',
    'admin_msg' => 'Remember-me token encryption fails.',
    'public_msg' => 'We could not prepare the remember-me cookie.',
    'severity' => 'error'];

  const ERR_AUTH_DB_W_001 = [
    'code' => 'CI-AUTH-DB_W-001',
    'module' => 'Authentication',
    'type' => 'DB_W',
    'admin_msg' => 'Student account reactivation update fails.',
    'public_msg' => 'We could not complete the sign-in request. Please try again.',
    'severity' => 'error'];

  const ERR_AUTH_DB_W_002 = [
    'code' => 'CI-AUTH-DB_W-002',
    'module' => 'Authentication',
    'type' => 'DB_W',
    'admin_msg' => 'Student account reactivation update retries are exhausted.',
    'public_msg' => 'We could not complete the sign-in request. Please try again.',
    'severity' => 'error'];

  const ERR_AUTH_ML_S_001 = [
    'code' => 'CI-AUTH-ML_S-001',
    'module' => 'Authentication',
    'type' => 'ML_S',
    'admin_msg' => 'Login attempt notification queuing retries are exhausted.',
    'public_msg' => 'Your sign-in worked, but the alert notification could not be sent.',
    'severity' => 'warning'];

  const ERR_AUTH_ML_S_002 = [
    'code' => 'CI-AUTH-ML_S-002',
    'module' => 'Authentication',
    'type' => 'ML_S',
    'admin_msg' => 'Reactivation notification queuing retries are exhausted.',
    'public_msg' => 'Your account was reactivated, but the alert notification could not be sent.',
    'severity' => 'warning'];

  const ERR_NOTF_DB_R_001 = [
    'code' => 'CI-NOTF-DB_R-001',
    'module' => 'Notifications',
    'type' => 'DB_R',
    'admin_msg' => 'Notification record fetch fails.',
    'public_msg' => 'We could not load notifications right now. Please try again.',
    'severity' => 'error'];

  const ERR_NOTF_DB_W_001 = [
    'code' => 'CI-NOTF-DB_W-001',
    'module' => 'Notifications',
    'type' => 'DB_W',
    'admin_msg' => 'Notification create fails.',
    'public_msg' => 'We could not create the notification right now. Please try again.',
    'severity' => 'error'];

  const ERR_NOTF_DB_W_002 = [
    'code' => 'CI-NOTF-DB_W-002',
    'module' => 'Notifications',
    'type' => 'DB_W',
    'admin_msg' => 'Notification update fails.',
    'public_msg' => 'We could not update the notification right now. Please try again.',
    'severity' => 'error'];

  const ERR_NOTF_DB_W_003 = [
    'code' => 'CI-NOTF-DB_W-003',
    'module' => 'Notifications',
    'type' => 'DB_W',
    'admin_msg' => 'Notification delete fails.',
    'public_msg' => 'We could not delete the notification right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_W_001 = [
    'code' => 'CI-PROF-DB_W-001',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Student first-time profile creation fails.',
    'public_msg' => 'We could not save the profile right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_W_002 = [
    'code' => 'CI-PROF-DB_W-002',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Student profile detail update fails.',
    'public_msg' => 'We could not update the profile right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_W_003 = [
    'code' => 'CI-PROF-DB_W-003',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Student email preference update fails.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_W_004 = [
    'code' => 'CI-PROF-DB_W-004',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty first-time profile save fails.',
    'public_msg' => 'We could not save the profile right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_W_005 = [
    'code' => 'CI-PROF-DB_W-005',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty profile update fails.',
    'public_msg' => 'We could not update the profile right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_W_006 = [
    'code' => 'CI-PROF-DB_W-006',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty email preference update fails.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_W_007 = [
    'code' => 'CI-PROF-DB_W-007',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Admin email preference update fails.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_R_001 = [
    'code' => 'CI-PROF-DB_R-001',
    'module' => 'Profile',
    'type' => 'DB_R',
    'admin_msg' => 'Active session fetch fails.',
    'public_msg' => 'We could not load active sessions right now. Please try again.',
    'severity' => 'error'];

  const ERR_PROF_DB_R_002 = [
    'code' => 'CI-PROF-DB_R-002',
    'module' => 'Profile',
    'type' => 'DB_R',
    'admin_msg' => 'Active session fetch retries are exhausted.',
    'public_msg' => 'We could not load active sessions right now. Please try again.',
    'severity' => 'error'];

  const ERR_REGS_DB_W_001 = [
    'code' => 'CI-REGS-DB_W-001',
    'module' => 'Registration',
    'type' => 'DB_W',
    'admin_msg' => 'Registration approval record insert fails.',
    'public_msg' => 'We could not submit the registration right now. Please try again.',
    'severity' => 'error'];

  const ERR_REGS_DB_W_002 = [
    'code' => 'CI-REGS-DB_W-002',
    'module' => 'Registration',
    'type' => 'DB_W',
    'admin_msg' => 'Registration approval record insert retries are exhausted.',
    'public_msg' => 'We could not submit the registration right now. Please try again.',
    'severity' => 'error'];

  const ERR_REGS_ML_S_001 = [
    'code' => 'CI-REGS-ML_S-001',
    'module' => 'Registration',
    'type' => 'ML_S',
    'admin_msg' => 'Registration activation email send fails.',
    'public_msg' => 'Your registration was saved, but we could not send the activation email right now.',
    'severity' => 'error'];

  const ERR_ROUT_DB_W_001 = [
    'code' => 'CI-ROUT-DB_W-001',
    'module' => 'Routines',
    'type' => 'DB_W',
    'admin_msg' => 'Legacy database logger fallback was used.',
    'public_msg' => 'We could not complete the request right now. Please try again.',
    'severity' => 'error'];

  const ERR_ROUT_SV_001 = [
    'code' => 'CI-ROUT-SV-001',
    'module' => 'Routines',
    'type' => 'SV',
    'admin_msg' => 'Legacy server logger fallback was used.',
    'public_msg' => 'We could not complete the request right now. Please try again.',
    'severity' => 'error'];

  const ERR_ROUT_ML_S_001 = [
    'code' => 'CI-ROUT-ML_S-001',
    'module' => 'Routines',
    'type' => 'ML_S',
    'admin_msg' => 'Legacy mail logger fallback was used.',
    'public_msg' => 'We could not complete the request right now. Please try again.',
    'severity' => 'error'];

  const ERR_TSTR_DB_W_001 = [
    'code' => 'CI-TSTR-DB_W-001',
    'module' => 'Test Results',
    'type' => 'DB_W',
    'admin_msg' => 'Batch Rank Cache invalidation fails.',
    'public_msg' => 'We could not process your request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_W_002 = [
    'code' => 'CI-TSTR-DB_W-002',
    'module' => 'Test Results',
    'type' => 'DB_W',
    'admin_msg' => 'Batch Rank Cache invalidation retries are exhausted.',
    'public_msg' => 'We could not process your request right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_001 = [
    'code' => 'CI-TSTR-DB_R-001',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Rank Table computation fails.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_002 = [
    'code' => 'CI-TSTR-DB_R-002',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Rank Table computation retries are exhausted.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_T_001 = [
    'code' => 'CI-TSTR-DB_T-001',
    'module' => 'Test Results',
    'type' => 'DB_T',
    'admin_msg' => 'Test Definition insertion fails.',
    'public_msg' => 'We could not save the test right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_T_002 = [
    'code' => 'CI-TSTR-DB_T-002',
    'module' => 'Test Results',
    'type' => 'DB_T',
    'admin_msg' => 'Test Definition insertion retries are exhausted.',
    'public_msg' => 'We could not save the test right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_T_003 = [
    'code' => 'CI-TSTR-DB_T-003',
    'module' => 'Test Results',
    'type' => 'DB_T',
    'admin_msg' => 'Test Definition update fails.',
    'public_msg' => 'We could not update the test right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_T_004 = [
    'code' => 'CI-TSTR-DB_T-004',
    'module' => 'Test Results',
    'type' => 'DB_T',
    'admin_msg' => 'Test Definition update retries are exhausted.',
    'public_msg' => 'We could not update the test right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_W_003 = [
    'code' => 'CI-TSTR-DB_W-003',
    'module' => 'Test Results',
    'type' => 'DB_W',
    'admin_msg' => 'Test Definition deletion fails.',
    'public_msg' => 'We could not delete the test right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_W_004 = [
    'code' => 'CI-TSTR-DB_W-004',
    'module' => 'Test Results',
    'type' => 'DB_W',
    'admin_msg' => 'Test Definition deletion retries are exhausted.',
    'public_msg' => 'We could not delete the test right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_003 = [
    'code' => 'CI-TSTR-DB_R-003',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Batch Test Definition fetch fails.',
    'public_msg' => 'We could not load test records right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_004 = [
    'code' => 'CI-TSTR-DB_R-004',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Batch Test Definition fetch retries are exhausted.',
    'public_msg' => 'We could not load test records right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_005 = [
    'code' => 'CI-TSTR-DB_R-005',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Batch Test Scores fetch fails.',
    'public_msg' => 'We could not load test scores right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_006 = [
    'code' => 'CI-TSTR-DB_R-006',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Batch Test Scores fetch retries are exhausted.',
    'public_msg' => 'We could not load test scores right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_007 = [
    'code' => 'CI-TSTR-DB_R-007',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty Batch-Subject map fetch fails.',
    'public_msg' => 'We could not load faculty assignments right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_008 = [
    'code' => 'CI-TSTR-DB_R-008',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty Batch-Subject map fetch retries are exhausted.',
    'public_msg' => 'We could not load faculty assignments right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_SV_001 = [
    'code' => 'CI-TSTR-SV-001',
    'module' => 'Test Results',
    'type' => 'SV',
    'admin_msg' => 'Datetime for Student Monthly Trends generation fails.',
    'public_msg' => 'We encountered an unexpected error processing this request. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_009 = [
    'code' => 'CI-TSTR-DB_R-009',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Student monthly trend fetch fails.',
    'public_msg' => 'We could not load your monthly trend data right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_010 = [
    'code' => 'CI-TSTR-DB_R-010',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Student monthly trend fetch retries are exhausted.',
    'public_msg' => 'We could not load your monthly trend data right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_011 = [
    'code' => 'CI-TSTR-DB_R-011',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Student subject trend fetch fails.',
    'public_msg' => 'We could not load your subject trend data right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_012 = [
    'code' => 'CI-TSTR-DB_R-012',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Student subject trend fetch retries are exhausted.',
    'public_msg' => 'We could not load your subject trend data right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_013 = [
    'code' => 'CI-TSTR-DB_R-013',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Cached Batch Rank Table fetch fails.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_014 = [
    'code' => 'CI-TSTR-DB_R-014',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Cached Batch Rank Table fetch retries are exhausted.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_015 = [
    'code' => 'CI-TSTR-DB_R-015',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Yearly Batch Test record fetch fails.',
    'public_msg' => 'We could not load test records right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_TSTR_DB_R_016 = [
    'code' => 'CI-TSTR-DB_R-016',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Yearly Batch Test record fetch retries are exhausted.',
    'public_msg' => 'We could not load test records right now. Please try again.',
    'severity' => 'error'
  ];

  const ERR_USRM_DB_T_001 = [
    'code' => 'CI-USRM-DB_T-001',
    'module' => 'User Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Student record update fails.',
    'public_msg' => 'We could not update the student record right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_T_002 = [
    'code' => 'CI-USRM-DB_T-002',
    'module' => 'User Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Student record update retries are exhausted.',
    'public_msg' => 'We could not update the student record right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_T_003 = [
    'code' => 'CI-USRM-DB_T-003',
    'module' => 'User Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty record update fails.',
    'public_msg' => 'We could not update the faculty record right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_T_004 = [
    'code' => 'CI-USRM-DB_T-004',
    'module' => 'User Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty record update retries are exhausted.',
    'public_msg' => 'We could not update the faculty record right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_W_001 = [
    'code' => 'CI-USRM-DB_W-001',
    'module' => 'User Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Student record delete fails.',
    'public_msg' => 'We could not delete the student record right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_W_002 = [
    'code' => 'CI-USRM-DB_W-002',
    'module' => 'User Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty record delete fails.',
    'public_msg' => 'We could not delete the faculty record right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_001 = [
    'code' => 'CI-USRM-DB_R-001',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Student record fetch fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_002 = [
    'code' => 'CI-USRM-DB_R-002',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Student record fetch retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_003 = [
    'code' => 'CI-USRM-DB_R-003',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty record fetch fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_004 = [
    'code' => 'CI-USRM-DB_R-004',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty record fetch retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_005 = [
    'code' => 'CI-USRM-DB_R-005',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Administrator record fetch fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_006 = [
    'code' => 'CI-USRM-DB_R-006',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Administrator record fetch retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_007 = [
    'code' => 'CI-USRM-DB_R-007',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Student email record check fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_008 = [
    'code' => 'CI-USRM-DB_R-008',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Student email record check retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_009 = [
    'code' => 'CI-USRM-DB_R-009',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Student username record check fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_010 = [
    'code' => 'CI-USRM-DB_R-010',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Student username record check retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_011 = [
    'code' => 'CI-USRM-DB_R-011',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty email record check fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_012 = [
    'code' => 'CI-USRM-DB_R-012',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty email record check retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_013 = [
    'code' => 'CI-USRM-DB_R-013',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty username record check fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_014 = [
    'code' => 'CI-USRM-DB_R-014',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty username record check retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_015 = [
    'code' => 'CI-USRM-DB_R-015',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Managed usercode fetch fails.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];

  const ERR_USRM_DB_R_016 = [
    'code' => 'CI-USRM-DB_R-016',
    'module' => 'User Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Managed usercode fetch retries are exhausted.',
    'public_msg' => 'We could not load or validate user records right now. Please try again.',
    'severity' => 'error'];
