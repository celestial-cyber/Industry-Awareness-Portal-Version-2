<?php
// Database connection
$servername = "localhost";
$db_username = "root";
$db_password = "root@123";

$conn = new mysqli($servername, $db_username, $db_password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        table { border-collapse: collapse; margin-top: 20px; }
        table, th, td { border: 1px solid #ddd; padding: 10px; }
        .credentials { background: #f0f0f0; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>";

echo "<h1>🔧 Database Setup & Configuration</h1><hr>";

// Step 1: Create database
$sql = "CREATE DATABASE IF NOT EXISTS iap_portal";
if ($conn->query($sql)) {
    echo "<p class='success'>✅ Database 'iap_portal' ready</p>";
} else {
    echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
}

$conn->select_db("iap_portal");

// Step 2: Drop old tables
echo "<h2>Cleaning up old tables...</h2>";
$tables = ['session_registrations', 'sessions', 'IAP_users_details'];
foreach ($tables as $table) {
    $sql = "DROP TABLE IF EXISTS $table";
    if ($conn->query($sql)) {
        echo "<p class='success'>✅ Dropped table: $table</p>";
    }
}

// Step 3: Create IAP_users_details table with correct schema
echo "<h2>Creating new tables...</h2>";
$sql = "CREATE TABLE IAP_users_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student') NOT NULL
)";

if ($conn->query($sql)) {
    echo "<p class='success'>✅ Table 'IAP_users_details' created with email column</p>";
} else {
    echo "<p class='error'>❌ Error creating IAP_users_details: " . $conn->error . "</p>";
}

// Step 4: Create session_registrations table
$sql = "CREATE TABLE session_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    roll_number VARCHAR(50) NOT NULL,
    year ENUM('1', '2', '3', '4') NOT NULL,
    department VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    session_desired VARCHAR(255) NOT NULL,
    other_query TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p class='success'>✅ Table 'session_registrations' created</p>";
} else {
    echo "<p class='error'>❌ Error creating session_registrations: " . $conn->error . "</p>";
}

// Step 5: Create sessions table
$sql = "CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic VARCHAR(255) NOT NULL,
    year ENUM('1', '2', '3', '4') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p class='success'>✅ Table 'sessions' created</p>";
} else {
    echo "<p class='error'>❌ Error creating sessions: " . $conn->error . "</p>";
}

// Step 6: Generate hashes
echo "<h2>Generating credentials...</h2>";
$admin_hash = password_hash('admin123', PASSWORD_BCRYPT);
$student_hash = password_hash('student123', PASSWORD_BCRYPT);

echo "<p class='success'>✅ Generated secure password hashes</p>";

// Step 7: Insert users
echo "<h2>Inserting users...</h2>";

$sql = "INSERT INTO IAP_users_details (username, email, password, role) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo "<p class='error'>❌ Prepare failed: " . $conn->error . "</p>";
} else {
    // Admin user
    $admin_user = 'admin';
    $admin_email = 'admin@example.com';
    $admin_role = 'admin';
    $stmt->bind_param("ssss", $admin_user, $admin_email, $admin_hash, $admin_role);
    
    if ($stmt->execute()) {
        echo "<p class='success'>✅ Admin user created</p>";
    } else {
        echo "<p class='error'>❌ Error inserting admin: " . $stmt->error . "</p>";
    }
    
    // Student user
    $student_user = 'student';
    $student_email = 'student@example.com';
    $student_role = 'student';
    $stmt->bind_param("ssss", $student_user, $student_email, $student_hash, $student_role);
    
    if ($stmt->execute()) {
        echo "<p class='success'>✅ Student user created</p>";
    } else {
        echo "<p class='error'>❌ Error inserting student: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
}

// Step 8: Display users
echo "<h2>Verification - Users in Database:</h2>";
$result = $conn->query("SELECT id, username, email, role FROM IAP_users_details");

if ($result && $result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>" . $row['id'] . "</td><td>" . $row['username'] . "</td><td>" . $row['email'] . "</td><td>" . $row['role'] . "</td></tr>";
    }
    echo "</table>";
    echo "<p class='success'>✅ Database setup completed successfully!</p>";
} else {
    echo "<p class='error'>❌ No users found in database</p>";
}

// Step 9: Display credentials
echo "<div class='credentials'>";
echo "<h2>🔐 Login Credentials</h2>";
echo "<p><strong>Admin Account:</strong></p>";
echo "<ul>";
echo "<li>Email: <code>admin@example.com</code></li>";
echo "<li>Password: <code>admin123</code></li>";
echo "</ul>";
echo "<p><strong>Student Account:</strong></p>";
echo "<ul>";
echo "<li>Email: <code>student@example.com</code></li>";
echo "<li>Password: <code>student123</code></li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<p><a href='admin_login.php'><strong>➜ Go to Login Page</strong></a></p>";

$conn->close();
?>

</body>
</html>
