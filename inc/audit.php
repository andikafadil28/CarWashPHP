<?php

function audit_log(mysqli $conn, string $action, string $entityType, string $entityId, ?array $oldData = null, ?array $newData = null): void
{
    $actorId = isset($_SESSION['id_kantin']) ? (int) $_SESSION['id_kantin'] : null;
    $oldJson = $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $newJson = $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stmt = mysqli_prepare($conn, "INSERT INTO tb_audit_log (actor_id, action, entity_type, entity_id, old_data, new_data) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($stmt, 'isssss', $actorId, $action, $entityType, $entityId, $oldJson, $newJson);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
}
