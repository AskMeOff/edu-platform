<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Не авторизован']);
    exit;
}

$id_user = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? 'get';

try {
    global $pdo;

    switch ($action) {
        case 'get':
            $stmt = $pdo->prepare("SELECT * FROM user_profiles WHERE id_user = ?");
            $stmt->execute([$id_user]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $profile ?: null]);
            break;

        case 'save':
            $data = json_decode(file_get_contents('php://input'), true);
            $citizenship = trim((string)($data['citizenship'] ?? ''));
            $isForeign = ($citizenship !== '' && mb_strtolower($citizenship, 'UTF-8') !== 'беларусь') ? 1 : 0;
            $sql = "INSERT INTO user_profiles 
                    (id_user, full_name, citizenship, passport_number, diploma_number, diploma_date, is_foreign)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    full_name = VALUES(full_name),
                    citizenship = VALUES(citizenship),
                    passport_number = VALUES(passport_number),
                    diploma_number = VALUES(diploma_number),
                    diploma_date = VALUES(diploma_date),
                    is_foreign = VALUES(is_foreign)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $id_user,
                $data['full_name'] ?? null,
                $citizenship !== '' ? $citizenship : null,
                $data['passport_number'] ?? null,
                $data['diploma_number'] ?? null,
                !empty($data['diploma_date']) ? $data['diploma_date'] : null,
                $isForeign
            ]);
            echo json_encode(['success' => true, 'message' => 'Данные сохранены']);
            break;

        case 'change_password':
            $data = json_decode(file_get_contents('php://input'), true);
            $currentPassword = $data['current_password'] ?? '';
            $newPassword = $data['new_password'] ?? '';

            if (strlen($newPassword) < 6) {
                throw new Exception('Пароль должен содержать минимум 6 символов');
            }

            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$id_user]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                throw new Exception('Неверный текущий пароль');
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $id_user]);

            echo json_encode(['success' => true, 'message' => 'Пароль изменён']);
            break;

        case 'upload':
            $type = $_POST['type'] ?? '';
            $field_map = [
                'request' => 'request_file',
                'application_study' => 'application_study_file',
                'passport_translation' => 'passport_translation_file',
                'certificate_application' => 'certificate_application_file',
                'contract' => 'contract_file'
            ];
            if (!isset($field_map[$type])) {
                throw new Exception('Недопустимый тип файла');
            }
            if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Ошибка загрузки файла');
            }

            $file = $_FILES['file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            if (!in_array($ext, $allowed_ext)) {
                throw new Exception('Допустимы только файлы PDF, JPG, PNG, WORD');
            }

            $upload_dir = __DIR__ . "/../uploads/id_user_{$id_user}/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $filename = $type . '_' . time() . '.' . $ext;
            $filepath = $upload_dir . $filename;

            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                throw new Exception('Не удалось сохранить файл');
            }

            $relative_path = "/uploads/id_user_{$id_user}/{$filename}";
            $field = $field_map[$type];

            $stmt = $pdo->prepare("SELECT {$field} FROM user_profiles WHERE id_user = ?");
            $stmt->execute([$id_user]);
            $old_path = $stmt->fetchColumn();

            if ($old_path) {
                $normalized_old = '/' . ltrim(str_replace('/../../', '/', $old_path), '/');
                $old_full_path = __DIR__ . '/..' . $normalized_old;
                if (file_exists($old_full_path)) {
                    unlink($old_full_path);
                }
            }

            $sql = "INSERT INTO user_profiles (id_user, {$field}) VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE {$field} = VALUES({$field})";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_user, $relative_path]);

            echo json_encode([
                'success' => true,
                'message' => 'Файл загружен',
                'path' => $relative_path
            ]);
            break;

        case 'delete_file':
            $type = $_POST['type'] ?? '';
            $field_map = [
                'request' => 'request_file',
                'application_study' => 'application_study_file',
                'passport_translation' => 'passport_translation_file',
                'certificate_application' => 'certificate_application_file',
                'contract' => 'contract_file'
            ];
            if (!isset($field_map[$type])) {
                throw new Exception('Недопустимый тип файла');
            }

            $field = $field_map[$type];

            $stmt = $pdo->prepare("SELECT {$field} FROM user_profiles WHERE id_user = ?");
            $stmt->execute([$id_user]);
            $file_path = $stmt->fetchColumn();

            if ($file_path) {
                $normalized_path = '/' . ltrim(str_replace('/../../', '/', $file_path), '/');
                $full_path = __DIR__ . '/..' . $normalized_path;
                if (file_exists($full_path)) {
                    unlink($full_path);
                }
                $stmt = $pdo->prepare("UPDATE user_profiles SET {$field} = NULL WHERE id_user = ?");
                $stmt->execute([$id_user]);
            }
            echo json_encode(['success' => true, 'message' => 'Файл удалён']);
            break;

        default:
            throw new Exception('Неизвестное действие');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}