# 5. User Stories and Acceptance Criteria

## US-01 — Create an account
As a patient, I want to create an account so that I can book dental appointments.

**Acceptance criteria:**
- Invalid or missing required data must be rejected.
- Duplicate email addresses must be handled according to the account policy.
- A successfully registered patient can log in.

## US-02 — Select a dental service
As a patient, I want to choose a dental treatment so that I can find an appropriate appointment.

**Acceptance criteria:**
- Only active services are offered.
- The system shows doctors and slots associated with the selected service.

## US-03 — Book the first appointment
As a patient, I want to choose an available first-session appointment so that I can begin treatment.

**Acceptance criteria:**
- The slot is revalidated immediately before confirmation.
- A slot that has already been taken cannot be confirmed.
- The system creates the treatment plan and attempts to schedule future sessions.

## US-04 — View upcoming sessions
As a patient, I want to view my appointments so that I can organize my schedule.

**Acceptance criteria:**
- Only the patient's own appointments and sessions are displayed.
- Each item shows date, time, doctor, service, and status where applicable.

## US-05 — Cancel an appointment
As a patient, I want to cancel at least 24 hours before the appointment so that I can free the slot if my plans change.

**Acceptance criteria:**
- Cancellation is accepted when at least 24 hours remain.
- Cancellation is rejected when less than 24 hours remain.
- Successful cancellation updates availability and retains an audit record.

## US-06 — Receive notifications
As a patient, I want confirmations, reminders, and cancellation notices so that I remain informed.

**Acceptance criteria:**
- Notifications are created for relevant booking and cancellation events.
- Delivery status is recorded when supported by the notification channel.

## US-07 — Manage availability
As a doctor, I want to define my available time slots so that patients can book only when I am available.

**Acceptance criteria:**
- Overlapping availability definitions and confirmed appointments are validated.
- Existing bookings cannot be silently overwritten by availability changes.

## US-08 — View schedule and patient details
As a doctor, I want to view my schedule and relevant patient information so that I can prepare for visits.

**Acceptance criteria:**
- The doctor sees appointments assigned to them.
- Access to patient information is role-restricted.

## US-09 — Cancel an appointment as a doctor
As a doctor, I want to cancel an appointment when I become unavailable so that the patient can be offered alternatives.

**Acceptance criteria:**
- The original appointment cancellation is recorded.
- The system finds alternative slots and notifies the patient.
- The replacement is not confirmed until the patient accepts and the slot is revalidated.

## US-10 — Manage treatment sessions
As a doctor, I want to update session status so that the treatment history remains accurate.

**Acceptance criteria:**
- Only permitted status transitions are allowed.
- Status changes are recorded with the responsible user and timestamp.

## US-11 — Manage accounts
As an admin, I want to manage patient and doctor accounts so that users have appropriate access.

**Acceptance criteria:**
- Only an authorized admin can perform account administration.
- Account changes are persisted and auditable.

## US-12 — Manage services
As an admin, I want to configure dental services so that the booking system uses current treatment settings.

**Acceptance criteria:**
- A service can define session count, interval, and session duration.
- Inactive services are not offered for new bookings.

## US-13 — Monitor clinic activity
As an admin, I want to review bookings, cancellations, and session statuses so that I can monitor clinic operations.

**Acceptance criteria:**
- The admin can filter relevant records.
- Monitoring access does not bypass security controls for sensitive clinical details.

## US-14 — Respond to alternative slots
As a patient, I want to accept or reject proposed replacement times so that rescheduling happens with my agreement.

**Acceptance criteria:**
- An accepted offer is revalidated before confirmation.
- An expired or unavailable offer cannot be accepted.
- If no offer is accepted, the affected session remains unscheduled until another slot is selected.