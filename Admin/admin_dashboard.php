<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin_login.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "root@123";

$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS iap_portal";
$conn->query($sql);

// Select the database
$conn->select_db("iap_portal");

// Insert default admin if not exists
$sql = 'INSERT IGNORE INTO IAP_users_details (username, email, password, role) VALUES (\'admin\', \'admin@example.com\', \'$2y$10$xHDNFM0xYFstLYe.BIHMUu4ZxCcEeKOQ3psUy85ZcbsCqdbWUy2Z.\', \'admin\')';
$conn->query($sql);

$message = '';
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_session'])) {
    $topic = $_POST['topic'];
    $year = $_POST['year'];

    $sql = "INSERT INTO sessions (topic, year) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $topic, $year);
    if ($stmt->execute()) {
        $message = "Session created successfully!";
    } else {
        $message = "Error: " . $conn->error;
    }
    $stmt->close();
}

if ($page == 'registrations') {
    $sql = "SELECT * FROM session_registrations ORDER BY submitted_at DESC";
    $result = $conn->query($sql);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - IAP Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
        }

        body {
            background: #fbfcff;
            color: #374151;
            line-height: 1.6;
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            padding: 20px;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #2563eb;
        }

        .sidebar-logo {
            width: 85px;
            height: 85px;
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
        }

        .sidebar-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .sidebar-title {
            display: flex;
            flex-direction: column;
        }

        .sidebar-title h2 {
            color: #000000;
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.4;
            letter-spacing: 0.3px;
            font-family: 'Times New Roman', Times, serif;
        }

        .sidebar-title p {
            color: #9ca3af;
            font-size: 10px;
            margin: 2px 0 0 0;
            font-weight: 500;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            margin-bottom: 8px;
        }

        .sidebar a {
            text-decoration: none;
            color: #374151;
            padding: 12px 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 14px;
        }

        .sidebar a:hover {
            background: #f0f4ff;
            color: #2563eb;
        }

        .sidebar a.active {
            background: #2563eb;
            color: #ffffff;
            font-weight: 600;
        }

        .main-content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header-left h1 {
            color: #1f2937;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .header-date {
            color: #6b7280;
            font-size: 14px;
        }

        .logout-btn {
            background: #ef4444;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            transition: 0.3s;
        }

        .logout-btn:hover {
            background: #dc2626;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .metric-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid #2563eb;
            transition: 0.3s;
        }

        .metric-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .metric-label {
            color: #6b7280;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .metric-value {
            color: #1f2937;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .metric-trend {
            color: #10b981;
            font-size: 13px;
            font-weight: 500;
        }

        .section-title {
            color: #1f2937;
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .quick-actions {
            margin-bottom: 40px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .action-btn {
            background: #ffffff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            color: #374151;
        }

        .action-btn:hover {
            border-color: #2563eb;
            background: #f0f4ff;
            color: #2563eb;
            transform: translateY(-2px);
        }

        .action-icon {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
        }

        .action-label {
            font-size: 14px;
            font-weight: 600;
        }

        .recent-activity {
            background: #ffffff;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            gap: 12px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            font-size: 20px;
            min-width: 24px;
        }

        .activity-content h4 {
            color: #1f2937;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .activity-content p {
            color: #6b7280;
            font-size: 13px;
            margin-bottom: 3px;
        }

        .activity-time {
            color: #9ca3af;
            font-size: 12px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
        }

        .btn {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        .message {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #dc2626;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f0f4ff;
            color: #2563eb;
            font-weight: 600;
        }

        tr:hover {
            background: #f9fafb;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <img src="../images/SA Main logo.jpg" alt="SPECANCIENS Logo">
                </div>
                <div class="sidebar-title">
                    <h2>SPECANCIENS<br>IAP PORTAL</h2>
                </div>
            </div>
            <ul>
                <li><a href="?page=home" class="<?php echo $page == 'home' ? 'active' : ''; ?>"><span>🏠</span> Home</a></li>
                <li><a href="?page=create_session" class="<?php echo $page == 'create_session' ? 'active' : ''; ?>"><span>➕</span> Create Session</a></li>
                <li><a href="?page=registrations" class="<?php echo $page == 'registrations' ? 'active' : ''; ?>"><span>📋</span> View Registrations</a></li>
                <li><a href="?page=analytics" class="<?php echo $page == 'analytics' ? 'active' : ''; ?>"><span>📊</span> Analytics & Reports</a></li>
                <li><a href="?page=modules" class="<?php echo $page == 'modules' ? 'active' : ''; ?>"><span>📚</span> Manage Modules</a></li>
                <li><a href="?page=requests" class="<?php echo $page == 'requests' ? 'active' : ''; ?>"><span>✉️</span> Form Requests</a></li>
                <li><a href="?page=notifications" class="<?php echo $page == 'notifications' ? 'active' : ''; ?>"><span>🔔</span> Notifications</a></li>
                <li><a href="?page=settings" class="<?php echo $page == 'settings' ? 'active' : ''; ?>"><span>⚙️</span> Settings</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="header">
                <div class="header-left">
                    <h1>Welcome back, Admin!</h1>
                    <div class="header-date" id="currentDate"></div>
                </div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($page == 'home'): ?>
                <!-- Metrics Grid -->
                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-label">Total Students</div>
                        <div class="metric-value">1,247</div>
                        <div class="metric-trend">↗ +12% from last month</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-label">Active Sessions</div>
                        <div class="metric-value">23</div>
                        <div class="metric-trend">↗ +8% from last month</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-label">Completion Rate</div>
                        <div class="metric-value">78%</div>
                        <div class="metric-trend">↗ +5% from last month</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-label">Pending Requests</div>
                        <div class="metric-value">15</div>
                        <div class="metric-trend">↘ -3% from last month</div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <h2 class="section-title">Quick Actions</h2>
                    <div class="actions-grid">
                        <a href="?page=create_session" class="action-btn">
                            <span class="action-icon">➕</span>
                            <span class="action-label">Create Session</span>
                        </a>
                        <a href="?page=registrations" class="action-btn">
                            <span class="action-icon">📋</span>
                            <span class="action-label">View Registrations</span>
                        </a>
                        <a href="?page=requests" class="action-btn">
                            <span class="action-icon">✅</span>
                            <span class="action-label">Approve Requests</span>
                        </a>
                        <a href="?page=analytics" class="action-btn">
                            <span class="action-icon">📥</span>
                            <span class="action-label">Export Reports</span>
                        </a>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="recent-activity">
                    <h2 class="section-title">Recent Activity</h2>
                    <ul class="activity-list">
                        <li class="activity-item">
                            <span class="activity-icon">👤</span>
                            <div class="activity-content">
                                <h4>John Doe registered for AI Fundamentals</h4>
                                <p>New student registration</p>
                                <span class="activity-time">2 minutes ago</span>
                            </div>
                        </li>
                        <li class="activity-item">
                            <span class="activity-icon">✅</span>
                            <div class="activity-content">
                                <h4>Sarah Johnson completed Cybersecurity Basics</h4>
                                <p>Module completion</p>
                                <span class="activity-time">5 minutes ago</span>
                            </div>
                        </li>
                        <li class="activity-item">
                            <span class="activity-icon">📝</span>
                            <div class="activity-content">
                                <h4>3 new students requested Blockchain Development</h4>
                                <p>Session request from multiple students</p>
                                <span class="activity-time">10 minutes ago</span>
                            </div>
                        </li>
                        <li class="activity-item">
                            <span class="activity-icon">👤</span>
                            <div class="activity-content">
                                <h4>Mike Smith registered for Cloud Computing</h4>
                                <p>New student registration</p>
                                <span class="activity-time">15 minutes ago</span>
                            </div>
                        </li>
                        <li class="activity-item">
                            <span class="activity-icon">✅</span>
                            <div class="activity-content">
                                <h4>Emma Davis completed Web Development</h4>
                                <p>Module completion</p>
                                <span class="activity-time">22 minutes ago</span>
                            </div>
                        </li>
                    </ul>
                </div>

            <?php elseif ($page == 'create_session'): ?>
                <h2 class="section-title">Create New Session</h2>
                <form method="post" action="">
                    <div class="form-group">
                        <label for="topic">Topic:</label>
                        <input type="text" id="topic" name="topic" required>
                    </div>
                    <div class="form-group">
                        <label for="year">Year:</label>
                        <select id="year" name="year" required>
                            <option value="1">Year 1</option>
                            <option value="2">Year 2</option>
                            <option value="3">Year 3</option>
                            <option value="4">Year 4</option>
                        </select>
                    </div>
                    <button type="submit" name="create_session" class="btn">Create Session</button>
                </form>

            <?php elseif ($page == 'registrations'): ?>
                <h2 class="section-title">Session Registrations</h2>
                <?php if (isset($result) && $result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Roll Number</th>
                                <th>Year</th>
                                <th>Department</th>
                                <th>Email</th>
                                <th>Session Desired</th>
                                <th>Other Query</th>
                                <th>Submitted At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['roll_number']); ?></td>
                                    <td><?php echo htmlspecialchars($row['year']); ?></td>
                                    <td><?php echo htmlspecialchars($row['department']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo htmlspecialchars($row['session_desired']); ?></td>
                                    <td><?php echo htmlspecialchars($row['other_query']); ?></td>
                                    <td><?php echo htmlspecialchars($row['submitted_at']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="no-data">No registrations yet.</p>
                <?php endif; ?>

            <?php elseif ($page == 'analytics'): ?>
                <h2 class="section-title">Analytics & Reports</h2>
                <p style="color: #6b7280; margin-top: 20px;">Analytics and reports functionality coming soon...</p>

            <?php elseif ($page == 'modules'): ?>
                <h2 class="section-title">Manage Modules</h2>
                <p style="color: #6b7280; margin-top: 20px;">Module management functionality coming soon...</p>

            <?php elseif ($page == 'requests'): ?>
                <h2 class="section-title">Form Requests</h2>
                <p style="color: #6b7280; margin-top: 20px;">Form request management functionality coming soon...</p>

            <?php elseif ($page == 'notifications'): ?>
                <h2 class="section-title">Notifications</h2>
                <p style="color: #6b7280; margin-top: 20px;">Notification center functionality coming soon...</p>

            <?php elseif ($page == 'settings'): ?>
                <h2 class="section-title">Settings</h2>
                <p style="color: #6b7280; margin-top: 20px;">Settings functionality coming soon...</p>

            <?php endif; ?>
        </div>
    </div>

    <script>
        // Display current date dynamically
        function updateDate() {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const today = new Date();
            document.getElementById('currentDate').textContent = today.toLocaleDateString('en-US', options);
        }
        updateDate();
    </script>
</body>
</html>
