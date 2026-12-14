<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('patient');

$pid = patient_id($conn);
$error = '';

$treatments = $conn->query(
    'SELECT * FROM treatments WHERE is_active = 1 ORDER BY name'
)->fetchAll();

$doctors = $conn->query(
    "SELECT d.id, u.name, d.specialization
     FROM doctors d
     JOIN users u ON u.id = d.user_id
     ORDER BY u.name"
)->fetchAll();

$selectedTreatment = (int)($_POST['treatment_id'] ?? $_GET['treatment_id'] ?? 0);
$selectedDoctor = (int)($_POST['doctor_id'] ?? $_GET['doctor_id'] ?? 0);
$date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));

$slots = [];
$treatment = null;

if ($selectedTreatment > 0) {
    $stmt = $conn->prepare(
        'SELECT * FROM treatments WHERE id = ? AND is_active = 1'
    );
    $stmt->execute([$selectedTreatment]);
    $treatment = $stmt->fetch();
}

if (
    $selectedDoctor > 0 &&
    $treatment &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
) {
    $slots = available_slots(
        $conn,
        $selectedDoctor,
        $date,
        (int)$treatment['duration_minutes']
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book'])) {
    $time = $_POST['time'] ?? '';

    if (!$treatment || !$selectedDoctor || !$time) {
        $error = 'Please choose treatment, doctor, date and time.';
    } else {
        try {
            $conn->beginTransaction();

            $doctorCheck = $conn->prepare(
                'SELECT id FROM doctors WHERE id = ?'
            );
            $doctorCheck->execute([$selectedDoctor]);

            if (!$doctorCheck->fetch()) {
                throw new Exception('Selected doctor was not found.');
            }

            $first = $date . ' ' . $time . ':00';
            $count = (int)$treatment['session_count'];
            $interval = (int)$treatment['interval_days'];
            $dates = [];

            for ($i = 0; $i < $count; $i++) {
                $appointmentDate = (new DateTime($first))
                    ->modify('+' . ($i * $interval) . ' days')
                    ->format('Y-m-d H:i:s');

                if (
                    !slot_is_free(
                        $conn,
                        $selectedDoctor,
                        $appointmentDate,
                        (int)$treatment['duration_minutes']
                    )
                ) {
                    throw new Exception(
                        'One of the planned sessions is no longer available. Please choose another time.'
                    );
                }

                $dates[] = $appointmentDate;
            }

            $planStmt = $conn->prepare(
                "INSERT INTO treatment_plans
                    (patient_id, doctor_id, treatment_id, status)
                 VALUES (?, ?, ?, 'active')"
            );
            $planStmt->execute([
                $pid,
                $selectedDoctor,
                $selectedTreatment
            ]);

            $planId = $conn->lastInsertId();

            $appointmentStmt = $conn->prepare(
                "INSERT INTO appointments
                    (plan_id, patient_id, doctor_id, session_number, appointment_date, status)
                 VALUES (?, ?, ?, ?, ?, 'confirmed')"
            );

            foreach ($dates as $index => $appointmentDate) {
                $appointmentStmt->execute([
                    $planId,
                    $pid,
                    $selectedDoctor,
                    $index + 1,
                    $appointmentDate
                ]);
            }

            $conn->commit();

            flash($count . ' treatment session(s) booked successfully.');
            redirect('/dental_clinic/patient/my_appointments.php');
        } catch (Throwable $exception) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $exception->getMessage();
        }
    }
}

$page_title = 'Book appointment';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">NEW BOOKING</p>
        <h1>Book an appointment</h1>
        <p class="muted">Choose a treatment, doctor and available time.</p>
    </div>
    <a class="btn secondary" href="dashboard.php">Back</a>
</div>

<?php if ($error): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="book_appointment.php" class="card booking-form">
    <div class="step">
        <span>1</span>
        <div>
            <h3>Select treatment</h3>
            <select name="treatment_id" required onchange="this.form.submit()">
                <option value="">Choose treatment</option>
                <?php foreach ($treatments as $t): ?>
                    <option
                        value="<?= (int)$t['id'] ?>"
                        <?= $selectedTreatment === (int)$t['id'] ? 'selected' : '' ?>
                    >
                        <?= e($t['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($treatment): ?>
                <p class="hint">
                    <?= e($treatment['description']) ?>
                    · <?= (int)$treatment['session_count'] ?> session(s)
                    · <?= (int)$treatment['duration_minutes'] ?> minutes
                    · EGP <?= number_format((float)$treatment['price'], 2) ?>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="step">
        <span>2</span>
        <div>
            <h3>Select doctor</h3>
            <select name="doctor_id" required onchange="this.form.submit()">
                <option value="">Choose doctor</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option
                        value="<?= (int)$doctor['id'] ?>"
                        <?= $selectedDoctor === (int)$doctor['id'] ? 'selected' : '' ?>
                    >
                        Dr. <?= e($doctor['name']) ?>
                        — <?= e($doctor['specialization']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="step">
        <span>3</span>
        <div>
            <h3>Choose date and time</h3>
            <input
                type="date"
                name="date"
                min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                value="<?= e($date) ?>"
                required
                onchange="this.form.submit()"
            >

            <?php if ($selectedDoctor && $treatment): ?>
                <div class="slots">
                    <?php if ($slots): ?>
                        <?php foreach ($slots as $slot): ?>
                            <label class="slot">
                                <input
                                    type="radio"
                                    name="time"
                                    value="<?= e($slot) ?>"
                                    required
                                >
                                <span><?= e($slot) ?></span>
                            </label>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="muted">
                            No available slots on this date. Try another date.
                        </p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="hint">
                    Select a treatment and doctor to see available times.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <p class="policy">
        Your remaining treatment sessions will be scheduled automatically
        at the same time, using the treatment interval. All planned sessions
        must be available.
    </p>

    <button class="btn" type="submit" name="book" value="1">
        Confirm booking
    </button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
