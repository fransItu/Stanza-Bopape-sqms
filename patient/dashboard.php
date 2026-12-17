<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['patient']);


/*
|--------------------------------------------------------------------------
| CURRENT USER
|--------------------------------------------------------------------------
*/

$user = current_user();

$userId = (int) ($user['id'] ?? 0);


/*
|--------------------------------------------------------------------------
| FIND PATIENT
|--------------------------------------------------------------------------
|
| Correct relationship:
|
| users.patient_id -> patients.id
|
*/

$patientId = patient_id_for_user($userId);

$patient = null;
$currentTicket = null;

$appointmentsCount = 0;
$notificationsCount = 0;


/*
|--------------------------------------------------------------------------
| LOAD PATIENT
|--------------------------------------------------------------------------
*/

if ($patientId > 0) {

    $stmt = db()->prepare(
        "SELECT
            id,
            full_name,
            id_number,
            phone
         FROM patients
         WHERE id = ?
         LIMIT 1"
    );

    if ($stmt) {

        $stmt->bind_param(
            "i",
            $patientId
        );

        $stmt->execute();

        $result = $stmt->get_result();

        $patient = $result->fetch_assoc();

        $stmt->close();
    }
}


/*
|--------------------------------------------------------------------------
| LOAD CURRENT QUEUE
|--------------------------------------------------------------------------
*/

if ($patientId > 0) {

    $stmt = db()->prepare(
        "SELECT
            q.id,
            q.ticket_number,
            q.status,
            q.queue_date,
            s.name AS service_name
         FROM queue_tickets q
         INNER JOIN services s
            ON s.id = q.service_id
         WHERE q.patient_id = ?
           AND q.queue_date = CURDATE()
           AND q.status IN (
                'waiting',
                'called',
                'serving'
           )
         ORDER BY q.id DESC
         LIMIT 1"
    );

    if ($stmt) {

        $stmt->bind_param(
            "i",
            $patientId
        );

        $stmt->execute();

        $result = $stmt->get_result();

        $currentTicket = $result->fetch_assoc();

        $stmt->close();
    }
}


/*
|--------------------------------------------------------------------------
| APPOINTMENT COUNT
|--------------------------------------------------------------------------
|
| This query is optional. If your appointments table has
| a different structure, the dashboard will continue to work.
|
*/

if ($patientId > 0) {

    try {

        $stmt = db()->prepare(
            "SELECT COUNT(*) AS total
             FROM appointments
             WHERE patient_id = ?
             AND appointment_date >= CURDATE()
             AND status <> 'cancelled'"
        );

        if ($stmt) {

            $stmt->bind_param(
                "i",
                $patientId
            );

            $stmt->execute();

            $result = $stmt->get_result();

            $row = $result->fetch_assoc();

            $appointmentsCount =
                (int) ($row['total'] ?? 0);

            $stmt->close();
        }

    } catch (Throwable $exception) {

        $appointmentsCount = 0;
    }
}


/*
|--------------------------------------------------------------------------
| NOTIFICATION COUNT
|--------------------------------------------------------------------------
*/

if ($patientId > 0) {

    try {

        $stmt = db()->prepare(
            "SELECT COUNT(*) AS total
             FROM notifications
             WHERE patient_id = ?
             AND is_read = 0"
        );

        if ($stmt) {

            $stmt->bind_param(
                "i",
                $patientId
            );

            $stmt->execute();

            $result = $stmt->get_result();

            $row = $result->fetch_assoc();

            $notificationsCount =
                (int) ($row['total'] ?? 0);

            $stmt->close();
        }

    } catch (Throwable $exception) {

        $notificationsCount = 0;
    }
}


/*
|--------------------------------------------------------------------------
| PATIENT DISPLAY NAME
|--------------------------------------------------------------------------
*/

$patientName =
    $patient['full_name'] ??
    $user['full_name'] ??
    'Patient';


$nameParts = preg_split(
    '/\s+/',
    trim($patientName)
);

$firstName =
    $nameParts[0] ??
    'Patient';


/*
|--------------------------------------------------------------------------
| QUEUE DISPLAY DATA
|--------------------------------------------------------------------------
*/

$ticketNumber =
    $currentTicket['ticket_number'] ??
    null;

$ticketStatus =
    $currentTicket['status'] ??
    null;

$serviceName =
    $currentTicket['service_name'] ??
    null;


/*
|--------------------------------------------------------------------------
| PAGE HEADER
|--------------------------------------------------------------------------
*/

page_header('Patient Portal');

?>

<!-- =========================================================
     PATIENT DASHBOARD
========================================================= -->

<section class="patient-dashboard">


    <!-- =====================================================
         WELCOME HEADER
    ====================================================== -->

    <div class="section-head">

        <div>

            <div class="eyebrow">
                PATIENT PORTAL
            </div>

            <h1>
                Welcome, <?= e($firstName) ?>
            </h1>

            <p>
                Manage your appointments, track your queue
                and follow your care journey digitally.
            </p>

        </div>


        <span class="pill">
            <span class="status-dot"></span>
            Patient access
        </span>

    </div>



    <!-- =====================================================
         PATIENT PROFILE
    ====================================================== -->

    <div class="card patient-welcome-card">

        <div class="patient-profile">

            <div class="patient-avatar">
                <?= e(
                    strtoupper(
                        substr(
                            $firstName,
                            0,
                            1
                        )
                    )
                ) ?>
            </div>


            <div>

                <div class="metric-label">
                    Registered patient
                </div>

                <h2>
                    <?= e($patientName) ?>
                </h2>

                <p>
                    Your digital clinic services are available
                    from this portal.
                </p>

            </div>

        </div>


        <div class="patient-profile-status">

            <span class="status-dot"></span>

            Account active

        </div>

    </div>



    <!-- =====================================================
         CURRENT QUEUE
    ====================================================== -->

    <?php if ($currentTicket): ?>

        <div class="card current-queue-card">

            <div class="card-header">

                <div>

                    <div class="eyebrow">
                        TODAY'S VISIT
                    </div>

                    <h2>
                        Current queue
                    </h2>

                </div>


                <span class="pill">

                    <?= e(
                        ucfirst(
                            $ticketStatus
                        )
                    ) ?>

                </span>

            </div>


            <div class="current-queue-layout">


                <div class="large-ticket">

                    <span>
                        Queue number
                    </span>

                    <strong>
                        <?= e($ticketNumber) ?>
                    </strong>

                </div>


                <div class="queue-details">

                    <div class="queue-detail">

                        <span>
                            Service
                        </span>

                        <strong>
                            <?= e($serviceName) ?>
                        </strong>

                    </div>


                    <div class="queue-detail">

                        <span>
                            Status
                        </span>

                        <strong>
                            <?= e(
                                ucfirst(
                                    $ticketStatus
                                )
                            ) ?>
                        </strong>

                    </div>

                </div>

            </div>


            <div class="card-actions">

                <a
                    href="<?= e(
                        app_url(
                            'patient/my_queue.php'
                        )
                    ) ?>"
                    class="button"
                >
                    Track my queue
                </a>


                <a
                    href="<?= e(
                        app_url(
                            'display/queue_board.php'
                        )
                    ) ?>"
                    class="button secondary"
                >
                    Queue board
                </a>

            </div>

        </div>

    <?php else: ?>

        <div class="card queue-empty-card">

            <div class="empty-state-icon">
                🎫
            </div>


            <div>

                <div class="eyebrow">
                    TODAY'S VISIT
                </div>

                <h2>
                    No active queue ticket
                </h2>

                <p>
                    You are not currently waiting for a
                    service today.
                </p>

            </div>


            <div class="card-actions">

                <a
                    href="<?= e(
                        app_url(
                            'patient/join_queue.php'
                        )
                    ) ?>"
                    class="button"
                >
                    Join a queue
                </a>


                <a
                    href="<?= e(
                        app_url(
                            'patient/appointments.php'
                        )
                    ) ?>"
                    class="button secondary"
                >
                    Appointments
                </a>

            </div>

        </div>

    <?php endif; ?>



    <!-- =====================================================
         DASHBOARD CARDS
    ====================================================== -->

    <div class="dashboard-grid">


        <!-- APPOINTMENTS -->

        <a
            href="<?= e(
                app_url(
                    'patient/appointments.php'
                )
            ) ?>"
            class="metric-card clickable"
            data-modal-title="Appointments"
            data-modal-body="
                <div class='modal-kpis'>
                    <div class='modal-kpi'>
                        <span>Upcoming</span>
                        <b><?= $appointmentsCount ?></b>
                    </div>
                </div>

                <p>
                    Book an appointment, review your
                    upcoming appointments and manage
                    your scheduled visits.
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
                        Appointments
                    </div>

                    <div class="metric-value">
                        <?= $appointmentsCount ?>
                    </div>

                </div>


                <div class="metric-icon">
                    📅
                </div>

            </div>


            <div class="metric-help">
                Book and manage clinic appointments.
            </div>

        </a>



        <!-- NOTIFICATIONS -->

        <a
            href="<?= e(
                app_url(
                    'patient/notifications.php'
                )
            ) ?>"
            class="metric-card clickable"
            data-modal-title="Notifications"
            data-modal-body="
                <div class='modal-kpis'>
                    <div class='modal-kpi'>
                        <span>Unread</span>
                        <b><?= $notificationsCount ?></b>
                    </div>
                </div>

                <p>
                    View queue updates, appointment
                    information and other patient
                    notifications.
                </p>
            "
            data-modal-action="View notifications"
        >

            <span class="card-arrow">
                ↗
            </span>


            <div class="metric-top">

                <div>

                    <div class="metric-label">
                        Notifications
                    </div>

                    <div class="metric-value">
                        <?= $notificationsCount ?>
                    </div>

                </div>


                <div class="metric-icon">
                    🔔
                </div>

            </div>


            <div class="metric-help">
                View important patient updates.
            </div>

        </a>



        <!-- MY QUEUE -->

        <a
            href="<?= e(
                app_url(
                    'patient/my_queue.php'
                )
            ) ?>"
            class="metric-card clickable"
            data-modal-title="My Queue"
            data-modal-body="
                <?php if ($currentTicket): ?>

                    <div class='modal-kpis'>

                        <div class='modal-kpi'>
                            <span>Ticket</span>
                            <b>
                                <?= e($ticketNumber) ?>
                            </b>
                        </div>

                        <div class='modal-kpi'>
                            <span>Status</span>
                            <b>
                                <?= e(
                                    ucfirst(
                                        $ticketStatus
                                    )
                                ) ?>
                            </b>
                        </div>

                    </div>

                    <p>
                        Service:
                        <strong>
                            <?= e($serviceName) ?>
                        </strong>
                    </p>

                <?php else: ?>

                    <p>
                        You do not currently have an
                        active queue ticket.
                    </p>

                    <p>
                        Join a queue when you arrive
                        at the clinic.
                    </p>

                <?php endif; ?>
            "
            data-modal-action="Track queue"
        >

            <span class="card-arrow">
                ↗
            </span>


            <div class="metric-top">

                <div>

                    <div class="metric-label">
                        My Queue
                    </div>

                    <div class="metric-value">

                        <?php if ($currentTicket): ?>

                            <?= e($ticketNumber) ?>

                        <?php else: ?>

                            —

                        <?php endif; ?>

                    </div>

                </div>


                <div class="metric-icon">
                    🎫
                </div>

            </div>


            <div class="metric-help">
                Track your current queue status.
            </div>

        </a>



        <!-- PUBLIC QUEUE BOARD -->

        <a
            href="<?= e(
                app_url(
                    'display/queue_board.php'
                )
            ) ?>"
            class="metric-card clickable"
            data-modal-title="Public Queue Board"
            data-modal-body="
                <p>
                    View currently called queue tickets
                    on the public display.
                </p>

                <p>
                    This allows patients to monitor
                    queue movement without repeatedly
                    approaching reception.
                </p>
            "
            data-modal-action="Open queue board"
        >

            <span class="card-arrow">
                ↗
            </span>


            <div class="metric-top">

                <div>

                    <div class="metric-label">
                        Queue Board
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
                See currently called tickets.
            </div>

        </a>

    </div>



    <!-- =====================================================
         QUICK ACTIONS
    ====================================================== -->

    <div class="card">

        <div class="card-header">

            <div>

                <div class="eyebrow">
                    QUICK ACTIONS
                </div>

                <h2>
                    Manage your visit
                </h2>

            </div>

        </div>


        <div class="quick-actions">


            <a
                href="<?= e(
                    app_url(
                        'patient/appointments.php'
                    )
                ) ?>"
                class="action"
            >

                <span class="action-icon">
                    📅
                </span>

                <div>

                    <b>
                        Appointments
                    </b>

                    <span>
                        Book or manage appointments
                    </span>

                </div>

            </a>


            <a
                href="<?= e(
                    app_url(
                        'patient/join_queue.php'
                    )
                ) ?>"
                class="action"
            >

                <span class="action-icon">
                    🎫
                </span>

                <div>

                    <b>
                        Join Queue
                    </b>

                    <span>
                        Join an available service
                    </span>

                </div>

            </a>


            <a
                href="<?= e(
                    app_url(
                        'patient/my_queue.php'
                    )
                ) ?>"
                class="action"
            >

                <span class="action-icon">
                    ⏱️
                </span>

                <div>

                    <b>
                        Track Queue
                    </b>

                    <span>
                        Follow your current visit
                    </span>

                </div>

            </a>


            <a
                href="<?= e(
                    app_url(
                        'patient/notifications.php'
                    )
                ) ?>"
                class="action"
            >

                <span class="action-icon">
                    🔔
                </span>

                <div>

                    <b>
                        Notifications
                    </b>

                    <span>
                        View patient updates
                    </span>

                </div>

            </a>

        </div>

    </div>



    <!-- =====================================================
         CARE JOURNEY
    ====================================================== -->

    <div class="card">

        <div class="card-header">

            <div>

                <div class="eyebrow">
                    CARE JOURNEY
                </div>

                <h2>
                    Patient-first care flow
                </h2>

            </div>

        </div>


        <div class="grid">


            <div class="card">

                <div class="metric-icon">
                    1
                </div>

                <h3>
                    Plan
                </h3>

                <p>
                    Book an appointment where
                    appointment slots are available.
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
                    Register your arrival and join
                    the appropriate digital queue.
                </p>

            </div>


            <div class="card">

                <div class="metric-icon">
                    3
                </div>

                <h3>
                    Track
                </h3>

                <p>
                    Monitor your queue status instead
                    of standing in a physical line.
                </p>

            </div>


            <div class="card">

                <div class="metric-icon">
                    4
                </div>

                <h3>
                    Continue
                </h3>

                <p>
                    Move through additional services
                    when a referral is required.
                </p>

            </div>

        </div>

    </div>



    <!-- =====================================================
         IMPORTANT INFORMATION
    ====================================================== -->

    <div class="grid">


        <div class="card">

            <div class="metric-icon">
                🏥
            </div>

            <h3>
                Digital-first service
            </h3>

            <p>
                Use the system to monitor your visit
                and reduce unnecessary trips to the
                reception desk.
            </p>

        </div>


        <div class="card">

            <div class="metric-icon">
                🔐
            </div>

            <h3>
                Protect your information
            </h3>

            <p>
                Keep your login credentials private
                and log out when using a shared device.
            </p>

        </div>


        <div class="card emergency">

            <div class="metric-icon">
                🚨
            </div>

            <h3>
                Emergency care
            </h3>

            <p>
                This system does not replace emergency
                medical care. Seek immediate assistance
                from clinic staff for an emergency.
            </p>

        </div>

    </div>

</section>


<?php

page_footer();

?>