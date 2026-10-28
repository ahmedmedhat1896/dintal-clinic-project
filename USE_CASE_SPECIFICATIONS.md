
# Use Case Specifications
## Dental Clinic Appointment & Session Management System

This document describes the main use cases of the Dental Clinic Appointment & Session Management System.

---

## UC-01 — Book First Appointment

### Primary Actor
Patient

### Preconditions
Patient is logged in and the selected service is active.

### Main Flow
1. Patient selects a service.
2. System shows relevant doctors and available slots.
3. Patient chooses the first appointment.
4. System revalidates the slot.
5. System confirms the appointment.
6. System creates a treatment plan and generates future sessions using service configuration.
7. System books available slots and marks any unresolved sessions as unscheduled.
8. System sends confirmation.

### Alternative Flow
If the slot is no longer available, the system asks the patient to select another slot. If future slots are unavailable, the affected sessions remain unscheduled and alternatives are shown.

### Postconditions
The appointment and treatment plan are stored; scheduled sessions have valid appointments.

---

## UC-02 — Patient Cancels Appointment

### Primary Actor
Patient

### Preconditions
Patient is logged in and owns the appointment.

### Main Flow
1. Patient selects an appointment.
2. System checks ownership, status, and time remaining.
3. If at least 24 hours remain, cancellation is accepted.
4. The slot is released.
5. Affected scheduling records are updated and notifications are sent.

### Alternative Flow
If less than 24 hours remain, the system rejects the request and explains the policy.

### Postconditions
Cancellation is recorded and history is preserved.

---

## UC-03 — Doctor Cancels and Patient Reschedules

### Primary Actor
Doctor; Patient participates in accepting an alternative.

### Preconditions
The doctor is authorized for the appointment and the appointment is active.

### Main Flow
1. Doctor selects the appointment and provides a cancellation reason if required.
2. System records cancellation.
3. System searches for suitable available slots.
4. System creates alternative-slot offers and notifies the patient.
5. Patient selects and accepts an offer.
6. System revalidates availability.
7. System creates/confirms the replacement appointment and links it to the original record.
8. System notifies the patient and doctor.

### Alternative Flow A — No Slots Found
Notify the patient and leave the session unscheduled.

### Alternative Flow B — Patient Rejects or Ignores Offers
Do not confirm a replacement; allow a later search for alternatives.

### Alternative Flow C — Selected Slot Is Taken or Offer Expired
Reject acceptance and show fresh alternatives.

### Postconditions
Original cancellation is retained; a replacement exists only if patient approval and slot revalidation both succeed.
