<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['receptionist', 'admin']);


/* =========================================================
   DEFAULT DASHBOARD VALUES
========================================================= */

$today = [
    'total'     => 0,
    'waiting'   => 0,
    'serving'   => 0,
    'completed' => 0
];

$patients = [];

$appointmentCount = 0;


/* =========================================================
   TODAY'S QUEUE SUMMARY
========================================================= */

try {

    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(
                CASE
                    WHEN status = 'waiting'
                    THEN 1
                    ELSE 0
                END
            ) AS waiting,
            SUM(
                CASE
                    WHEN status = 'serving'
                    THEN 1
                    ELSE 0
                END
            ) AS serving,
            SUM(
                CASE
                    WHEN status = 'completed'
                    THEN 1
                    ELSE 0
                END
            ) AS completed
         FROM queue_tickets
         WHERE queue_date = CURDATE()"
    );

    if ($stmt) {

        $stmt->execute();

        $result = $stmt->get_result();

        $row = $result->fetch_assoc();

        if ($row) {

            $today['total'] =
                (int) ($row['total'] ?? 0);

            $today['waiting'] =
                (int) ($row['waiting'] ?? 0);

            $today['serving'] =
                (int) ($row['serving'] ?? 0);

            $today['completed'] =
                (int) ($row['completed'] ?? 0);
        }

        $stmt->close();
    }

} catch (Throwable $e) {

    /*
     * Keep dashboard usable even if the queue
     * summary cannot be retrieved.
     */
}


/* =========================================================
   RECENT PATIENTS
========================================================= */

/*
 * IMPORTANT:
 *
 * The patients table does NOT have a status column.
 *
 * Existing columns include:
 *
 * id
 * full_name
 * id_number
 * phone
 * created_at
 *
 * Therefore we deliberately DO NOT use:
 *
 * WHERE status = 'active'
 */

try {

    $stmt = db()->prepare(
        "SELECT
            id,
            full_name,
            id_number,
            phone,
            created_at
         FROM patients
         ORDER BY created_at DESC
         LIMIT 12"
    );

    if ($stmt) {

        $stmt->execute();

        $result = $stmt->get_result();

        $patients =
            $result->fetch_all(
                MYSQLI_ASSOC
            );

        $stmt->close();
    }

} catch (Throwable $e) {

    $patients = [];
}


/* =========================================================
   TODAY'S APPOINTMENTS
========================================================= */

try {

    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total
         FROM appointments
         WHERE appointment_date = CURDATE()
         AND status <> 'cancelled'"
    );

    if ($stmt) {

        $stmt->execute();

        $result = $stmt->get_result();

        $row = $result->fetch_assoc();

        $appointmentCount =
            (int) ($row['total'] ?? 0);

        $stmt->close();
    }

} catch (Throwable $e) {

    $appointmentCount = 0;
}


/* =========================================================
   PAGE HEADER
========================================================= */

page_header('Reception Desk');

?>


<!-- =======================================================
     RECEPTION DASHBOARD
======================================================= -->

<section class="reception-dashboard">


    <!-- ===================================================
         HEADER
    ==================================================== -->

    <div class="section-head">

        <div>

            <div class="eyebrow">
                FRONT DESK
            </div>

            <h1>
                Reception Desk
            </h1>

            <p>
                Manage patient registration, appointments,
                check-in and digital queue flow from one
                workspace.
            </p>

        </div>


        <span class="pill">

            <span class="status-dot"></span>

            Front desk ·
            <?= e(date('d M Y')) ?>

        </span>

    </div>



    <!-- ===================================================
         OVERVIEW
    ==================================================== -->

    <div class="card">

        <div class="card-header">

            <div>

                <div class="eyebrow">
                    TODAY'S OPERATIONS
                </div>

                <h2>
                    Patient access overview
                </h2>

                <p>
                    Monitor patient movement and manage
                    front-desk activities digitally.
                </p>

            </div>


            <div class="metric-icon">
                🏥
            </div>

        </div>


        <div class="grid">

            <div>

                <div class="metric-label">
                    Total queue visits
                </div>

                <div class="metric-value">
                    <?= (int) $today['total'] ?>
                </div>

            </div>


            <div>

                <div class="metric-label">
                    Waiting
                </div>

                <div class="metric-value">
                    <?= (int) $today['waiting'] ?>
                </div>

            </div>


            <div>

                <div class="metric-label">
                    Serving
                </div>

                <div class="metric-value">
                    <?= (int) $today['serving'] ?>
                </div>

            </div>


            <div>

                <div class="metric-label">
                    Completed
                </div>

                <div class="metric-value">
                    <?= (int) $today['completed'] ?>
                </div>

            </div>

        </div>

    </div>



    <!-- ===================================================
         QUICK ACTION CARDS
    ==================================================== -->

    <div class="section-head">

        <div>

            <div class="eyebrow">
                QUICK ACTIONS
            </div>

            <h2>
                Reception services
            </h2>

            <p>
                Select an action to continue.
            </p>

        </div>

    </div>


    <div class="dashboard-grid">


        <!-- APPOINTMENTS -->

        <a
            href="<?= e(
                app_url(
                    'reception/appointments.php'
                )
            ) ?>"
            class="metric-card clickable"

            data-modal-title="Today's appointments"

            data-modal-body="
                <div class='modal-kpis'>

                    <div class='modal-kpi'>
                        <span>Scheduled today</span>
                        <b><?= $appointmentCount ?></b>
                    </div>

                </div>

                <p>
                    Review today's scheduled patients
                    and check them into the facility.
                </p>

                <p>
                    Verify appointment information
                    before directing the patient to
                    the correct service.
                </p>
            "

            data-modal-action="Open appointments"
        >

            <span class="card-arrow">
                ↗
            </span>


            <div class="metric-top">

                <div>

                    <div class="metric-label">
                        Today's Appointments
                    </div>

                    <div class="metric-value">
                        <?= $appointmentCount ?>
                    </div>

                </div>


                <div class="metric-icon">
                    📅
                </div>

            </div>


            <div class="metric-help">
                Check in scheduled patients.
            </div>

        </a>



        <!-- REGISTER PATIENT -->

        <a
            href="<?= e(
                app_url(
                    'patient/register.php'
                )
            ) ?>"
            class="metric-card clickable"

            data-modal-title="Register patient"

            data-modal-body="
                <p>
                    Create a new patient profile.
                </p>

                <p>
                    Capture the required patient details
                    and prepare the patient for digital
                    queue access.
                </p>
            "

            data-modal-action="Register patient"
        >

            <span class="card-arrow">
                ↗
            </span>


            <div class="metric-top">

                <div>

                    <div class="metric-label">
                        Register Patient
                    </div>

                    <div class="metric-value">
                        +
                    </div>

                </div>


                <div class="metric-icon">
                    👤
                </div>

            </div>


            <div class="metric-help">
                Create a new patient profile.
            </div>

        </a>



        <!-- QUEUE DISPLAY -->

        <a
            href="<?= e(
                app_url(
                    'display/queue_board.php'
                )
            ) ?>"
            class="metric-card clickable"

            data-modal-title="Queue display"

            data-modal-body="
                <p>
                    Open the anonymous public queue
                    display for the waiting area.
                </p>

                <p>
                    Patients can monitor called ticket
                    numbers without repeatedly approaching
                    reception.
                </p>
            "

            data-modal-action="Open display"
        >

            <span class="card-arrow">
                ↗
            </span>


            <div class="metric-top">

                <div>

                    <div class="metric-label">
                        Queue Display
                    </div>

                    <div class="metric-value">
                        TV
                    </div>

                </div>


                <div class="metric-icon">
                    📺
                </div>

            </div>


            <div class="metric-help">
                Show called tickets.
            </div>

        </a>



        <!-- PATIENT SEARCH -->

        <a
            href="<?= e(
                app_url(
                    'reception/patient_search.php'
                )
            ) ?>"
            class="metric-card clickable"

            data-modal-title="Patient search"

            data-modal-body="
                <p>
                    Search existing patient records
                    before creating a new registration.
                </p>

                <p>
                    This helps reception prevent duplicate
                    patient records.
                </p>
            "

            data-modal-action="Search patients"
        >

            <span class="card-arrow">
                ↗
            </span>


            <div class="metric-top">

                <div>

                    <div class="metric-label">
                        Patient Search
                    </div>

                    <div class="metric-value">
                        ⌕
                    </div>

                </div>


                <div class="metric-icon">
                    🔎
                </div>

            </div>


            <div class="metric-help">
                Find patient records quickly.
            </div>

        </a>

    </div>



    <!-- ===================================================
         QUEUE STATUS
    ==================================================== -->

    <div class="section-head">

        <div>

            <div class="eyebrow">
                LIVE QUEUE
            </div>

            <h2>
                Queue status
            </h2>

            <p>
                Current patient flow for today.
            </p>

        </div>

    </div>


    <div class="stats">


        <!-- WAITING -->

        <div
            class="stat clickable"

            data-modal-title="Patients waiting"

            data-modal-body="
                <div class='modal-kpis'>

                    <div class='modal-kpi'>
                        <span>Waiting</span>
                        <b><?= (int) $today['waiting'] ?></b>
                    </div>

                </div>

                <p>
                    Patients currently waiting for
                    service.
                </p>
            "
        >

            <span>
                Waiting
            </span>

            <b>
                <?= (int) $today['waiting'] ?>
            </b>

            <small>
                Open queue
            </small>

        </div>



        <!-- SERVING -->

        <div
            class="stat clickable"

            data-modal-title="Patients serving"

            data-modal-body="
                <div class='modal-kpis'>

                    <div class='modal-kpi'>
                        <span>Serving</span>
                        <b><?= (int) $today['serving'] ?></b>
                    </div>

                </div>

                <p>
                    Patients currently being served.
                </p>
            "
        >

            <span>
                Serving
            </span>

            <b>
                <?= (int) $today['serving'] ?>
            </b>

            <small>
                In service
            </small>

        </div>



        <!-- COMPLETED -->

        <div
            class="stat clickable"

            data-modal-title="Completed today"

            data-modal-body="
                <div class='modal-kpis'>

                    <div class='modal-kpi'>
                        <span>Completed</span>
                        <b><?= (int) $today['completed'] ?></b>
                    </div>

                </div>

                <p>
                    Queue tickets completed today.
                </p>
            "
        >

            <span>
                Completed
            </span>

            <b>
                <?= (int) $today['completed'] ?>
            </b>

            <small>
                Finished visits
            </small>

        </div>

    </div>



    <!-- ===================================================
         RECENT PATIENTS
    ==================================================== -->

    <div class="section-head">

        <div>

            <div class="eyebrow">
                PATIENT ACCESS
            </div>

            <h2>
                Recent patients
            </h2>

            <p>
                Quickly check in recently registered
                patients.
            </p>

        </div>


        <a
            href="<?= e(
                app_url(
                    'reception/patient_search.php'
                )
            ) ?>"
            class="button secondary"
        >
            Search patients
        </a>

    </div>


    <?php if (!empty($patients)): ?>


        <div class="patient-list">

            <?php foreach ($patients as $patient): ?>

                <?php

                $fullName =
                    $patient['full_name'] ?? 'Patient';

                $initial =
                    strtoupper(
                        substr(
                            trim($fullName),
                            0,
                            1
                        )
                    );

                ?>


                <div class="card row-between">


                    <div class="patient-row-main">

                        <div class="patient-avatar">

                            <?= e($initial) ?>

                        </div>


                        <div>

                            <strong>
                                <?= e($fullName) ?>
                            </strong>


                            <div class="patient-meta">

                                <?php if (
                                    !empty(
                                        $patient['phone']
                                    )
                                ): ?>

                                    <span>
                                        📞
                                        <?= e(
                                            $patient['phone']
                                        ) ?>
                                    </span>

                                <?php endif; ?>


                                <?php if (
                                    !empty(
                                        $patient['id_number']
                                    )
                                ): ?>

                                    <span>
                                        ID:
                                        <?= e(
                                            $patient['id_number']
                                        ) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>


                    <form
                        method="post"
                        action="<?= e(
                            app_url(
                                'reception/check_in.php'
                            )
                        ) ?>"
                        class="inline"
                    >

                        <?= csrf_field() ?>


                        <input
                            type="hidden"
                            name="patient_id"
                            value="<?= (int) $patient['id'] ?>"
                        >


                        <button
                            type="submit"
                            class="button"
                        >
                            Check in
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </div>


    <?php else: ?>


        <div class="card empty-state">

            <div class="empty-state-icon">
                👥
            </div>


            <h3>
                No patient records yet
            </h3>


            <p>
                Register a patient to begin using
                digital check-in.
            </p>


            <a
                href="<?= e(
                    app_url(
                        'patient/register.php'
                    )
                ) ?>"
                class="button"
            >
                Register patient
            </a>

        </div>


    <?php endif; ?>



    <!-- ===================================================
         WORKFLOW
    ==================================================== -->

    <div class="card">

        <div class="card-header">

            <div>

                <div class="eyebrow">
                    RECEPTION WORKFLOW
                </div>

                <h2>
                    Patient access workflow
                </h2>

            </div>

        </div>


        <div class="grid">


            <div class="card">

                <div class="metric-icon">
                    1
                </div>

                <h3>
                    Identify
                </h3>

                <p>
                    Search for an existing patient before
                    registering a new record.
                </p>

            </div>


            <div class="card">

                <div class="metric-icon">
                    2
                </div>

                <h3>
                    Check in
                </h3>

                <p>
                    Confirm the patient's arrival and
                    service requirement.
                </p>

            </div>


            <div class="card">

                <div class="metric-icon">
                    3
                </div>

                <h3>
                    Queue
                </h3>

                <p>
                    Place the patient into the appropriate
                    digital service queue.
                </p>

            </div>


            <div class="card">

                <div class="metric-icon">
                    4
                </div>

                <h3>
                    Monitor
                </h3>

                <p>
                    Monitor queue movement while patients
                    wait for service.
                </p>

            </div>

        </div>

    </div>

</section>


<?php

page_footer();

?>