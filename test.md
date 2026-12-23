TESTING DOCUMENTATION
Dental Clinic Appointment & Session Management System
Document type: Software Testing Plan and Test Cases
Version: 1.0
Platform: Web Application
Actors: Patient, Doctor, Admin
Execution status: Planned --- tests have not yet been executed.
1. Purpose
This document defines planned tests for the Dental Clinic Appointment & Session Management System. It is based on the project's Functional Requirements (FR-01 to FR-36), Non-Functional Requirements (NFR-01 to NFR-12), and the documented use cases UC-01 (Book First Appointment), UC-02 (Patient Cancels Appointment), and UC-03 (Doctor Cancels and Patient Reschedules).
Important: Expected results below are not actual test results. After running each test, the tester must fill in Actual Result and update Status to Pass, Fail, or Blocked.
2. Scope
In Scope
Patient registration, login, logout, and profile management.
Role-based access for Patient, Doctor, and Admin.
Services, doctors, and available appointment slots.
First appointment booking and treatment-plan/session generation.
Viewing appointments and session statuses.
Patient cancellation and the 24-hour policy.
Doctor cancellation, alternative slots, and patient approval.
Doctor availability and appointment management.
Notifications and Admin management.
Security, data integrity, performance, and concurrency.
Out of Scope
Online payments, insurance claims, telehealth, electronic prescriptions, and external hospital-system integrations are outside the documented project scope unless added later.
3. Testing Types
Type                    Purpose                 Project Example
Unit Testing            Test a                  Test the function/component      slot-availability independently.          check.
Integration Testing     Test connected          Verify booking creates components together.    consistent appointment, plan, sessions, and notification records.
System Testing          Test the complete       Complete booking and application.            cancellation through the web interface.
Acceptance Testing      Check that user needs   Patient books an and acceptance criteria appointment and sees it are met.                in their list.
Security Testing        Check authentication    Patient A cannot access and authorization.      Patient B's appointment.
Regression Testing      Re-run tests after code Re-test booking and changes.                cancellation after changing scheduling logic.
Performance Testing     Measure response time   Check available-slots under expected load.    response against the 2-second target.
4. Test Environment
Fill in the actual values before execution.
Item                   Value
Application            Dental Clinic Appointment & Session Management System Platform               Web Application Web server             [e.g. Apache / XAMPP] Database and version   [Fill in] Browser and version    [Fill in] Operating System       [Fill in] Test date              [DD/MM/YYYY] Tester                 [Name]
Use dedicated test accounts and fictional data: - Patient A: owns the appointment under test. - Patient B: does not own Patient A's appointment. - Doctor A: assigned to the appointment. - Doctor B: not assigned to the appointment. - Admin: administrative account.
5. Test Case Fields
Each case has an ID, requirement/use case reference, steps, expected result, actual result, and status. Status values: Not Run, Pass, Fail, Blocked.
6. Functional Test Cases
6.1 Account and Authentication
ID          Requirement   Steps / Test Data   Expected Result  Actual      Status Result
TC-01       FR-01         Register with valid Patient account  ---         Not Run required            is created.
information and a
new email.
TC-02       FR-01         Submit registration Submission is    ---         Not Run with missing or     rejected with
invalid required    validation
fields.             feedback.
TC-03       FR-01         Register using an   Duplicate        ---         Not Run email that already  account is not
exists.             created; policy
feedback is
shown.
TC-04       FR-02         Log in with a       User is          ---         Not Run registered account  authenticated
and correct         and directed to
password.           the correct role
area.
TC-05       FR-02         Log in with an      Login is         ---         Not Run incorrect password. rejected.
TC-06       FR-02         Log out, then       Session ends and ---         Not Run reopen a protected  authentication
page.               is required.
TC-07       FR-03         Update patient      Updated          ---         Not Run profile with valid  information is
data and reopen it. saved and
displayed.
TC-08       FR-04, NFR-02 As Patient, attempt Unauthorized     ---         Not Run to open a           access is
Doctor/Admin-only   denied.
page.
6.2 Services and Booking
ID          Requirement / Steps / Test   Expected Result      Actual      Status Use Case      Data                                Result
TC-09       FR-06         Open the       Active dental        ---         Not Run services page. services and
configurations are
displayed.
TC-10       FR-07, FR-08  Select a       Relevant doctors and ---         Not Run dental         available slots are
service.       displayed.
TC-11       FR-09, UC-01  Select a       Slot is revalidated  ---         Not Run doctor and     and booking succeeds
available      if still available.
slot, then
confirm
booking.
TC-12       FR-09, FR-29, In two         No                   ---         Not Run NFR-12        sessions,      overlapping/double
attempt to     booking is created.
book the same
doctor's same
time slot.
TC-13       FR-27, FR-28  Book a service Treatment plan is    ---         Not Run with a known   created and the
session count  configured sessions
and interval.  are generated.
TC-14       FR-29, FR-30  Book a         Available sessions   ---         Not Run treatment      are assigned valid
where some     slots; unresolved
future         sessions are
sessions have  identified as
no available   unscheduled and
slot.          alternatives are
offered.
TC-15       FR-13         Open patient   Patient sees their   ---         Not Run appointments   appointments and
and treatment  session statuses.
sessions.
6.3 Patient Cancellation
ID          Requirement / Steps / Test Data   Expected Result Actual      Status Use Case                                          Result
TC-16       FR-14, FR-16, Appointment owner   Cancellation    ---         Not Run UC-02         cancels more than   succeeds, slot
24 hours before     is released,
start.              related records
are updated,
and history is
recorded.
TC-17       FR-14, UC-02  Appointment owner   Cancellation is ---         Not Run cancels exactly 24  accepted
hours before start. because the
rule says at
least 24 hours.
TC-18       FR-15, UC-02  Appointment owner   Cancellation is ---         Not Run attempts            rejected and
cancellation 23     policy feedback
hours 59 minutes    is displayed.
before start.
TC-19       FR-14, NFR-02 Patient B attempts  Request is      ---         Not Run to cancel Patient   rejected;
A's appointment.    patients can
cancel only
their own
eligible
appointments.
TC-20       FR-15         Attempt to cancel   Invalid         ---         Not Run an                  repeated
already-cancelled   cancellation is
or otherwise        prevented and
ineligible          history is
appointment.        preserved.
6.4 Doctor Cancellation and Rescheduling
ID          Requirement / Steps / Test Data            Expected Result  Actual      Status Use Case                                                    Result
TC-21       FR-21, UC-03  Assigned doctor cancels an   Authorized       ---         Not Run active appointment.          cancellation is
recorded.
TC-22       FR-22, FR-23, After doctor cancellation,   Suitable         ---         Not Run UC-03         inspect alternative slots    alternatives are
and patient notifications.   offered and the
patient is
notified.
TC-23       FR-24, UC-03  Patient does not accept an   No replacement   ---         Not Run offered alternative.         appointment is
confirmed
without patient
acceptance.
TC-24       FR-24, UC-03  Patient accepts an           System           ---         Not Run alternative slot.            revalidates
availability and
reschedules only
after acceptance
and successful
validation.
TC-25       FR-25         Inspect original appointment Original         ---         Not Run after                        cancellation
cancellation/rescheduling.   history is
preserved.
TC-26       FR-17, FR-18  Doctor updates working hours Availability is  ---         Not Run and blocks an unavailable    saved subject to
period.                      existing booking
rules.
TC-27       FR-19, FR-20  Doctor opens schedule and    Doctor sees      ---         Not Run information for an assigned  daily/upcoming
patient.                     schedule and
relevant
booked-patient
information.
TC-28       FR-26         Doctor changes a session     Session status   ---         Not Run status to Completed or       is updated and
No-show.                     displayed
correctly.
6.5 Notifications and Administration
ID          Requirement   Steps / Test     Expected Result            Actual      Status Data                                        Result
TC-29       FR-32         Complete a valid Booking confirmation is    ---         Not Run booking and      generated for the patient.
inspect
notifications.
TC-30       FR-33         Cancel an        Relevant                   ---         Not Run appointment or   cancellation/alternative
propose an       notification is sent to
alternative.     the affected patient.
TC-31       FR-34         Admin creates,   Permitted changes are      ---         Not Run updates, and     saved and active state is
deactivates a    reflected.
service.
TC-32       FR-05, FR-35  Admin manages a  Admin can perform          ---         Not Run patient or       permitted
doctor account.  account-management
operations.
TC-33       FR-36         Admin opens      Appointment, cancellation, ---         Not Run clinic           and session statuses are
monitoring.      available for monitoring.
7. Non-Functional Test Cases
ID          Requirement   Test Steps         Expected Result   Actual      Status Result
NTC-01      NFR-01        Register a test    Password uses a   ---         Not Run user and inspect   secure hash; it
how the password   is not stored as
is stored.         readable plain
text.
NTC-02      NFR-01        Check the deployed Production web    ---         Not Run production         traffic uses
connection.        HTTPS.
NTC-03      NFR-02,       Attempt to access  Access is denied  ---         Not Run NFR-10        another user's     and private data
private/clinical   is not disclosed.
data without
permission.
NTC-04      NFR-03        Measure common     Available-slots   ---         Not Run operation response and other common
times under normal operations meet
expected load.     the documented
2-second target.
NTC-05      NFR-05,       Safely trigger a   No partially      ---         Not Run NFR-06        booking failure    confirmed booking
during a           remains; related
multi-step         records stay
operation and      consistent.
inspect records.
NTC-06      NFR-07        Ask representative Navigation and    ---         Not Run users to complete  feedback are
common tasks.      clear for all
three roles.
NTC-07      NFR-08        Test agreed        Application       ---         Not Run current browsers   remains usable
and screen sizes.  and responsive.
NTC-08      NFR-09        Review separation  Structure         ---         Not Run of presentation,   supports
business logic,    maintainability
and data access.   and separation of
concerns.
NTC-09      NFR-11        Create a database  Backup and        ---         Not Run backup and test    recovery work
the documented     according to the
recovery           procedure.
procedure.
NTC-10      NFR-12        Run concurrent     No double booking ---         Not Run attempts for       occurs.
overlapping slots
for the same
doctor.
8. Boundary Value Analysis --- 24-Hour Cancellation
The documented rule permits cancellation at least 24 hours before appointment start.
ID                      Time Remaining Expected Result  Reason
BVA-01                        48 hours Accept           More than 24 hours remain.
BVA-02                Exactly 24 hours Accept           Requirement says at least 24 hours.
BVA-03             23 hours 59 minutes Reject           Less than 24 hours remain.
BVA-04                        12 hours Reject           Less than 24 hours remain.
BVA-05             Appointment already Reject           Not eligible for started                  advance cancellation.
9. Execution Summary
Initial state before test execution:
Metric                       Count
Total planned test cases        48 Passed                           0 Failed                           0 Blocked                          0 Not Run                         48
These are planning counts, not measured application results. Update them after execution.
Status definitions: Pass = actual result matches expected result; Fail = behavior differs; Blocked = dependency/environment prevents execution; Not Run = not yet executed.
10. Bug Report Template
Field                Details
Bug ID               BUG-001 Related Test Case    [TC-ID] Title                [Short problem description] Severity             Critical / High / Medium / Low Priority             High / Medium / Low Preconditions        [Required setup] Steps to Reproduce   1. [Step] 2. [Step] 3. [Step] Expected Result      [What should happen] Actual Result        [What happened] Evidence             [Screenshot, error, or log] Status               Open / In Progress / Fixed / Retest / Closed Reported By / Date   [Name] / [DD/MM/YYYY]
11. Entry and Exit Criteria
Entry Criteria
Application is available in a test environment.
Test database has sample users, doctors, services, and appointments.
Test accounts for all required roles are prepared.
Tester can access the relevant features.
Exit Criteria
All applicable planned tests have been executed.
Failed tests have defect reports.
Critical/high-severity defects are resolved or formally documented.
Fixed defects are retested.
Final execution counts are updated.
12. Notes and Limitations
This is a test plan and set of planned test cases; it does not claim that the application has passed testing.
Requirement IDs refer to the project's requirements documentation. Confirm them against the final agreed project version.
Fill in the real environment, tester, dates, actual results, and evidence.
HTTPS, backup/recovery, performance, and concurrency tests may require a suitable test/staging environment.
Mark a test Pass only after observing the expected behavior; keep screenshots, database checks, or logs as evidence where practical.
End of Document