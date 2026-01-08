<?php
// create_villager.php - add a test user with specific roles
require_once __DIR__ . '/db_connect.php';

if (! $conn) {
    echo "No DB connection\n";
    exit(1);
}

// Define user details
$email = 'ketuakampung@dvmd.local'; // Change email as needed
$name = 'Ketua Kampung';
$password = password_hash('kampung123', PASSWORD_DEFAULT);
$role = 'village_head'; // Change to 'penghulu' or 'district_officer' as needed
$village_id = 1; // Assign to a specific village if applicable

// Check if the user already exists
$stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($uid);
$exists = $stmt->fetch();
$stmt->close();

if ($exists) {
    echo "User already exists id={$uid}\n";
    exit(0);
}

// Insert the new user
$stmt = $conn->prepare('INSERT INTO users (name,email,password_hash,role,village_id) VALUES (?,?,?,?,?)');
$stmt->bind_param('ssssi', $name, $email, $password, $role, $village_id);
$stmt->execute();
echo "Created user id={$stmt->insert_id} email={$email} password=kampung123\n";
$stmt->close();
