<?php
function update_user_preference($pdo, $user_id, $key, $value) {
    try {
        $stmt = $pdo->prepare("INSERT INTO user_preferences (user_id, preference_key, preference_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE preference_value = VALUES(preference_value)");
        $stmt->execute([$user_id, $key, $value]);
        setcookie("preferred_$key", $value, time() + (86400 * 30), "/", "", false, true); // 30 дней, httponly
        return true;
    } catch (PDOException $e) {
        error_log("Ошибка обновления предпочтения: " . $e->getMessage());
        return false;
    }
}
?>