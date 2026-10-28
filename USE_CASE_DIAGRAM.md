
# Use Case Diagram
## Dental Clinic Appointment & Session Management System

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
