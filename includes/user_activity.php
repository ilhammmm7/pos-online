<?php
function updateUserActivity($db, $user_id, $activity_type, $description = '') {
    try {
        $query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $user_id,
            $activity_type,
            $description,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
        return true;
    } catch (Exception $e) {
        error_log("Error logging user activity: " . $e->getMessage());
        return false;
    }
}

function getUserLastActivity($db, $user_id) {
    $query = "SELECT * FROM user_activities 
              WHERE user_id = ? 
              ORDER BY created_at DESC 
              LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
