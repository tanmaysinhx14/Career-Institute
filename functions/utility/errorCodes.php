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
  /* Type                          Code
   * Database read failure         DB_R
   * Database write failure        DB_W
   * Transaction failure           DB_T
   * Mail send failure             ML_S
   * Mail parse failure            ML_P
   * Server / runtime error        SV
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
  const ERR_APPR_DB_T_001 = [
    'code' => 'CI-APPR-DB_T-001',
    'module' => 'Approval Manager',
    'type' => 'DB_T',
    'admin_msg' => 'Student approval transaction fails.',
    'public_msg' => 'We could not approve the student right now. Please try again.',
    'severity' => 'error'];
  const ERR_APPR_DB_T_002 = [
    'code' => 'CI-APPR-DB_T-002',
    'module' => 'Approval Manager',
    'type' => 'DB_T',
    'admin_msg' => 'Student approval retries are exhausted.',
    'public_msg' => 'We could not approve the student right now. Please try again later.',
    'severity' => 'error'];
  const ERR_APPR_DB_W_001 = [
    'code' => 'CI-APPR-DB_W-001',
    'module' => 'Approval Manager',
    'type' => 'DB_W',
    'admin_msg' => 'Approval record delete fails.',
    'public_msg' => 'We could not delete the approval record right now. Please try again.',
    'severity' => 'error'];
  const ERR_APPR_DB_W_002 = [
    'code' => 'CI-APPR-DB_W-002',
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
  const ERR_CPWD_DB_T_001 = [
    'code' => 'CI-CPWD-DB_T-001',
    'module' => 'Change Password',
    'type' => 'DB_T',
    'admin_msg' => 'Password update query fails.',
    'public_msg' => 'We could not update the password right now. Please try again.',
    'severity' => 'error'];
  const ERR_CPWD_DB_T_002 = [
    'code' => 'CI-CPWD-DB_T-002',
    'module' => 'Change Password',
    'type' => 'DB_T',
    'admin_msg' => 'Password update query retries are exhausted.',
    'public_msg' => 'We could not update the password right now. Please try again.',
    'severity' => 'error'];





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
    'admin_msg' => 'Device session cleanup delete retries are exhausted.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_003 = [
    'code' => 'CI-CRON-DB_W-003',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Expired notification delete fails.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_004 = [
    'code' => 'CI-CRON-DB_W-004',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Expired notification delete retries are exhausted.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_005 = [
    'code' => 'CI-CRON-DB_W-005',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Rate limit cleanup fails.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_006 = [
    'code' => 'CI-CRON-DB_W-006',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Decay candidates fetch fails.',
    'public_msg' => 'A scheduled maintenance task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_007 = [
    'code' => 'CI-CRON-DB_W-007',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Decay candidates fetch retries are exhausted.',
    'public_msg' => 'A scheduled maintenance task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_008 = [
    'code' => 'CI-CRON-DB_W-008',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Candidate decay attempt fails.',
    'public_msg' => 'A scheduled maintenance task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_009 = [
    'code' => 'CI-CRON-DB_W-009',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Candidate decay attempt retries are exhausted.',
    'public_msg' => 'A scheduled maintenance task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_W_010 = [
    'code' => 'CI-CRON-DB_W-010',
    'module' => 'Cron Jobs',
    'type' => 'DB_W',
    'admin_msg' => 'Deactivated student delete retries are exhausted.',
    'public_msg' => 'A scheduled cleanup task fails.',
    'severity' => 'warning'];
  const ERR_CRON_DB_R_001 = [
    'code' => 'CI-CRON-DB_R-001',
    'module' => 'Cron Jobs',
    'type' => 'DB_R',
    'admin_msg' => 'Malpractice students record fetch fails.',
    'public_msg' => 'We could not fetch malpractice student records right now. Please try again.'
  ];
  const ERR_CRON_DB_R_002 = [
    'code' => 'CI-CRON-DB_R-002',
    'module' => 'Cron Jobs',
    'type' => 'DB_R',
    'admin_msg' => 'Malpractice students record fetch fails.',
    'public_msg' => 'We could not fetch malpractice student records right now. Please try again.'
  ];
  const ERR_CRON_ML_S_001 = [
    'code' => 'CI-CRON-ML_S-001',
    'module' => 'Cron Jobs',
    'type' => 'ML_S',
    'admin_msg' => 'Admin email queuing for malpractice event fails.',
    'public_msg' => 'A scheduled email task fails.',
    'severity' => 'error'];
  const ERR_CRON_ML_S_002 = [
    'code' => 'CI-CRON-ML_S-002',
    'module' => 'Cron Jobs',
    'type' => 'ML_S',
    'admin_msg' => 'Admin email queuing for malpractice event retries are exhausted.',
    'public_msg' => 'A scheduled email task fails.',
    'severity' => 'error'];
  const ERR_CRON_ML_S_003 = [
    'code' => 'CI-CRON-ML_S-003',
    'module' => 'Cron Jobs',
    'type' => 'ML_S',
    'admin_msg' => 'Queued email send failed.',
    'public_msg' => 'A scheduled email task fails.',
    'severity' => 'error'];
  const ERR_CRON_ML_S_004 = [
    'code' => 'CI-CRON-ML_S-004',
    'module' => 'Cron Jobs',
    'type' => 'ML_S',
    'admin_msg' => 'Queued email was sent but could not be removed from email records.',
    'public_msg' => 'A scheduled email task fails.',
    'severity' => 'error'];
  const ERR_CRON_ML_S_005 = [
    'code' => 'CI-CRON-ML_S-005',
    'module' => 'Cron Jobs',
    'type' => 'ML_S',
    'admin_msg' => 'Queued email script threw an exception.',
    'public_msg' => 'A scheduled email task fails.',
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
  const ERR_DEAC_DB_T_001 = [
    'code' => 'CI-DEAC-DB_T-001',
    'module' => 'Deactivation',
    'type' => 'DB_T',
    'admin_msg' => 'User deactivation update fails.',
    'public_msg' => 'We could not deactivate the account right now. Please try again.',
    'severity' => 'error'];
  const ERR_DEAC_DB_T_002 = [
    'code' => 'CI-DEAC-DB_T-002',
    'module' => 'Deactivation',
    'type' => 'DB_T',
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
    'admin_msg' => 'Faculty email duplication check fails.',
    'public_msg' => 'We could not process user information change request right now. Please try again.',
    'severity' => 'error'];
  const ERR_FACM_DB_R_004 = [
    'code' => 'CI-FACM-DB_R-004',
    'module' => 'Faculty Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty email duplication check retries are exhausted.',
    'public_msg' => 'We could not process user information change request right now. Please try again.',
    'severity' => 'error'];
  const ERR_FACM_DB_R_005 = [
    'code' => 'CI-FACM-DB_R-005',
    'module' => 'Faculty Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty username duplication check fails.',
    'public_msg' => 'We could not process user information change request right now. Please try again.',
    'severity' => 'error'];
  const ERR_FACM_DB_R_006 = [
    'code' => 'CI-FACM-DB_R-006',
    'module' => 'Faculty Manager',
    'type' => 'DB_R',
    'admin_msg' => 'Faculty username duplication check retries are exhausted.',
    'public_msg' => 'We could not process user information change request right now. Please try again.',
    'severity' => 'error'];
  const ERR_FACM_ML_S_001 = [
    'code' => 'CI-FACM-ML_S-001',
    'module' => 'Faculty Manager',
    'type' => 'ML_S',
    'admin_msg' => 'Faculty activation email send retries are exhausted.',
    'public_msg' => 'The faculty account was created, but the activation email could not be sent right now.',
    'severity' => 'error'];
  const ERR_FACM_DB_T_001 = [
    'code' => 'CI-FACM-DB_T-001',
    'module' => 'Faculty Manager',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty account create fails.',
    'public_msg' => 'We could not create the faculty account right now. Please try again.',
    'severity' => 'error'];
  const ERR_FACM_DB_T_002 = [
    'code' => 'CI-FACM-DB_T-002',
    'module' => 'Faculty Manager',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty account create retries are exhausted.',
    'public_msg' => 'We could not create the faculty account right now. Please try again.',
    'severity' => 'error'];
  const ERR_FACM_DB_T_003 = [
    'code' => 'CI-FACM-DB_T-003',
    'module' => 'Faculty Manager',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty record update fails.',
    'public_msg' => 'We could not update the faculty record right now. Please try again.',
    'severity' => 'error'];
  const ERR_FACM_DB_T_004 = [
    'code' => 'CI-FACM-DB_T-004',
    'module' => 'Faculty Manager',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty record update retries are exhausted.',
    'public_msg' => 'We could not update the faculty record right now. Please try again.',
    'severity' => 'error'];





  const ERR_FUNC_DB_R_001 = [
    'code' => 'CI-FUNC-DB_R_001',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Queued Email Record fetch fails.',
    'public_msg' => 'We could not process queued email records right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_002 = [
    'code' => 'CI-FUNC-DB_R_002',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Queued Email Record fetch retries are exhausted.',
    'public_msg' => 'We could not process queued email records right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_W_001 = [
    'code' => 'CI-FUNC-DB_W_001',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Queued Email Record deletion fails.',
    'public_msg' => 'We could not process queued email records right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_W_002 = [
    'code' => 'CI-FUNC-DB_W_002',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Queued Email Record deletion retries are exhausted.',
    'public_msg' => 'We could not process queued email records right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_003 = [
    'code' => 'CI-FUNC-DB_R_003',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Cron Run Status check fails.',
    'public_msg' => 'We could not process cron run status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_004 = [
    'code' => 'CI-FUNC-DB_R_004',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Cron Run Status check retries are exhausted.',
    'public_msg' => 'We could not process cron run status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_W_003 = [
    'code' => 'CI-FUNC-DB_W_003',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Cron Run Status update fails.',
    'public_msg' => 'We could not process cron run status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_W_004 = [
    'code' => 'CI-FUNC-DB_W_004',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Cron Run Status update retries are exhausted.',
    'public_msg' => 'We could not process cron run status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_005 = [
    'code' => 'CI-FUNC-DB_R_005',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Cron Run Status fetch fails.',
    'public_msg' => 'We could not process cron run status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_006 = [
    'code' => 'CI-FUNC-DB_R_006',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Cron Run Status fetch retries are exhausted.',
    'public_msg' => 'We could not process cron run status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_007 = [
    'code' => 'CI-FUNC-DB_R-007',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Check User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_008 = [
    'code' => 'CI-FUNC-DB_R-008',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Check User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_009 = [
    'code' => 'CI-FUNC-DB_R-009',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_010 = [
    'code' => 'CI-FUNC-DB_R-004',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_011 = [
    'code' => 'CI-FUNC-DB_R-011',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch Multiple User Record fails.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_012 = [
    'code' => 'CI-FUNC-DB_R-012',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Fetch Multiple User Record retries are exhausted.',
    'public_msg' => 'We could not complete the user record request right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_013 = [
    'code' => 'CI-FUNC-DB_R-013',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active batch list fetch fails.',
    'public_msg' => 'We could not load the batch list right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_014 = [
    'code' => 'CI-FUNC-DB_R-014',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active batch list fetch retries are exhausted.',
    'public_msg' => 'We could not load the batch list right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_015 = [
    'code' => 'CI-FUNC-DB_R-015',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active subject list fetch fails.',
    'public_msg' => 'We could not load the subject list right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_016 = [
    'code' => 'CI-FUNC-DB_R-016',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Active subject list fetch retries are exhausted.',
    'public_msg' => 'We could not load the subject list right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_017 = [
    'code' => 'CI-FUNC-DB_R-017',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Malpractice threshold fetch fails.',
    'public_msg' => 'We could not load a system configuration value right now.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_018 = [
    'code' => 'CI-FUNC-DB_R-018',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Malpractice threshold fetch retries are exhausted.',
    'public_msg' => 'We could not load a system configuration value right now.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_019 = [
    'code' => 'CI-FUNC-DB_R-019',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'App status availability check fails.',
    'public_msg' => 'We could not load the app status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_020 = [
    'code' => 'CI-FUNC-DB_R-020',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'App status availability check retries are exhausted.',
    'public_msg' => 'We could not load the app status right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_021 = [
    'code' => 'CI-FUNC-DB_R-021',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Student List using batch code fetch fails.',
    'public_msg' => 'We could not load student list right now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_022 = [
    'code' => 'CI-FUNC-DB_R-022',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Student List using batch code fetch retries are exhausted.',
    'public_msg' => 'We could not load student list right now. Please try again.',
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
  const ERR_FUNC_SV_001 = [
    'code' => 'CI-FUNC-SV-001',
    'module' => 'Functions',
    'type' => 'SV',
    'admin_msg' => 'Configured mailer setup fails.',
    'public_msg' => 'We could not prepare the email right now.',
    'severity' => 'error'];
  const ERR_FUNC_DB_W_005 = [
    'code' => 'CI-FUNC-DB_W-005',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Queued email record insert fails.',
    'public_msg' => 'We could not queue the email right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_006 = [
    'code' => 'CI-FUNC-DB_W-006',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Queued email record insert retries are exhausted.',
    'public_msg' => 'We could not queue the email right now. Please try again.',
    'severity' => 'error'
  ];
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
  const ERR_FUNC_DB_R_023 = [
    'code' => 'CI-FUNC-DB_R-023',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit status fetch fails.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_R_024 = [
    'code' => 'CI-FUNC-DB_R-024',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit status fetch retries are exhausted.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'];
  const ERR_FUNC_DB_T_003 = [ // Pseudo Transaction. Involves dependent DB read and write operations.
    'code' => 'CI-FUNC-DB_T-003',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Database rate limit failure registration fails.',
    'public_msg' => 'We could not register the rate limit failure now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_T_004 = [ // Pseudo Transaction. Involves dependent DB read and write operations.
    'code' => 'CI-FUNC-DB_T-004',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Database rate limit failure registration retries are exhausted.',
    'public_msg' => 'We could not register the rate limit failure now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_025 = [
    'code' => 'CI-FUNC-DB_R-025',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit clearance fails.',
    'public_msg' => 'We could not clear the rate limit status now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_026 = [
    'code' => 'CI-FUNC-DB_R-026',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database rate limit clearance retries are exhausted.',
    'public_msg' => 'We could not clear the rate limit status now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_027 = [
    'code' => 'CI-FUNC-DB_R-027',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database column existence check fails.',
    'public_msg' => 'We encountered an error processing your request. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_028 = [
    'code' => 'CI-FUNC-DB_R-028',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Database column existence check retries are exhausted.',
    'public_msg' => 'We encountered an error processing your request. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_029 = [
    'code' => 'CI-FUNC-DB_R-029',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User timestamp rate limit status fetch fails.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_030 = [
    'code' => 'CI-FUNC-DB_R-030',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User timestamp rate limit status fetch retries are exhausted.',
    'public_msg' => 'We could not load the rate limit status now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_031 = [
    'code' => 'CI-FUNC-DB_R-031',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User rate limit timestamp update fails.',
    'public_msg' => 'We encountered an error recording your request. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_032 = [
    'code' => 'CI-FUNC-DB_R-032',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'User rate limit timestamp update retries are exhausted.',
    'public_msg' => 'We encountered an error recording your request. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_007 = [
    'code' => 'CI-FUNC-DB_W-007',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'OTP Request Timestamp update fails.',
    'public_msg' => 'We could not register OTP Request Timestamp. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_008 = [
    'code' => 'CI-FUNC-DB_W-008',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'OTP Request Timestamp update fails.',
    'public_msg' => 'We could not register OTP Request Timestamp. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_SV_002 = [
    'code' => 'CI-FUNC-SV-002',
    'module' => 'Functions',
    'type' => 'SV',
    'admin_msg' => 'Remember-me token encryption fails.',
    'public_msg' => 'We could not prepare the remember-me cookie.',
    'severity' => 'error'];
  const ERR_FUNC_DB_T_005 = [
    'code' => 'CI-FUNC-DB_T-005',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Remember me session rotation fails.',
    'public_msg' => 'We encountered an error updating your session. Please log in again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_T_006 = [
    'code' => 'CI-FUNC-DB_T-006',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Remember me session rotation retries are exhausted.',
    'public_msg' => 'We encountered an error updating your session. Please log in again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_033 = [
    'code' => 'CI-FUNC-DB_R-033',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Device session record fetch fails.',
    'public_msg' => 'We could not retrieve your session details. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_R_034 = [
    'code' => 'CI-FUNC-DB_R-034',
    'module' => 'Functions',
    'type' => 'DB_R',
    'admin_msg' => 'Device session record fetch retries are exhausted.',
    'public_msg' => 'We could not retrieve your session details. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_009 = [
    'code' => 'CI-FUNC-DB_W-009',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Session activity update fails.',
    'public_msg' => 'We encountered an error processing your session. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_010 = [
    'code' => 'CI-FUNC-DB_W-010',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Session activity update retries are exhausted.',
    'public_msg' => 'We encountered an error processing your session. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_011 = [
    'code' => 'CI-FUNC-DB_W-011',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me data deletion fails.',
    'public_msg' => 'We encountered an error removing your device session. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_012 = [
    'code' => 'CI-FUNC-DB_W-012',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me data deletion retries are exhausted.',
    'public_msg' => 'We encountered an error removing your device session. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_013 = [
    'code' => 'CI-FUNC-DB_W-013',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me device-specific deletion fails.',
    'public_msg' => 'We encountered an error removing this device from your account. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_W_014 = [
    'code' => 'CI-FUNC-DB_W-014',
    'module' => 'Functions',
    'type' => 'DB_W',
    'admin_msg' => 'Remember-me device-specific deletion retries are exhausted.',
    'public_msg' => 'We encountered an error removing this device from your account. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_T_007 = [
    'code' => 'CI-FUNC-DB_T-007',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Save Device Details fails.',
    'public_msg' => 'We could not save your device details right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_DB_T_008 = [
    'code' => 'CI-FUNC-DB_T-008',
    'module' => 'Functions',
    'type' => 'DB_T',
    'admin_msg' => 'Save Device Details fails.',
    'public_msg' => 'We could not save your device details right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_FUNC_SV_003 = [
    'code' => 'CI-FUNC-SV-003',
    'module' => 'Functions',
    'type' => 'SV',
    'admin_msg' => 'Password-reset OTP generation fails.',
    'public_msg' => 'We could not generate a password-reset code right now.',
    'severity' => 'error'];





  const ERR_AUTH_DB_T_001 = [
    'code' => 'CI-AUTH-DB_T-001',
    'module' => 'Authentication',
    'type' => 'DB_T',
    'admin_msg' => 'Student account reactivation update fails.',
    'public_msg' => 'We could not complete the sign-in request. Please try again.',
    'severity' => 'error'];
  const ERR_AUTH_DB_T_002 = [
    'code' => 'CI-AUTH-DB_T-002',
    'module' => 'Authentication',
    'type' => 'DB_T',
    'admin_msg' => 'Student account reactivation update retries are exhausted.',
    'public_msg' => 'We could not complete the sign-in request. Please try again.',
    'severity' => 'error'];
  const ERR_AUTH_ML_S_001 = [
    'code' => 'CI-AUTH-ML_S-001',
    'module' => 'Authentication',
    'type' => 'ML_S',
    'admin_msg' => 'Login attempt notification queuing retries are exhausted.',
    'public_msg' => 'Your sign-in worked, but the alert notification could not be sent.',
    'severity' => 'error'];
  const ERR_AUTH_ML_S_002 = [
    'code' => 'CI-AUTH-ML_S-002',
    'module' => 'Authentication',
    'type' => 'ML_S',
    'admin_msg' => 'Reactivation attempt notification queuing retries are exhausted.',
    'public_msg' => 'Your account was reactivated, but the alert notification could not be sent.',
    'severity' => 'error'];





  const ERR_NOTF_DB_R_001 = [
    'code' => 'CI-NOTF-DB_R-001',
    'module' => 'Notifications',
    'type' => 'DB_R',
    'admin_msg' => 'Notification record fetch fails.',
    'public_msg' => 'We could not load notifications right now. Please try again.',
    'severity' => 'error'];
  const ERR_NOTF_DB_R_002 = [
    'code' => 'CI-NOTF-DB_R-002',
    'module' => 'Notifications',
    'type' => 'DB_R',
    'admin_msg' => 'Notification record fetch retries are exhausted.',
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
    'admin_msg' => 'Notification create retries are exhausted.',
    'public_msg' => 'We could not create the notification right now. Please try again.',
    'severity' => 'error'];
  const ERR_NOTF_DB_W_003 = [
    'code' => 'CI-NOTF-DB_W-003',
    'module' => 'Notifications',
    'type' => 'DB_W',
    'admin_msg' => 'Notification update fails.',
    'public_msg' => 'We could not update the notification right now. Please try again.',
    'severity' => 'error'];
  const ERR_NOTF_DB_W_004 = [
    'code' => 'CI-NOTF-DB_W-4',
    'module' => 'Notifications',
    'type' => 'DB_W',
    'admin_msg' => 'Notification update retries are exhausted.',
    'public_msg' => 'We could not update the notification right now. Please try again.',
    'severity' => 'error'];
  const ERR_NOTF_DB_W_005 = [
    'code' => 'CI-NOTF-DB_W-005',
    'module' => 'Notifications',
    'type' => 'DB_W',
    'admin_msg' => 'Notification delete fails.',
    'public_msg' => 'We could not delete the notification right now. Please try again.',
    'severity' => 'error'];
  const ERR_NOTF_DB_W_006 = [
    'code' => 'CI-NOTF-DB_W-006',
    'module' => 'Notifications',
    'type' => 'DB_W',
    'admin_msg' => 'Notification delete retries are exhausted.',
    'public_msg' => 'We could not delete the notification right now. Please try again.',
    'severity' => 'error'];





  const ERR_PROF_SV_001 = [
    'code' => 'CI-PROF-SV-001',
    'module' => 'Profile',
    'type' => 'SV',
    'admin_msg' => 'Datetime Error encountered.',
    'public_msg' => 'Some unexpected error occurred.',
    'severity' => 'error'
  ];
  const ERR_PROF_DB_T_001 = [
    'code' => 'CI-PROF-DB_T-001',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Student first-time profile creation fails.',
    'public_msg' => 'We could not save the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_T_002 = [
    'code' => 'CI-PROF-DB_T-002',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Student first-time profile creation retries are exhausted.',
    'public_msg' => 'We could not save the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_T_003 = [
    'code' => 'CI-PROF-DB_T-003',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Student profile detail update fails.',
    'public_msg' => 'We could not update the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_T_004 = [
    'code' => 'CI-PROF-DB_T-004',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Student profile detail update retries are exhausted.',
    'public_msg' => 'We could not update the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_W_001 = [
    'code' => 'CI-PROF-DB_W-001',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Student email preference update fails.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_W_002 = [
    'code' => 'CI-PROF-DB_W-002',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Student email preference update retries are exhausted.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_T_005 = [
    'code' => 'CI-PROF-DB_T-005',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty first-time profile save fails.',
    'public_msg' => 'We could not save the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_T_006 = [
    'code' => 'CI-PROF-DB_T-006',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty first-time profile save retries are exhausted.',
    'public_msg' => 'We could not save the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_T_007 = [
    'code' => 'CI-PROF-DB_T-007',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty profile update fails.',
    'public_msg' => 'We could not update the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_T_008 = [
    'code' => 'CI-PROF-DB_T-008',
    'module' => 'Profile',
    'type' => 'DB_T',
    'admin_msg' => 'Faculty profile update retries are exhausted.',
    'public_msg' => 'We could not update the profile right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_W_003 = [
    'code' => 'CI-PROF-DB_W-003',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty email preference update fails.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_W_004 = [
    'code' => 'CI-PROF-DB_W-004',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Faculty email preference update retries are exhausted.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_W_005 = [
    'code' => 'CI-PROF-DB_W-005',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Admin email preference update fails.',
    'public_msg' => 'We could not update the email preference right now. Please try again.',
    'severity' => 'error'];
  const ERR_PROF_DB_W_006 = [
    'code' => 'CI-PROF-DB_W-006',
    'module' => 'Profile',
    'type' => 'DB_W',
    'admin_msg' => 'Admin email preference update retries are exhausted.',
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





  const ERR_REGS_ML_S_001 = [
    'code' => 'CI-REGS-ML_S-001',
    'module' => 'Registration',
    'type' => 'ML_S',
    'admin_msg' => 'Registration activation email send fails.',
    'public_msg' => 'Your registration was saved, but we could not send the activation email right now.',
    'severity' => 'error'];
  const ERR_REGS_DB_T_001 = [
    'code' => 'CI-REGS-DB_T-001',
    'module' => 'Registration',
    'type' => 'DB_T',
    'admin_msg' => 'Registration approval record insert fails.',
    'public_msg' => 'We could not submit the registration right now. Please try again.',
    'severity' => 'error'];
  const ERR_REGS_DB_T_002 = [
    'code' => 'CI-REGS-DB_T-002',
    'module' => 'Registration',
    'type' => 'DB_T',
    'admin_msg' => 'Registration approval record insert retries are exhausted.',
    'public_msg' => 'We could not submit the registration right now. Please try again.',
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
    'admin_msg' => 'Test Record insertion fails.',
    'public_msg' => 'We could not save the test right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_T_002 = [
    'code' => 'CI-TSTR-DB_T-002',
    'module' => 'Test Results',
    'type' => 'DB_T',
    'admin_msg' => 'Test Record insertion retries are exhausted.',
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
    'admin_msg' => 'Subject-wise class comparison data fetch fails.',
    'public_msg' => 'We could not load class comparison data. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_R_014 = [
    'code' => 'CI-TSTR-DB_R-014',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Subject-wise class comparison data fetch retries are exhausted.',
    'public_msg' => 'We could not load class comparison data. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_R_015 = [
    'code' => 'CI-TSTR-DB_R-015',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Cached Batch Rank Table fetch fails.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_R_016 = [
    'code' => 'CI-TSTR-DB_R-016',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Cached Batch Rank Table fetch retries are exhausted.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_R_017 = [
    'code' => 'CI-TSTR-DB_R-017',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Cached Batch Rank Table insert fails.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_R_018 = [
    'code' => 'CI-TSTR-DB_R-018',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Cached Batch Rank Table insert retries are exhausted.',
    'public_msg' => 'We could not load performance stats right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_R_019 = [
    'code' => 'CI-TSTR-DB_R-019',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Yearly Batch Test record fetch fails.',
    'public_msg' => 'We could not load test records right now. Please try again.',
    'severity' => 'error'
  ];
  const ERR_TSTR_DB_R_020 = [
    'code' => 'CI-TSTR-DB_R-020',
    'module' => 'Test Results',
    'type' => 'DB_R',
    'admin_msg' => 'Yearly Batch Test record fetch retries are exhausted.',
    'public_msg' => 'We could not load test records right now. Please try again.',
    'severity' => 'error'
  ];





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