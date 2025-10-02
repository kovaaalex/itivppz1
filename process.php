<?php
require_once 'config.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('<div class="alert alert-danger">Неверный метод запроса</div>');
}

function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

$position = isset($_POST['position']) ? clean_input($_POST['position']) : '';
$applicant_name = isset($_POST['applicant_name']) ? clean_input($_POST['applicant_name']) : '';
$resume_link = isset($_POST['resume_link']) ? clean_input($_POST['resume_link']) : '';
$cover_letter = isset($_POST['cover_letter']) ? clean_input($_POST['cover_letter']) : '';

if (empty($position)) {
    $errors[] = "Поле 'Должность' обязательно для заполнения";
} elseif (strlen($position) > 255) {
    $errors[] = "Поле 'Должность' не должно превышать 255 символов";
}

if (empty($applicant_name)) {
    $errors[] = "Поле 'ФИО соискателя' обязательно для заполнения";
} elseif (strlen($applicant_name) > 255) {
    $errors[] = "Поле 'ФИО соискателя' не должно превышать 255 символов";
}

if (empty($resume_link)) {
    $errors[] = "Поле 'Ссылка на резюме' обязательно для заполнения";
} elseif (!filter_var($resume_link, FILTER_VALIDATE_URL)) {
    $errors[] = "Поле 'Ссылка на резюме' должно содержать корректный URL";
} elseif (strlen($resume_link) > 500) {
    $errors[] = "Поле 'Ссылка на резюме' не должно превышать 500 символов";
}

if (strlen($cover_letter) > 5000) {
    $errors[] = "Поле 'Сопроводительное письмо' слишком длинное";
}

if (!empty($errors)) {
    echo '<div class="alert alert-danger">';
    echo '<h5>Обнаружены ошибки:</h5>';
    echo '<ul class="mb-0">';
    foreach ($errors as $error) {
        echo '<li>' . htmlspecialchars($error) . '</li>';
    }
    echo '</ul>';
    echo '</div>';
    exit;
}

$sql = "INSERT INTO job_applications (position, applicant_name, resume_link, cover_letter) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo '<div class="alert alert-danger">Ошибка подготовки запроса: ' . htmlspecialchars($conn->error) . '</div>';
    exit;
}

$stmt->bind_param("ssss", $position, $applicant_name, $resume_link, $cover_letter);

if ($stmt->execute()) {
    echo '<div class="alert alert-success">';
    echo '<h5>Заявка успешно отправлена!</h5>';
    echo '<p><strong>Должность:</strong> ' . htmlspecialchars($position) . '</p>';
    echo '<p><strong>ФИО:</strong> ' . htmlspecialchars($applicant_name) . '</p>';
    echo '<p><strong>Ссылка на резюме:</strong> <a href="' . htmlspecialchars($resume_link) . '" target="_blank">' . htmlspecialchars($resume_link) . '</a></p>';
    if (!empty($cover_letter)) {
        echo '<p><strong>Сопроводительное письмо:</strong><br>' . nl2br(htmlspecialchars($cover_letter)) . '</p>';
    }
    echo '<p class="mb-0"><em>Заявка сохранена в базе данных. ID: ' . $stmt->insert_id . '</em></p>';
    echo '</div>';
} else {
    echo '<div class="alert alert-danger">';
    echo '<h5>Ошибка при сохранении данных:</h5>';
    echo '<p>' . htmlspecialchars($stmt->error) . '</p>';
    echo '</div>';
}

$stmt->close();
$conn->close();
?>