<?php 
  $root_directory = "/";
  $page_title     = "Terms & Service | Career Institute";
  $logo_href      = "../";
  $logo_text      = "Career Institute";

  require_once '../configurations/web/main.php';
  require_once '../components/web/header.php';
?>

<?php
  $breadcrumb_url_1 = '../';
  $breadcrumb_title_1 = 'Service Pages';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Terms & Service';

  require_once '../components/breadcrumb.php';
?>

<section class="pt-7 mb-7 pt-md-7">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-12 col-md">
        <a class="fs-sm text-decoration-none mb-3">
          <i class="fe fe-arrow-start"></i>Service Page
        </a>
        <h1 class="display-4 mb-2">Terms of Service</h1>
        <p class="fs-sm text-gray-700">Last Updated <span><?php echo escapeOutput(value: (new DateTime(datetime: '01-08-2026'))->diff(targetObject: new DateTime())->days); ?> days</span> ago by Tanmay Sinha</p>
      </div>
    </div>

    <div class="row">
      <div class="col-12">
        <hr class="my-3 my-md-5 border-gray-300">
      </div>
    </div>

    <div class="row">
      <div class="col-12 col-md-8">

        <p class="fs-lg text-gray-800 mb-6">
          These Terms of Service ("Terms") govern access to and use of Career Institute's comprehensive online learning and management platform, including all account-based academic services, educational content, and data management features provided through <span class="text-primary fw-bolder">careerinstitute.co.in</span>. By accessing or using this platform, you agree to be bound by these Terms. If you do not agree to these Terms, you must discontinue use of the platform immediately.
        </p>

        <h3 class="mb-4">1. Platform Overview & Service Description</h3>
        <p class="text-gray-800">
          Career Institute operates a comprehensive role-based digital learning and administrative management system designed to facilitate academic instruction, student progress tracking, and institutional operations. The platform provides integrated solutions for:
        </p>
        <ul class="text-gray-800 mb-5">
          <li><b>Students</b> – enrolled and paid candidates with access to course materials, assignments, grades, academic records, attendance tracking, and institutional communications</li>
          <li><b>Faculty</b> – authorized teaching staff with access to student management tools, content creation and delivery systems, assessment tools, and grade management features</li>
          <li><b>Administrators</b> – authorized system managers with comprehensive control over user accounts, data management, institutional settings, reporting systems, and platform maintenance</li>
        </ul>

        <h3 class="mb-4">2. Account Access, Registration & Eligibility</h3>
        <ul class="text-gray-800 mb-5">
          <li><b>Account Issuance:</b> Accounts are issued exclusively to authorized users as verified by Career Institute administration. Account creation requires verification of identity and institutional affiliation through official channels.</li>
          <li><b>Student Eligibility:</b> Students must be officially enrolled and registered with Career Institute to gain platform access. Enrollment status is verified through institutional records. Student accounts are activated only after payment confirmation and administrative verification.</li>
          <li><b>Faculty Eligibility:</b> Faculty accounts are limited to active staff members employed by or affiliated with Career Institute. Access is provisioned by administrative personnel and requires institutional email verification.</li>
          <li><b>Credential Security:</b> Users are solely responsible for maintaining the confidentiality of login credentials, including usernames and passwords. Users must not share credentials with any third party and must immediately report any unauthorized access or suspected account compromise to the administrative team.</li>
          <li><b>Account Termination & Suspension:</b> Career Institute reserves the right to suspend or terminate any account at its discretion for violation of these Terms, misuse of resources, or breach of academic integrity policies. Unauthorized usage, including repeated failed login attempts, accessing others' accounts, or attempting to circumvent security measures, may result in immediate suspension without prior notice.</li>
          <li><b>Age & Capacity:</b> By creating an account, you represent that you have the legal capacity to enter into contracts and are at least 12 years of age or have obtained parental/guardian consent if under 12.</li>
        </ul>

        <h3 class="mb-4">3. User Roles, Responsibilities & Acceptable Conduct</h3>
        
        <p class="fw-bold text-gray-800">Student Responsibilities:</p>
        <ul class="text-gray-800 mb-4">
          <li>Access and review personal academic records, course materials, assignments, and institutional updates through the platform</li>
          <li>Must not modify, attempt to alter, or gain unauthorized access to restricted data sections including grades, academic records, or other students' information</li>
          <li>Must not download or redistribute course materials beyond personal academic use as explicitly permitted by faculty/institution.</li>
          <li>Must maintain academic integrity by not engaging in plagiarism, cheating, or unauthorized collaboration on assessments being conducted through online-mode</li>
          <li>Must follow all classroom conduct policies and academic codes of conduct applicable to in-platform activities and communications</li>
          <li>Must immediately report any technical issues, data discrepancies, or suspected security breaches to the administrative team</li>
          <li>Responsible for reviewing and adhering to assignment deadlines, attendance requirements, and course policies published on the platform</li>
        </ul>

        <p class="fw-bold text-gray-800">Faculty Responsibilities:</p>
        <ul class="text-gray-800 mb-4">
          <li>Manage and maintain academic content, course materials, assignments, and assessment tools with accuracy and professionalism</li>
          <li>Ensure accuracy and timeliness of uploaded grades, attendance records, and student performance data</li>
          <li>Maintain confidentiality of student information and grades in compliance with data protection regulations</li>
          <li>Provide clear communication of course policies, grading criteria, and assignment requirements to students</li>
          <li>Respond to student inquiries regarding platform functionality and academic matters within reasonable timeframes</li>
          <li>Ensure that all uploaded content respects intellectual property rights and does not infringe on copyright or licensing agreements</li>
          <li>Maintain professional standards in all platform communications and interactions with students</li>
          <li>Report technical issues or suspected data integrity problems to the administrative team immediately</li>
        </ul>

        <p class="fw-bold text-gray-800">Administrator Responsibilities:</p>
        <ul class="text-gray-800 mb-5">
          <li>Exercise full control and oversight over platform operations, user account management, and system configuration</li>
          <li>Maintain data integrity through regular backups, security updates, and system monitoring</li>
          <li>Enforce compliance with these Terms of Service and institutional policies across all users</li>
          <li>Investigate and remediate security incidents, data breaches, or unauthorized access attempts</li>
          <li>Manage user access permissions and ensure role-based access control is properly configured</li>
          <li>Provide technical support and training resources to faculty and students as needed</li>
          <li>Maintain audit logs and records of system activities for compliance and security purposes</li>
        </ul>

        <h3 class="mb-4">4. Data Collection, Usage & Privacy</h3>
        <ul class="text-gray-800 mb-5">
          <li><b>Student Data Collection:</b> Student data collected includes admission records, academic transcripts, course enrollment information, attendance logs, grade records, assessment submissions, and institutional communications. Career Institute may also collect technical data including activity timestamps (such as login, profile-editing), IP addresses, and device information for security and analytics purposes.</li>
          <li><b>Faculty Data Collection:</b> Faculty data includes professional credentials, employment records, educational background, resume information, course assignments, and contact details for institutional and operational purposes.</li>
          <li><b>Profile Information:</b> All users maintain profiles containing username, institutional email address, avatar or profile picture, full name, role designation, and other basic identity information required for platform functionality.</li>
          <li><b>Data Usage Scope:</b> Collected data is used exclusively for:
            <ul class="text-gray-800 mb-3">
              <li>Academic instruction and course delivery</li>
              <li>Grade and performance tracking and reporting</li>
              <li>Institutional administration and student services</li>
              <li>Compliance with regulatory and accreditation requirements</li>
              <li>System security, fraud prevention, and abuse detection</li>
              <li>Platform improvement and user experience optimization</li>
              <li>Generating institutional statistics and analytical reports</li>
            </ul>
          </li>
          <li><b>Third-Party Sharing:</b> No personal data is sold, rented, or leased to third parties for marketing purposes. Data may be shared with third-party service providers (such as cloud hosting providers) strictly for operational and technical support purposes under confidentiality agreements. Career Institute may disclose data if required by law, court order, or government request.</li>
          <li><b>Data Retention:</b> Data retention periods comply with institutional record-keeping requirements and applicable legal obligations. Students may request information regarding data retention periods by contacting Career Institute administration.</li>
        </ul>

        <h3 class="mb-4">5. Profile System & Content Standards</h3>
        <ul class="text-gray-800 mb-5">
          <li><b>Profile Visibility:</b> Each user maintains a profile visible within the platform to other authorized users based on role-based access permissions. Students can typically view peer profiles in their courses, while faculty can view all student profiles in their classes. Administrative profiles are visible to other administrators and authorized personnel.</li>
          <li><b>Profile Accuracy:</b> Users must maintain accurate and current information in their profiles. Providing false, misleading, irrelevant or incomplete information may result in account suspension or termination.</li>
          <li><b>Content Standards:</b> Profile content must be professional, respectful, and appropriate for an academic environment. Inappropriate, offensive, defamatory, or misleading content may be removed by administrators without notice. This includes but is not limited to: hate speech, harassment, sexually explicit content, commercial promotion, or content violating intellectual property rights.</li>
          <li><b>Profile Modification:</b> Users may update their profile information through designated settings. Faculty and administrative profiles may require administrative approval before changes take effect.</li>
        </ul>

        <h3 class="mb-4">6. Data Security & Encryption</h3>
        <ul class="text-gray-800 mb-5">
          <li><b>Security Infrastructure:</b> Career Institute implements industry-standard security measures including SSL/TLS encryption for data transmission, password hashing for credential storage, and access control systems to protect data from unauthorized access.</li>
          <li><b>Access Controls:</b> Platform access is restricted to authorized users based on role-based access control (RBAC). Students can access only their own records unless explicitly shared by faculty. Faculty can access student records relevant to their courses. Administrators have comprehensive access for system management.</li>
          <li><b>Encryption Standards:</b> Sensitive data including passwords, grades, and personal records are encrypted using industry-standard cryptographic protocols. Data transmission between user devices and platform servers utilizes TLS 1.2 or higher encryption.</li>
          <li><b>Security Limitations:</b> While Career Institute maintains robust security measures, no system guarantees absolute security. Career Institute is not liable for unauthorized access resulting from user negligence, weak password practices, or third-party breaches beyond Career Institute's reasonable control.</li>
          <li><b>Breach Notification:</b> In the event of a confirmed data breach affecting user information, Career Institute will notify affected users and relevant authorities as required by applicable data protection laws within reasonable timeframes.</li>
          <li><b>Security Audits:</b> Career Institute conducts regular security audits, vulnerability assessments, and penetration testing to identify and remediate security vulnerabilities.</li>
        </ul>

        <h3 class="mb-4">7. Acceptable Use Policies & Prohibited Conduct</h3>
        <ul class="text-gray-800 mb-5">
          <li><b>Unauthorized Access:</b> Strictly prohibited: attempting to gain unauthorized access to restricted areas of the platform, bypassing security controls, attempting to access other users' accounts, or engaging in port scanning, vulnerability probing, or system intrusion attempts.</li>
          <li><b>Harmful Activity:</b> Prohibited: uploading or distributing malware, viruses, worms, Trojans, ransomware, or any other malicious code; creating or distributing software designed to compromise platform security or disable services; conducting denial-of-service attacks or other methods to disrupt platform availability.</li>
          <li><b>Data Misuse:</b> Prohibited: unauthorized modification or deletion of academic records; using student data for purposes outside the platform's academic mission; selling, trading, or sharing student information without authorization; performing data harvesting or scraping of platform information without explicit permission.</li>
          <li><b>Harassment & Abuse:</b> Prohibited: sending threatening, abusive, or harassing messages to other users; engaging in cyberbullying, discriminatory behavior, or hate speech; posting defamatory, libelous, or slanderous content; impersonating other users or misrepresenting affiliation.</li>
          <li><b>Academic Integrity Violations:</b> Prohibited: submitting work not original to the user; copying assignments from other students; using unauthorized sources or artificial intelligence tools to complete assessments unless explicitly permitted; engaging in contract cheating or hiring others to complete assignments; unauthorized collaboration on individual assignments.</li>
          <li><b>Intellectual Property Violations:</b> Prohibited: uploading or sharing content that infringes on copyrights, trademarks, patents, or other intellectual property rights; downloading and distributing course materials beyond personal academic use; creating derivative works based on platform content without permission.</li>
          <li><b>Commercial Activity:</b> Prohibited: using the platform for commercial purposes, advertising, or solicitation; selling access to platform content or accounts; promoting external services or products without authorization.</li>
          <li><b>Spam & Solicitation:</b> Prohibited: sending unsolicited commercial messages, chain letters, or mass communications; posting repetitive or irrelevant content intended to disrupt platform usage; using automated tools to generate content or manipulate platform features.</li>
          <li><b>Consequences:</b> Violations of acceptable use policies may result in:
            <ul class="text-gray-800 mb-3">
              <li>Account suspension or permanent termination</li>
              <li>Forfeiture of access to course materials and grades</li>
              <li>Academic penalties including course failure or expulsion from the institution</li>
              <li>Legal action and liability for damages if applicable</li>
              <li>Reporting to law enforcement if criminal activity is suspected</li>
            </ul>
          </li>
        </ul>

        <h3 class="mb-4">8. Data Retention, Account Termination & Right to Exit</h3>
        <ul class="text-gray-800 mb-5">
          <li><b>Right to Exit:</b> Users may discontinue platform usage at any time by submitting a written request to Career Institute administration at the contact information provided in Section 14. Termination is effective upon receipt and processing of the request.</li>
          <li><b>Academic Records Retention:</b> Academic records including grades, transcripts, and enrollment information will be retained indefinitely for institutional, accreditation, and legal compliance purposes, regardless of account termination. This retention does not require continued platform access.</li>
          <li><b>Personal Data Handling:</b> Upon account termination, Career Institute will retain personally identifiable information as required by institutional record-keeping policies and applicable legal requirements. Non-essential personal data may be anonymized or securely deleted after a retention period specified by institutional policy.</li>
          <li><b>Access Revocation:</b> Upon account termination or expiration, all platform access is immediately revoked. Users will not be able to log in, access course materials, retrieve grades, or utilize any platform services. Archived copies of academic records may be provided upon request for a reasonable period after account termination.</li>
          <li><b>Data Deletion Request:</b> Students exclusively may submit formal requests for deletion of non-academic personal data. Career Institute will process deletion requests in accordance with data protection regulations, provided the data is not required for institutional, legal, or regulatory purposes.</li>
        </ul>

        <h3 class="mb-4">9. Intellectual Property Rights & Content Ownership</h3>
        <p class="text-gray-800 mb-5">
          All platform content, system design, user interface, code, algorithms, database structures, branding elements, and documentation are the exclusive intellectual property of Career Institute and are protected under copyright, trademark, and patent laws. Unauthorized use, reproduction, modification, distribution, or adaptation is strictly prohibited. Students and faculty retain ownership of original work they submit (such as assignments and original research), but grant Career Institute a non-exclusive, worldwide license to use, store, and manage such submissions for educational, record-keeping, and institutional purposes. Course materials and educational content developed by Career Institute remain Career Institute's exclusive property. Faculty-developed materials remain the faculty member's property unless explicitly transferred to Career Institute under employment or contractual agreements.
        </p>

        <h3 class="mb-4">10. Third-Party Services & Integrations</h3>
        <p class="text-gray-800 mb-5">
          Career Institute's platform may integrate or utilize third-party services and infrastructure providers for hosting, data storage, analytics, security services, email delivery, and other operational functions. These third-party providers operate under confidentiality and data processing agreements that restrict their use of institutional data strictly for the purposes of supporting platform operations. Career Institute does not endorse or assume responsibility for third-party services, and users' interactions with third-party platforms are governed by their respective terms of service and privacy policies. Career Institute exercises reasonable due diligence in selecting and monitoring third-party providers but is not liable for their actions, failures, or security breaches. A current list of key third-party service providers is available upon request to the administrative team.
        </p>

        <h3 class="mb-4">11. Payments, Fees & Payment Disclaimer</h3>
        <p class="text-gray-800 mb-5">
          <b>Payment Processing & Channels:</b> No online payment system is currently integrated into the careerinstitute.co.in platform. All course fees, tuition, and enrollment payments must be processed through official Career Institute payment channels, including in-person payments, bank transfers to authorized institutional accounts, or other payment methods explicitly authorized by Career Institute administration. Career Institute is not responsible for and does not process, authorize, or endorse transactions conducted outside official institutional channels. Students who make payments to unauthorized individuals, unofficial accounts, or third-party payment services do so entirely at their own risk. Career Institute assumes no liability for fraudulent transactions, unauthorized charges, or financial losses resulting from payments made outside official channels. For questions regarding proper payment procedures or to verify authorized payment methods, contact Career Institute administration directly at the phone number or email provided in Section 14.
        </p>

        <h3 class="mb-4">12. Disclaimer of Warranties & Limitation of Liability</h3>
        <ul class="text-gray-800 mb-5">
          <li><b>Platform Availability:</b> The platform is provided "as is" and "as available" without warranties of any kind. Career Institute makes no guarantee of uninterrupted, error-free, or continuous service. The platform may be unavailable due to maintenance, system upgrades, infrastructure failures, or other technical issues beyond Career Institute's reasonable control.</li>
          <li><b>Service Disclaimer:</b> Career Institute does not warrant that:
            <ul class="text-gray-800 mb-3">
              <li>The platform will meet specific user requirements or expectations</li>
              <li>The platform will operate without interruptions, delays, or errors</li>
              <li>Data transmitted through the platform is completely secure or free from interception</li>
              <li>The platform is compatible with all devices, browsers, or operating systems</li>
              <li>Any defects or errors will be corrected or fixed within specific timeframes</li>
            </ul>
          </li>
          <li><b>Limited Liability:</b> Career Institute's total liability for any damages arising from platform use, regardless of cause, is limited to the extent permitted by law. To the maximum extent permitted, Career Institute is not liable for:
            <ul class="text-gray-800 mb-3">
              <li>Indirect, incidental, special, consequential, or punitive damages</li>
              <li>Loss of data, information, or academic records</li>
              <li>Loss of revenue, business opportunities, or anticipated profits</li>
              <li>Unauthorized access to or alteration of user transmissions</li>
              <li>External breaches, hacking, or third-party attacks</li>
              <li>Misuse of platform access by users or unauthorized parties</li>
              <li>Platform interruptions or unavailability</li>
              <li>Delays in grade reporting or academic record processing</li>
            </ul>
          </li>
          <li><b>User Responsibility:</b> Users assume all responsibility and risk for their use of the platform and any consequences resulting from such use. Career Institute recommends users maintain independent backups of important data and not rely solely on the platform for critical academic records.</li>
        </ul>

        <h3 class="mb-4">13. Updates & Modifications to Terms</h3>
        <p class="text-gray-800 mb-5">
          Career Institute reserves the right to modify, amend, or update these Terms of Service at any time. Modifications will be effective immediately upon posting to the platform, with the "Last Updated" date updated accordingly. Significant changes will be announced prominently on the platform or through direct user notification via institutional email. Continued access to and use of the platform following notification of changes constitutes acceptance of the modified Terms. Users are responsible for regularly reviewing these Terms to remain informed of any changes. If you do not agree with modified Terms, you must discontinue platform use immediately.
        </p>

        <h3 class="mb-4">14. Governing Law, Dispute Resolution & Contact Information</h3>
        <p class="text-gray-800 mb-5">
          <b>Governing Law:</b> These Terms of Service are governed by and construed in accordance with the laws of India, specifically the jurisdiction where Career Institute is located, without regard to its conflict of law provisions. Users agree to submit to the exclusive jurisdiction of the courts within India for resolution of any disputes arising from these Terms or platform use.
        </p>
        <p class="text-gray-800 mb-5">
          <b>Dispute Resolution:</b> Before initiating legal proceedings, users agree to attempt good-faith resolution of disputes through direct communication with Career Institute administration. Formal disputes must be submitted in writing to the contact information below, with detailed description of the issue and requested resolution. Career Institute will respond to disputes within 15 business days.
        </p>
        <p class="text-gray-800 mb-5">
          <b>Contact Information for Terms & Service Inquiries:</b>
        </p>
        <p class="text-gray-800">
          <b>Career Institute</b><br>
          Phone: <a href="tel:+919661430521" class="text-primary text-decoration-none">(+91) 96614 30521</a><br>
          Email: <a href="mailto:careerinstitutepatna@gmail.com" class="text-primary text-decoration-none">careerinstitutepatna@gmail.com</a><br>
          <br>
          <b>For General Administrative Inquiries & Support:</b><br>
          Business Hours: Monday - Friday, 9:00 AM - 6:00 PM IST<br>
          Administration Support: Contact Office for after-hours emergencies affecting grade reporting or examination access<br>
          Technical Support: Contact Developer through email.
        </p>

      </div>

      <div class="col-12 col-md-4">
        <div class="card shadow-light-lg bg-gray-300 mb-5">
          <div class="card-body">
            <h4>Need Help?</h4>
            <p class="fs-sm text-gray-800 mb-5">
              Contact Career Institute administration anytime for clarification, questions, or concerns regarding these Terms of Service or platform policies.
            </p>

            <h6 class="fw-bold text-uppercase text-gray-700 mb-2">Call</h6>
            <p class="fs-sm mb-5 text-primary">
              <a href="tel:+919661430521" class="text-reset text-decoration-none">
                (+91) 96614 30521
              </a>
            </p>

            <h6 class="fw-bold text-uppercase text-gray-700 mb-2">Email (Office)</h6>
            <p class="fs-sm mb-5 text-primary">
              <a href="mailto:careerinstitutepatna@gmail.com" class="text-reset text-decoration-none">
                careerinstitutepatna@gmail.com
              </a>
            </p>

            <h6 class="fw-bold text-uppercase text-gray-700 mb-2">Email (Developer) - Technical Support Only</h6>
            <p class="fs-sm mb-0 text-primary">
              <a href="mailto:mail.tanmaysinha@gmail.com" class="text-reset text-decoration-none">
                mail.tanmaysinha@gmail.com
              </a>
            </p>
          </div>
        </div>

        <div class="card shadow-light-lg bg-gray-300">
          <div class="card-body">
            <h4>Admissions</h4>
            <p class="fs-sm text-gray-800">
              Admissions are open for Session <?php echo escapeOutput(value: date(format: 'Y') . '-' . date(format: 'y', timestamp: strtotime(datetime: '+1 year'))); ?>.
            </p>
            <a href="../contactUs/" class="text-decoration-none">
              Contact Us <i class="fe fe-arrow-right ms-2"></i>
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<?php
  require_once '../components/bottom_credits.php';
  require_once '../components/web/footer.php';
?>