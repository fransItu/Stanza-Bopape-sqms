<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['receptionist', 'admin']);

/*
|--------------------------------------------------------------------------
| Only POST requests are allowed
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('reception/dashboard.php');
}

/*
|--------------------------------------------------------------------------
| CSRF protection
|--------------------------------------------------------------------------
*/
csrf_verify();

/*
|--------------------------------------------------------------------------
| Input
|--------------------------------------------------------------------------
*/
$patientId = (int) ($_POST['patient_id'] ?? 0);
$serviceId = (int) ($_POST['service_id'] ?? 0);
$priority  = strtolower(trim((string) ($_POST['priority'] ?? 'normal')));

if (!in_array($priority, ['normal', 'urgent', 'emergency'], true)) {
    $priority = 'normal';
}

/*
|--------------------------------------------------------------------------
| Basic validation
|--------------------------------------------------------------------------
*/
if ($patientId <= 0) {
    flash('danger', 'Please select a valid patient.');
    redirect('reception/dashboard.php');
}

if ($serviceId <= 0) {
    flash('danger', 'Please select a valid service.');
    redirect('reception/dashboard.php');
}

$user = current_user();

if (!$user || empty($user['id'])) {
    flash('danger', 'Your session has expired. Please log in again.');
    redirect('auth/login.php');
}

$createdBy = (int) $user['id'];

try {

    $db = db();

    /*
    |--------------------------------------------------------------------------
    | Verify patient exists
    |--------------------------------------------------------------------------
    */
    $stmt = $db->prepare(
        "SELECT id, full_name
         FROM patients
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        throw new RuntimeException('Unable to prepare patient lookup.');
    }

    $stmt->bind_param('i', $patientId);
    $stmt->execute();

    $result = $stmt->get_result();
    $patient = $result->fetch_assoc();

    $stmt->close();

    if (!$patient) {
        throw new RuntimeException('The selected patient does not exist.');
    }

    /*
    |--------------------------------------------------------------------------
    | Verify service exists
    |--------------------------------------------------------------------------
    */
    $stmt = $db->prepare(
        "SELECT id, name
         FROM services
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        throw new RuntimeException('Unable to prepare service lookup.');
    }

    $stmt->bind_param('i', $serviceId);
    $stmt->execute();

    $result = $stmt->get_result();
    $service = $result->fetch_assoc();

    $stmt->close();

    if (!$service) {
        throw new RuntimeException('The selected service does not exist.');
    }

    /*
    |--------------------------------------------------------------------------
    | Prevent duplicate active tickets
    |--------------------------------------------------------------------------
    |
    | A patient should not accidentally receive multiple active tickets
    | for the same day.
    |
    */
    $stmt = $db->prepare(
        "SELECT id, ticket_number
         FROM queue_tickets
         WHERE patient_id = ?
           AND queue_date = CURDATE()
           AND status IN ('waiting', 'called', 'serving')
         ORDER BY id DESC
         LIMIT 1"
    );

    if (!$stmt) {
        throw new RuntimeException('Unable to check existing queue tickets.');
    }

    $stmt->bind_param('i', $patientId);
    $stmt->execute();

    $result = $stmt->get_result();
    $existingTicket = $result->fetch_assoc();

    $stmt->close();

    if ($existingTicket) {
        flash(
            'warning',
            'This patient already has an active queue ticket today: ' .
            $existingTicket['ticket_number']
        );

        redirect('reception/dashboard.php');
    }

    /*
    |--------------------------------------------------------------------------
    | Generate today's ticket number
    |--------------------------------------------------------------------------
    |
    | Format:
    | SB-YYYYMMDD-001
    |
    | Example:
    | SB-20261003-001
    |
    */
    $prefix = 'SB-' . date('Ymd') . '-';

    $stmt = $db->prepare(
        "SELECT ticket_number
         FROM queue_tickets
         WHERE queue_date = CURDATE()
           AND ticket_number LIKE CONCAT(?, '%')
         ORDER BY id DESC
         LIMIT 1"
    );

    if (!$stmt) {
        throw new RuntimeException('Unable to generate queue number.');
    }

    $stmt->bind_param('s', $prefix);
    $stmt->execute();

    $result = $stmt->get_result();
    $lastTicket = $result->fetch_assoc();

    $stmt->close();

    $nextNumber = 1;

    if ($lastTicket && !empty($lastTicket['ticket_number'])) {

        $lastTicketNumber = (string) $lastTicket['ticket_number'];

        /*
        | Extract the number after the final "-"
        */
        $parts = explode('-', $lastTicketNumber);
        $lastSequence = (int) end($parts);

        if ($lastSequence >= 1) {
            $nextNumber = $lastSequence + 1;
        }
    }

    $ticketNumber = $prefix . str_pad(
        (string) $nextNumber,
        3,
        '0',
        STR_PAD_LEFT
    );

    /*
    |--------------------------------------------------------------------------
    | Create ticket
    |--------------------------------------------------------------------------
    */
    $db->begin_transaction();

    try {

        $queueDate = date('Y-m-d');
        $checkedInAt = date('Y-m-d H:i:s');
        $status = 'waiting';

        /*
        | room_id is intentionally omitted because your schema allows NULL.
        */
        $stmt = $db->prepare(
            "INSERT INTO queue_tickets
            (
                ticket_number,
                patient_id,
                service_id,
                room_id,
                priority,
                status,
                queue_date,
                checked_in_at,
                created_by
            )
            VALUES
            (
                ?,
                ?,
                ?,
                NULL,
                ?,
                ?,
                ?,
                ?,
                ?
            )"
        );

        if (!$stmt) {
            throw new RuntimeException(
                'Unable to prepare ticket creation: ' . $db->error
            );
        }

        $stmt->bind_param(
            'siissssi',
            $ticketNumber,
            $patientId,
            $serviceId,
            $priority,
            $status,
            $queueDate,
            $checkedInAt,
            $createdBy
        );

        if (!$stmt->execute()) {
            throw new RuntimeException(
                'Unable to create ticket: ' . $stmt->error
            );
        }

        $ticketId = (int) $db->insert_id;

        $stmt->close();

        if ($ticketId <= 0) {
            throw new RuntimeException(
                'Ticket was not created because no ticket ID was returned.'
            );
        }

        $db->commit();

    } catch (Throwable $e) {

        $db->rollback();

        throw $e;
    }

    /*
    |--------------------------------------------------------------------------
    | Success message
    |--------------------------------------------------------------------------
    */
    flash(
        'success',
        "Ticket {$ticketNumber} created successfully for " .
        $patient['full_name'] .
        " — {$service['name']}."
    );

} catch (Throwable $e) {

    /*
    |--------------------------------------------------------------------------
    | Development-friendly error
    |--------------------------------------------------------------------------
    |
    | This exposes the actual problem instead of hiding it behind
    | "Unable to create ticket."
    |
    */
    error_log(
        'SQMS Ticket Creation Error: ' .
        $e->getMessage()
    );

    flash(
        'danger',
        'Unable to create ticket: ' . $e->getMessage()
    );
}

redirect('reception/dashboard.php');