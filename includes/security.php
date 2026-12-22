<?php
// Only the loopback-bound tunnel deployment opts into Cloudflare forwarding.
function clientAddress(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $cf = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
    if (getenv('BLOOD_TUNNEL') === '1' && filter_var($cf, FILTER_VALIDATE_IP)) {
        return $cf;
    }
    return $ip;
}

// Fixed time windows, shared across Apache workers. No addresses in filenames.
function allowRequest(string $scope, int $limit, int $seconds): bool
{
    $dir = sys_get_temp_dir() . '/blood-limits';
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) return false;
    $bucket = substr(hash('sha256', $scope . ':' . clientAddress()), 0, 4);
    $file = fopen($dir . '/' . $scope . '-' . $bucket, 'c+');
    if (!$file || !flock($file, LOCK_EX)) return false;
    try {
        $now = time();
        [$until, $count] = json_decode(stream_get_contents($file), true) ?: [0, 0];
        if ($until <= $now) [$until, $count] = [$now + $seconds, 0];
        if ($count >= $limit) {
            header('Retry-After: ' . ($until - $now));
            return false;
        }
        rewind($file);
        ftruncate($file, 0);
        return fwrite($file, json_encode([$until, $count + 1])) !== false;
    } finally {
        fclose($file);
    }
}

function requireCsrf(): void
{
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Fadlan cusboonaysii bogga oo mar kale isku day.');
    }
}

function approvedHospital(): ?array
{
    global $conn;
    if (empty($_SESSION['hospital_id'])) return null;
    if (($_SESSION['login_time'] ?? 0) + SESSION_TIMEOUT > time()) {
        $stmt = $conn->prepare("SELECT id,name,phone FROM hospitals WHERE id=? AND status='Approved'");
        $stmt->bind_param('i', $_SESSION['hospital_id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return $row;
    }
    unset($_SESSION['hospital_id']);
    return null;
}
