<?php
// ONE-TIME DATABASE SETUP SCRIPT
// Run this ONCE to initialize the database properly

$servername = "localhost";
$username = "root";
$password = "root@123";

// Connect to MySQL without selecting database
$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Database Setup</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }
        h2 {
            color: #34495e;
            margin-top: 25px;
        }
        .success {
            color: #27ae60;
            background: #d5f4e6;
            padding: 10px;
            margin: 10px 0;
            border-left: 4px solid #27ae60;
            border-radius: 4px;
        }
        .error {
            color: #c0392b;
            background: #fadbd8;
            padding: 10px;
            margin: 10px 0;
            border-left: 4px solid #c0392b;
            border-radius: 4px;
        }
        .info {
            background: #ebf5fb;
            border-left: 4px solid #3498db;
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        table th {
            background-color: #3498db;
            color: white;
        }
        table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .credentials-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .credentials-box code {
            background: #f8f9fa;
            padding: 5px 10px;
            border-radius: 4px;
            font-family: monospace;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 20px;
        }
        .button:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>🔧 SPECANCIENS IAP Portal - Database Setup</h1>
    
    <div class="info">
        <strong>⚠️ Important:</strong> This script should be run ONCE to initialize the database. 
        It will DROP all existing tables and recreate them from scratch.
    </div>

<?php

// Step 1: Create database
echo "<h2>Step 1: Creating Database</h2>";
$sql = "CREATE DATABASE IF NOT EXISTS iap_portal";
if ($conn->query($sql) === TRUE) {
    echo "<div class='success'>✅ Database 'iap_portal' created/verified</div>";
} else {
    echo "<div class='error'>❌ Error creating database: " . $conn->error . "</div>";
    exit;
}

// Select database
$conn->select_db("iap_portal");

// Step 2: Drop existing tables
echo "<h2>Step 2: Dropping Existing Tables (Clean Slate)</h2>";
$tables_to_drop = ['session_registrations', 'sessions', 'IAP_users_details'];

foreach ($tables_to_drop as $table) {
    $sql = "DROP TABLE IF EXISTS $table";
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>✅ Table '$table' dropped (if existed)</div>";
    } else {
        echo "<div class='error'>❌ Error dropping table '$table': " . $conn->error . "</div>";
    }
}

// Step 3: Create IAP_users_details table
echo "<h2>Step 3: Creating Tables</h2>";

$sql = "CREATE TABLE IAP_users_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "<div class='success'>✅ Table 'IAP_users_details' created with email column</div>";
} else {
    echo "<div class='error'>❌ Error creating IAP_users_details: " . $conn->error . "</div>";
    exit;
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

if ($conn->query($sql) === TRUE) {
    echo "<div class='success'>✅ Table 'session_registrations' created</div>";
} else {
    echo "<div class='error'>❌ Error creating session_registrations: " . $conn->error . "</div>";
    exit;
}

// Step 5: Create sessions table
$sql = "CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic VARCHAR(255) NOT NULL,
    year ENUM('1', '2', '3', '4') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "<div class='success'>✅ Table 'sessions' created</div>";
} else {
    echo "<div class='error'>❌ Error creating sessions: " . $conn->error . "</div>";
    exit;
}

// Step 6: Generate password hashes
echo "<h2>Step 4: Generating Secure Password Hashes</h2>";
$admin_password = password_hash('admin123', PASSWORD_BCRYPT);
$student_password = password_hash('student123', PASSWORD_BCRYPT);
echo "<div class='success'>✅ Generated bcrypt password hashes</div>";

// Step 7: Insert users
echo "<h2>Step 5: Inserting Users</h2>";

$sql = "INSERT INTO IAP_users_details (username, email, password, role) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo "<div class='error'>❌ Prepare failed: " . $conn->error . "</div>";
    exit;
}

// Insert Admin
$username = 'admin';
$email = 'admin@example.com';
$role = 'admin';
$stmt->bind_param("ssss", $username, $email, $admin_password, $role);

if ($stmt->execute()) {
    echo "<div class='success'>✅ Admin user created: admin@example.com</div>";
} else {
    echo "<div class='error'>❌ Error inserting admin: " . $stmt->error . "</div>";
    exit;
}

// Insert Student
$username = 'student';
$email = 'student@example.com';
$role = 'student';
$stmt->bind_param("ssss", $username, $email, $student_password, $role);

if ($stmt->execute()) {
    echo "<div class='success'>✅ Student user created: student@example.com</div>";
} else {
    echo "<div class='error'>❌ Error inserting student: " . $stmt->error . "</div>";
    exit;
}

$stmt->close();

// Step 8: Verify data
echo "<h2>Step 6: Verification - Users in Database</h2>";
$result = $conn->query("SELECT id, username, email, role FROM IAP_users_details");

if ($result && $result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<div class='success'><strong>✅ Database setup completed successfully!</strong></div>";
} else {
    echo "<div class='error'>❌ No users found in database</div>";
}

?>

<h2>🔐 Login Credentials</h2>
<div class="credentials-box">
    <h3>Admin Account:</h3>
    <p>
        <strong>Email:</strong> <code>admin@example.com</code><br>
        <strong>Password:</strong> <code>admin123</code>
    </p>

    <h3>Student Account:</h3>
    <p>
        <strong>Email:</strong> <code>student@example.com</code><br>
        <strong>Password:</strong> <code>student123</code>
    </p>
</div>

<div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
    <p><strong>✅ Setup is complete! You can now proceed to login.</strong></p>
    <a href="admin_login.php" class="button">➜ Go to Login Page</a>
</div>

</div>

</body>
</html>

<?php
$conn->close();
?>
