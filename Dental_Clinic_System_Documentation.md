DENTAL CLINIC

Appointment & Session Management System

Software Engineering Project Documentation  
  
Platform: Web Application  
Actors: Patient, Doctor, Admin  
  
Prepared as a project documentation draft

# Document Control

| Item | Details |

| --- | --- |

| Project name | Dental Clinic Appointment & Session Management System |

| Document type | Software Requirements and UML Design |

| Version | 1.0 — Draft |

| Platform | Web Application |

| Primary actors | Patient, Doctor, Admin |

| Scheduling policy | Automatic generation of future treatment sessions using configured service rules and real availability |

| Doctor cancellation policy | System proposes alternative slots; patient approval is required before rescheduling |

| Patient cancellation policy | Patient may cancel at least 24 hours before appointment start |

# 1. Project Overview

The Dental Clinic Appointment & Session Management System is a web application designed to manage dental service selection, appointment booking, treatment plans, recurring treatment sessions, doctor availability, cancellations, rescheduling, and notifications. It supports three main roles: Patient, Doctor, and Admin.

## 1.1 Project Objectives

Allow patients to register, log in, select dental services, and book appointments.

Automatically generate subsequent treatment sessions based on configured service rules and available slots.

Allow doctors to manage availability, review schedules, access relevant patient information, and cancel appointments when necessary.

When a doctor cancels, suggest nearby available slots and require patient approval before confirming a replacement appointment.

Apply the 24-hour patient cancellation policy consistently.

Provide administrative tools for user, service, and clinic management.

## 1.2 Scope

In scope: accounts and role-based access, service catalogue, doctor availability, appointment booking, treatment plans and sessions, cancellation, alternative-slot offers, notifications, and basic administrative monitoring.

Out of scope unless added later: online payments, insurance claims, telehealth, electronic prescriptions, and integrations with external hospital systems.

# 2. Actors and Responsibilities

| Actor | Responsibilities |

| --- | --- |

| Patient | Register/login, manage profile, select dental service, view available doctors and slots, book first session, view sessions, cancel eligible appointments, respond to alternative-slot offers, receive notifications. |

| Doctor | Manage working hours and availability, view schedule and relevant patient information, cancel appointments, update session status. |

| Admin | Manage patient/doctor accounts, manage dental services and clinic settings, monitor bookings, cancellations, and session statuses. |

# 3. Functional Requirements

## 3.1 Account and Authentication

| ID | Requirement |

| --- | --- |

| FR-01 | The system shall allow patients to create accounts using valid registration data. |

| FR-02 | The system shall allow registered users to log in and log out securely. |

| FR-03 | The system shall allow patients to view and update their profile information. |

| FR-04 | The system shall enforce role-based access for Patients, Doctors, and Admins. |

| FR-05 | The system shall allow the Admin to manage patient and doctor accounts. |

## 3.2 Services and Appointment Booking

| ID | Requirement |

| --- | --- |

| FR-06 | The system shall display active dental services and their configurations. |

| FR-07 | The system shall allow patients to select a dental service. |

| FR-08 | The system shall display doctors who provide the selected service and their available slots. |

| FR-09 | The system shall allow patients to select an available appointment for the first treatment session. |

| FR-10 | The system shall validate slot availability before confirming a booking and prevent conflicting bookings. |

| FR-11 | The system shall confirm successful bookings and notify the patient. |

| FR-12 | The system shall automatically generate subsequent treatment sessions according to the selected service's configured session count and interval, subject to doctor availability. |

| FR-13 | The system shall display the patient's appointments and treatment sessions with their statuses. |

| FR-14 | The system shall allow patients to cancel their own eligible appointments at least 24 hours before the appointment starts. |

| FR-15 | The system shall reject patient cancellation requests submitted less than 24 hours before the appointment starts. |

| FR-16 | The system shall update slot availability after a successful cancellation. |

## 3.3 Doctor Management

| ID | Requirement |

| --- | --- |

| FR-17 | The system shall allow doctors to define and update working hours and available slots. |

| FR-18 | The system shall allow doctors to block unavailable periods, subject to existing booking rules. |

| FR-19 | The system shall display each doctor's daily and upcoming appointment schedule. |

| FR-20 | The system shall allow doctors to view relevant information about patients booked with them. |

| FR-21 | The system shall allow doctors to cancel appointments when they become unavailable. |

| FR-22 | The system shall automatically identify alternative available slots after a doctor cancels an appointment. |

| FR-23 | The system shall notify the affected patient of the cancellation and offer alternative slots for approval. |

| FR-24 | The system shall reschedule the appointment only after the patient accepts an alternative slot. |

| FR-25 | The system shall preserve the original appointment's cancellation history. |

| FR-26 | The system shall allow doctors to update treatment-session statuses, such as Completed or No-show. |

## 3.4 Automatic Treatment Scheduling

| ID | Requirement |

| --- | --- |

| FR-27 | The system shall create a treatment plan based on the selected dental service. |

| FR-28 | The system shall generate the required number of treatment sessions automatically using the configured session count and interval. |

| FR-29 | The system shall assign available appointment slots to generated sessions without creating conflicting bookings. |

| FR-30 | If a suitable slot is unavailable, the system shall identify the affected session and offer available alternatives instead of booking an unavailable slot. |

| FR-31 | The system shall update future session schedules when an appointment is rescheduled or cancelled, while preserving the treatment plan. |

## 3.5 Notifications and Administration

| ID | Requirement |

| --- | --- |

| FR-32 | The system shall send booking confirmations and appointment reminders. |

| FR-33 | The system shall notify patients about cancellations, proposed alternatives, and rescheduling outcomes. |

| FR-34 | The system shall allow the Admin to create, update, and deactivate dental services. |

| FR-35 | The system shall allow the Admin to manage doctor accounts and clinic settings. |

| FR-36 | The system shall allow the Admin to monitor appointments, cancellations, and treatment-session statuses. |

# 4. Non-Functional Requirements

| ID | Category | Requirement |

| --- | --- | --- |

| NFR-01 | Security | Passwords shall be stored using a secure password-hashing algorithm; web traffic shall use HTTPS in production. |

| NFR-02 | Authorization | Users shall access only the data and operations permitted by their roles. |

| NFR-03 | Performance | Common operations, such as viewing available slots, should respond within 2 seconds under normal expected load. |

| NFR-04 | Availability | The target service availability should be 99.5% monthly, excluding planned maintenance. |

| NFR-05 | Reliability | A failed booking operation shall not leave a partially confirmed appointment. |

| NFR-06 | Data integrity | The system shall maintain consistent relationships among patients, appointments, plans, sessions, and notifications. |

| NFR-07 | Usability | The web interface shall provide clear navigation and feedback for all three user roles. |

| NFR-08 | Compatibility | The web application should support current versions of major browsers and responsive layouts for agreed screen sizes. |

| NFR-09 | Maintainability | The application shall separate presentation, business logic, and data access concerns. |

| NFR-10 | Privacy | Patient and clinical information shall be disclosed only to authorized users with a legitimate need. |

| NFR-11 | Backup and recovery | The database shall be backed up regularly, and a documented recovery procedure shall be maintained. |

| NFR-12 | Concurrency | Concurrent attempts to book overlapping time slots for the same doctor shall be handled without double booking. |

# 5. User Stories and Acceptance Criteria

## US-01 — Create an account

As a patient, I want to create an account so that I can book dental appointments.

Acceptance criteria:

Invalid or missing required data must be rejected.

Duplicate email addresses must be handled according to the account policy.

A successfully registered patient can log in.

## US-02 — Select a dental service

As a patient, I want to choose a dental treatment so that I can find an appropriate appointment.

Acceptance criteria:

Only active services are offered.

The system shows doctors and slots associated with the selected service.

## US-03 — Book the first appointment

As a patient, I want to choose an available first-session appointment so that I can begin treatment.

Acceptance criteria:

The slot is revalidated immediately before confirmation.

A slot that has already been taken cannot be confirmed.

The system creates the treatment plan and attempts to schedule future sessions.

## US-04 — View upcoming sessions

As a patient, I want to view my appointments so that I can organize my schedule.

Acceptance criteria:

Only the patient's own appointments and sessions are displayed.

Each item shows date, time, doctor, service, and status where applicable.

## US-05 — Cancel an appointment

As a patient, I want to cancel at least 24 hours before the appointment so that I can free the slot if my plans change.

Acceptance criteria:

Cancellation is accepted when at least 24 hours remain.

Cancellation is rejected when less than 24 hours remain.

Successful cancellation updates availability and retains an audit record.

## US-06 — Receive notifications

As a patient, I want confirmations, reminders, and cancellation notices so that I remain informed.

Acceptance criteria:

Notifications are created for relevant booking and cancellation events.

Delivery status is recorded when supported by the notification channel.

## US-07 — Manage availability

As a doctor, I want to define my available time slots so that patients can book only when I am available.

Acceptance criteria:

Overlapping availability definitions and confirmed appointments are validated.

Existing bookings cannot be silently overwritten by availability changes.

## US-08 — View schedule and patient details

As a doctor, I want to view my schedule and relevant patient information so that I can prepare for visits.

Acceptance criteria:

The doctor sees appointments assigned to them.

Access to patient information is role-restricted.

## US-09 — Cancel an appointment as a doctor

As a doctor, I want to cancel an appointment when I become unavailable so that the patient can be offered alternatives.

Acceptance criteria:

The original appointment cancellation is recorded.

The system finds alternative slots and notifies the patient.

The replacement is not confirmed until the patient accepts and the slot is revalidated.

## US-10 — Manage treatment sessions

As a doctor, I want to update session status so that the treatment history remains accurate.

Acceptance criteria:

Only permitted status transitions are allowed.

Status changes are recorded with the responsible user and timestamp.

## US-11 — Manage accounts

As an admin, I want to manage patient and doctor accounts so that users have appropriate access.

Acceptance criteria:

Only an authorized admin can perform account administration.

Account changes are persisted and auditable.

## US-12 — Manage services

As an admin, I want to configure dental services so that the booking system uses current treatment settings.

Acceptance criteria:

A service can define session count, interval, and session duration.

Inactive services are not offered for new bookings.

## US-13 — Monitor clinic activity

As an admin, I want to review bookings, cancellations, and session statuses so that I can monitor clinic operations.

Acceptance criteria:

The admin can filter relevant records.

Monitoring access does not bypass security controls for sensitive clinical details.

## US-14 — Respond to alternative slots

As a patient, I want to accept or reject proposed replacement times so that rescheduling happens with my agreement.

Acceptance criteria:

An accepted offer is revalidated before confirmation.

An expired or unavailable offer cannot be accepted.

If no offer is accepted, the affected session remains unscheduled until another slot is selected.

# 6. Use Case Model

Primary actors: Patient, Doctor, and Admin. The following use cases describe the main interactions with the web application.

## 6.1 Use Case Diagram (Mermaid source)

```mermaid

flowchart LR
    P[Patient]
    D[Doctor]
    A[Admin]
    subgraph S[Dental Clinic Web Application]
        UC1([Register / Login])
        UC2([Select Dental Service])
        UC3([View Available Doctors and Slots])
        UC4([Book First Appointment])
        UC5([Validate Slot])
        UC6([Create Treatment Plan])
        UC7([Generate Future Sessions])
        UC8([View Appointments])
        UC9([Cancel Appointment])
        UC10([Check 24-Hour Rule])
        UC11([Receive Notifications])
        UC12([Manage Availability])
        UC13([View Schedule and Patient Details])
        UC14([Cancel Appointment as Doctor])
        UC15([Find Alternative Slots])
        UC16([Accept Alternative Slot])
        UC17([Update Session Status])
        UC18([Manage Users])
        UC19([Manage Services])
        UC20([Monitor Clinic Activity])
    end
    P --- UC1
    P --- UC2
    P --- UC3
    P --- UC4
    P --- UC8
    P --- UC9
    P --- UC11
    P --- UC16
    D --- UC1
    D --- UC12
    D --- UC13
    D --- UC14
    D --- UC17
    A --- UC1
    A --- UC18
    A --- UC19
    A --- UC20
    UC4 -.->|include| UC5
    UC4 -.->|include| UC6
    UC6 -.->|include| UC7
    UC9 -.->|include| UC10
    UC14 -.->|include| UC15
    UC14 -.->|include| UC11
    UC15 -.->|proposes| UC16
    UC16 -.->|accepted slot| UC11

```

## 6.2 UC-01 — Book First Appointment

| Field | Description |

| --- | --- |

| Primary actor | Patient |

| Preconditions | Patient is logged in and the selected service is active. |

| Main flow | 1. Patient selects a service. 2. System shows relevant doctors and available slots. 3. Patient chooses the first appointment. 4. System revalidates the slot. 5. System confirms the appointment. 6. System creates a treatment plan and generates future sessions using service configuration. 7. System books available slots and marks any unresolved sessions as unscheduled. 8. System sends confirmation. |

| Alternative flow | If the slot is no longer available, the system asks the patient to select another slot. If future slots are unavailable, the affected sessions remain unscheduled and alternatives are shown. |

| Postconditions | The appointment and treatment plan are stored; scheduled sessions have valid appointments. |

## 6.3 UC-02 — Patient Cancels Appointment

| Field | Description |

| --- | --- |

| Primary actor | Patient |

| Preconditions | Patient is logged in and owns the appointment. |

| Main flow | 1. Patient selects an appointment. 2. System checks ownership, status, and time remaining. 3. If at least 24 hours remain, cancellation is accepted. 4. The slot is released. 5. Affected scheduling records are updated and notifications are sent. |

| Alternative flow | If less than 24 hours remain, the system rejects the request and explains the policy. |

| Postconditions | Cancellation is recorded and history is preserved. |

## 6.4 UC-03 — Doctor Cancels and Patient Reschedules

| Field | Description |

| --- | --- |

| Primary actor | Doctor; Patient participates in accepting an alternative. |

| Preconditions | The doctor is authorized for the appointment and the appointment is active. |

| Main flow | 1. Doctor selects the appointment and provides a cancellation reason if required. 2. System records cancellation. 3. System searches for suitable available slots. 4. System creates alternative-slot offers and notifies the patient. 5. Patient selects and accepts an offer. 6. System revalidates availability. 7. System creates/confirms the replacement appointment and links it to the original record. 8. System notifies the patient and doctor. |

| Alternative flow A | No slots found: notify the patient and leave the session unscheduled. |

| Alternative flow B | Patient rejects or ignores offers: do not confirm a replacement; allow a later search for alternatives. |

| Alternative flow C | Selected slot is taken or offer expired: reject acceptance and show fresh alternatives. |

| Postconditions | Original cancellation is retained; a replacement exists only if patient approval and slot revalidation both succeed. |

# 7. Class Diagram

The class model separates users, appointments, treatment plans, individual treatment sessions, availability, alternative-slot offers, notifications, and scheduling logic.

```mermaid

classDiagram
    class User {
        <<abstract>>
        +int userId
        +String name
        +String email
        -String passwordHash
        +login()
        +logout()
        +updateProfile()
    }
    class Patient {
        +String phone
        +register()
        +viewAppointments()
        +bookAppointment()
        +cancelAppointment()
        +acceptAlternativeSlot()
    }
    class Doctor {
        +String specialization
        +setAvailability()
        +viewSchedule()
        +viewPatientInfo()
        +cancelAppointment()
        +updateSessionStatus()
    }
    class Admin {
        +manageUsers()
        +manageServices()
        +monitorBookings()
    }
    class DentalService {
        +int serviceId
        +String name
        +String description
        +int sessionCount
        +int intervalDays
        +int sessionDurationMinutes
        +bool isActive
    }
    class AvailabilitySlot {
        +int slotId
        +DateTime startTime
        +DateTime endTime
        +String status
        +isAvailable()
    }
    class Appointment {
        +int appointmentId
        +DateTime startTime
        +DateTime endTime
        +String status
        +DateTime createdAt
        +confirm()
        +cancel()
        +reschedule()
    }
    class TreatmentPlan {
        +int planId
        +DateTime createdAt
        +String status
        +generateSessions()
        +getSessions()
    }
    class TreatmentSession {
        +int sessionId
        +int sessionNumber
        +String status
        +DateTime scheduledAt
        +markCompleted()
        +markNoShow()
    }
    class TreatmentSchedulingService {
        +generatePlan()
        +generateSessions()
        +findAvailableSlots()
        +scheduleSessions()
        +rescheduleSession()
    }
    class ReschedulingOffer {
        +int offerId
        +DateTime proposedStart
        +DateTime proposedEnd
        +String status
        +DateTime expiresAt
        +accept()
        +reject()
    }
    class Notification {
        +int notificationId
        +String message
        +String type
        +String status
        +DateTime createdAt
        +send()
        +markAsRead()
    }
    User <|-- Patient
    User <|-- Doctor
    User <|-- Admin
    Patient "1" --> "0..*" Appointment : books
    Doctor "1" --> "0..*" Appointment : attends
    Doctor "1" --> "0..*" AvailabilitySlot : defines
    Patient "1" --> "0..*" TreatmentPlan : receives
    Doctor "1" --> "0..*" TreatmentPlan : supervises
    DentalService "1" --> "0..*" TreatmentPlan : based on
    TreatmentPlan "1" *-- "1..*" TreatmentSession : contains
    TreatmentSession "1" --> "0..*" Appointment : scheduled through
    Appointment "0..1" --> "0..*" ReschedulingOffer : has offers
    ReschedulingOffer "0..*" --> "0..1" AvailabilitySlot : proposes
    Patient "1" --> "0..*" ReschedulingOffer : responds to
    User "1" --> "0..*" Notification : receives
    TreatmentSchedulingService ..> TreatmentPlan : generates
    TreatmentSchedulingService ..> TreatmentSession : creates
    TreatmentSchedulingService ..> AvailabilitySlot : searches
    TreatmentSchedulingService ..> Appointment : schedules
    TreatmentSchedulingService ..> ReschedulingOffer : proposes

```

## 7.1 Class Responsibilities

| Class | Responsibility |

| --- | --- |

| User | Common user attributes and authentication/profile behavior. |

| Patient | Patient actions: book, view, cancel, and accept an alternative. |

| Doctor | Availability, schedule, relevant patient information, cancellations, and session status. |

| Admin | User/service management and clinic monitoring. |

| DentalService | Treatment configuration, including session count, interval, and duration. |

| AvailabilitySlot | A potential time interval; availability must be rechecked before booking. |

| Appointment | A concrete booked time with a status and cancellation/rescheduling history. |

| TreatmentPlan | A treatment course linked to the patient, doctor, and service. |

| TreatmentSession | One step in the treatment plan, whether scheduled or awaiting a slot. |

| TreatmentSchedulingService | Business logic for generating sessions and finding/scheduling available slots. |

| ReschedulingOffer | A proposed alternative time with pending/accepted/rejected/expired state. |

| Notification | Records and delivers booking, reminder, cancellation, and rescheduling messages. |

# 8. Business Rules

| ID | Rule |

| --- | --- |

| BR-01 | The system must not confirm overlapping appointments for the same doctor. |

| BR-02 | A patient may cancel an eligible appointment only when at least 24 hours remain before its start time. |

| BR-03 | A doctor may cancel an appointment when necessary; the patient must be notified. |

| BR-04 | Future treatment sessions are generated from configured service rules and valid clinical scheduling constraints. |

| BR-05 | If no suitable slot exists, the session remains unscheduled or requires patient selection; the system must not invent availability. |

| BR-06 | Doctor-initiated rescheduling requires patient approval of an alternative slot. |

| BR-07 | The system must revalidate the alternative slot when the patient accepts it. |

| BR-08 | Cancelling an appointment must not delete the treatment plan or erase the original appointment history. |

| BR-09 | Users may access only records permitted by their role and relationship to the patient/appointment. |

| BR-10 | Important appointment and session changes should be auditable. |

# 9. Web Application Architecture

| Layer | Responsibilities / examples |

| --- | --- |

| Presentation layer | Responsive web pages: patient portal, doctor dashboard, admin dashboard. |

| Application / business logic layer | Authentication, role authorization, booking, cancellation rules, automatic scheduling, rescheduling offers, notification orchestration. |

| Data access layer | Validated queries and transactions for users, services, slots, appointments, treatment plans, sessions, offers, and notifications. |

| Database | Persistent records and integrity constraints; enforce no conflicting bookings through transactions/appropriate constraints. |

| Notification provider (optional integration) | Email, SMS, or in-app delivery depending on the implementation. |

# 10. Key Validation and Edge Cases

Two patients attempt to book the same slot at the same time: only one booking can be confirmed.

The patient cancels exactly 24 hours before the start time: cancellation is allowed under the stated policy.

The patient cancels 23 hours and 59 minutes before the start time: cancellation is rejected.

A doctor cancels but no alternative slot exists: notify the patient and leave the session unscheduled pending a new choice.

The patient accepts an alternative that another patient has just booked: revalidate, reject the stale offer, and show new alternatives.

A service's session configuration changes after a treatment plan was created: define whether existing plans retain their original configuration; recommended default is to preserve their snapshot unless a doctor explicitly updates the plan.

A doctor tries to block a period containing confirmed appointments: prevent silent conflict and require handling of affected appointments.

A notification provider fails: retain the notification record and provide retry or delivery-status handling where supported.

# 11. Assumptions and Open Decisions

The application is a web application with responsive layouts.

The system has three primary roles: Patient, Doctor, and Admin.

The patient selects the first appointment; later sessions are generated automatically.

The exact treatment schedule is driven by service configuration and clinical rules. Actual slot availability always takes precedence over a target date.

When the doctor cancels, the system proposes alternatives and the patient must approve one before it is confirmed.

The 24-hour cancellation rule is based on the appointment's local start time. Exactly 24 hours before is allowed.

The project team should decide whether reminders are in-app only, email, or SMS, and define the reminder timing.

The project team should decide how long alternative-slot offers remain valid and how many alternatives are shown.

The project team should confirm the technology stack, deployment environment, and database choice before implementation.

# 12. Suggested Implementation Checklist

Create the ER diagram and database schema.

Implement authentication and role-based authorization.

Implement dental-service configuration and doctor availability.

Implement atomic appointment booking and overlap prevention.

Implement treatment-plan/session generation and unscheduled-session handling.

Implement patient cancellation policy and cancellation history.

Implement doctor cancellation, alternative-slot offers, patient approval, and revalidation.

Implement notifications and reminders.

Build patient, doctor, and admin web interfaces.

Test all functional requirements, boundary cases, permissions, and concurrent booking attempts.

# Appendix A — UML Rendering

The Mermaid source included above can be copied into a Mermaid-compatible editor to render diagrams. For formal UML submission, verify notation and labels against the course rubric and export the rendered diagrams as images or PDF.

This document is a structured design draft based on the agreed project decisions. Numeric performance and availability targets are proposed targets and should be validated against the course requirements and intended deployment.
