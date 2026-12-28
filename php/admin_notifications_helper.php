<?php

function create_admin_notifications(mysqli $connection, $notificationType, $relatedId, $message)
{
    $statement = mysqli_prepare(
        $connection,
        "INSERT INTO admin_notifications
            (admin_id, message, notification_type, related_id)
         SELECT user_id, ?, ?, ?
         FROM users
         WHERE role = 'admin' AND account_status = 'active'
         ON DUPLICATE KEY UPDATE notification_id = admin_notifications.notification_id"
    );
    if (!$statement) {
        throw new mysqli_sql_exception(mysqli_error($connection));
    }

    mysqli_stmt_bind_param($statement, "ssi", $message, $notificationType, $relatedId);
    $executed = mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
    if (!$executed) {
        throw new mysqli_sql_exception(mysqli_error($connection));
    }
}
