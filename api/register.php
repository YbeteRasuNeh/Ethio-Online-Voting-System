<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db_connect.php';


$response = ['success' => false, 'message' => 'An unknown error occurred during registration.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$required_fields = ['first_name', 'last_name', 'phone', 'fan', 'password', 'dob', 'gender'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $response['message'] = "Field '{$field}' is required and cannot be empty.";
        echo json_encode($response);
        exit;
    }
}

// --- Server-side Validation for Names (only text) ---
$name_fields = ['first_name', 'last_name', 'grandfather_name'];
$name_regex = '/^[A-Za-z\s.\'-]+$/'; // Allows letters, spaces, periods, apostrophes, hyphens

foreach ($name_fields as $field) {
    if (isset($_POST[$field]) && !preg_match($name_regex, $_POST[$field])) {
        $response['message'] = ucfirst(str_replace('_', ' ', $field)) . ' can only contain letters, spaces, periods, apostrophes, or hyphens.';
        echo json_encode($response);
        exit;
    }
}

// --- Server-side Validation for Phone Number (10 digits, starts with 09) ---
$phone = $_POST['phone'];
if (!preg_match('/^09\d{8}$/', $phone)) {
    $response['message'] = 'Phone Number must be exactly 10 digits and start with "09".';
    echo json_encode($response);
    exit;
}

// --- Server-side Validation for FAN Number (16 digits) ---
$fan = $_POST['fan'];
if (!preg_match('/^\d{16}$/', $fan)) {
    $response['message'] = 'Invalid National ID (FAN) format. It must be exactly 16 digits.';
    echo json_encode($response);
    exit; 
}

// --- File Upload ---
$photo_path = '';
if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
    $upload_dir = dirname(__DIR__) . '/uploads/';

    if (!is_dir($upload_dir)) {
        
        if (!mkdir($upload_dir, 0755, true)) {
            $response['message'] = 'Server error: Failed to create the uploads directory.';
            echo json_encode($response);
            exit;
        }
    }

    $file_name = uniqid() . '-' . basename($_FILES['photo']['name']);
    $target_file = $upload_dir . $file_name;

    if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
        
        $photo_path = 'uploads/' . $file_name;
    } else {
        $response['message'] = 'Server error: Failed to move uploaded photo. Check folder permissions.';
        echo json_encode($response);
        exit;
    }
} else {
    $response['message'] = 'A profile photo is required for registration.';
    echo json_encode($response);
    exit;
}


// --- Hash the password ---
$hashed_password = password_hash($_POST['password'], PASSWORD_BCRYPT);

// --- Database Insertion ---
try {
    $sql = "INSERT INTO users (
                first_name, last_name, grandfather_name, phone, fan, dob, gender, 
                region, woreda, kebele, city, photo_path, password, status
            ) VALUES (
                :first_name, :last_name, :grandfather_name, :phone, :fan, :dob, :gender, 
                :region, :woreda, :kebele, :city, :photo_path, :password, 'pending'
            )";
    
    $stmt = $conn->prepare($sql);
    
    $stmt->bindParam(':first_name', $_POST['first_name']);
    $stmt->bindParam(':last_name', $_POST['last_name']);
    $stmt->bindParam(':grandfather_name', $_POST['grandfather_name']);
    $stmt->bindParam(':phone', $_POST['phone']);
    $stmt->bindParam(':fan', $_POST['fan']);
    $stmt->bindParam(':dob', $_POST['dob']);
    $stmt->bindParam(':gender', $_POST['gender']);
    $stmt->bindParam(':region', $_POST['region']);
    $stmt->bindParam(':woreda', $_POST['woreda']);
    $stmt->bindParam(':kebele', $_POST['kebele']);
    $stmt->bindParam(':city', $_POST['city']);
    $stmt->bindParam(':photo_path', $photo_path);
    $stmt->bindParam(':password', $hashed_password);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Registration successful! Please wait for approval to log in.';
    } else {
        $response['message'] = 'Database insertion failed, but no error was thrown.';
    }

} catch (PDOException $e) {

    if ($e->getCode() == 23000) { 
        $response['message'] = 'A user with this phone number or FAN ID already exists.';
    } else {
        
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>