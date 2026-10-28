# Dental Clinic Appointment & Session Management System

## 1. Project Overview

The Dental Clinic Appointment & Session Management System is a web application designed to manage dental service selection, appointment booking, treatment plans, recurring treatment sessions, doctor availability, cancellations, rescheduling, and notifications. It supports three main roles: Patient, Doctor, and Admin.

### 1.1 Project Objectives

- Allow patients to register, log in, select dental services, and book appointments.
- Automatically generate subsequent treatment sessions based on configured service rules and available slots.
- Allow doctors to manage availability, review schedules, access relevant patient information, and cancel appointments when necessary.
- When a doctor cancels, suggest nearby available slots and require patient approval before confirming a replacement appointment.
- Apply the 24-hour patient cancellation policy consistently.
- Provide administrative tools for user, service, and clinic management.

### 1.2 Scope

**In scope:** accounts and role-based access, service catalogue, doctor availability, appointment booking, treatment plans and sessions, cancellation, alternative-slot offers, notifications, and basic administrative monitoring.

**Out of scope unless added later:** online payments, insurance claims, telehealth, electronic prescriptions, and integrations with external hospital systems.

## 2. Actors and Responsibilities

| Actor | Responsibilities |
|---|---|
| Patient | Register/login, manage profile, select dental service, view available doctors and slots, book first session, view sessions, cancel eligible appointments, respond to alternative-slot offers, receive notifications. |
| Doctor | Manage working hours and availability, view schedule and relevant patient information, cancel appointments, update session status. |
| Admin | Manage patient/doctor accounts, manage dental services and clinic settings, monitor bookings, cancellations, and session statuses. |

## 3. Functional Requirements

### 3.1 Account and Authentication

| ID | Requirement |
|---|---|
| FR-01 | The system shall allow patients to create accounts using valid registration data. |
| FR-02 | The system shall allow registered users to log in and log out securely. |
| FR-03 | The system shall allow patients to view and update their profile information. |
| FR-04 | The system shall enforce role-based access for Patients, Doctors, and Admins. |
| FR-05 | The system shall allow the Admin to manage patient and doctor accounts. |

### 3.2 Services and Appointment Booking

| ID | Requirement |
|---|---|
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

### 3.3 Doctor Management

| ID | Requirement |
|---|---|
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

### 3.4 Automatic Treatment Scheduling

| ID | Requirement |
|---|---|
| FR-27 | The system shall create a treatment plan based on the selected dental service. |
| FR-28 | The system shall generate the required number of treatment sessions automatically using the configured session count and interval. |
| FR-29 | The system shall assign available appointment slots to generated sessions without creating conflicting bookings. |
| FR-30 | If a suitable slot is unavailable, the system shall identify the affected session and offer available alternatives instead of booking an unavailable slot. |
| FR-31 | The system shall update future session schedules when an appointment is rescheduled or cancelled, while preserving the treatment plan. |

### 3.5 Notifications and Administration

| ID | Requirement |
|---|---|
| FR-32 | The system shall send booking confirmations and appointment reminders. |
| FR-33 | The system shall notify patients about cancellations, proposed alternatives, and rescheduling outcomes. |
| FR-34 | The system shall allow the Admin to create, update, and deactivate dental services. |
| FR-35 | The system shall allow the Admin to manage doctor accounts and clinic settings. |
| FR-36 | The system shall allow the Admin to monitor appointments, cancellations, and treatment-session statuses. |

## 4. Non-Functional Requirements

| ID | Category | Requirement |
|---|---|---|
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
| NFR-13 | Booking Efficiency | The system shall allow a patient to complete an appointment booking in no more than 3 steps. |
| NFR-14 | Navigation Efficiency | The appointment booking process shall require no more than 2 pages/screens to complete, excluding login or registration when required. |
| NFR-15 | Page Load Performance | Each booking-related page shall load within 2 seconds under normal expected network and server conditions. |
