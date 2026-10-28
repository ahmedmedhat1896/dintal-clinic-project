
# Class Diagram
## Dental Clinic Appointment & Session Management System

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

---

## 7.1 Class Responsibilities

| Class | Responsibility |
|---|---|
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
