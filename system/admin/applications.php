<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $application_id = (int)$_POST['application_id'];
    $status = sanitize($_POST['status']);

    $sql = "UPDATE applications SET status = '$status' WHERE id = $application_id";
    mysqli_query($conn, $sql);
}

// Handle filtering
$experience_filter = isset($_GET['experience_level']) ? sanitize($_GET['experience_level']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$job_filter = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;

// Build query for applications with filters
$where_conditions = array();
$where_conditions[] = "1=1"; // Always true condition

if (!empty($experience_filter)) {
    $where_conditions[] = "a.selected_experience_level = '$experience_filter'";
}

if (!empty($status_filter)) {
    $where_conditions[] = "a.status = '$status_filter'";
}

if ($job_filter > 0) {
    $where_conditions[] = "a.job_id = $job_filter";
}

$where_clause = implode(' AND ', $where_conditions);

// Get all applications with job and user details and filters
$sql = "SELECT a.*, j.title as job_title, j.location, u.name as applicant_name, u.email as applicant_email
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        JOIN users u ON a.user_id = u.id
        WHERE $where_clause
        ORDER BY a.date_applied DESC";

$applications = mysqli_query($conn, $sql);

// Get all jobs for filter dropdown
$jobs_sql = "SELECT id, title FROM jobs ORDER BY title";
$jobs_result = mysqli_query($conn, $jobs_sql);

// Get unique experience levels for filter
$experience_levels_sql = "SELECT DISTINCT a.selected_experience_level FROM applications a WHERE a.selected_experience_level IS NOT NULL AND a.selected_experience_level != '' ORDER BY a.selected_experience_level";
$experience_levels_result = mysqli_query($conn, $experience_levels_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">Manage Applications</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-900">← Dashboard</a>
                    <a href="logout.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Filters Section -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Filter Applications</h3>
            <form method="GET" class="grid md:grid-cols-4 gap-4">
                <div>
                    <label for="experience_level" class="block text-sm font-medium text-gray-700 mb-2">Experience Level</label>
                    <select id="experience_level" name="experience_level" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Experience Levels</option>
                        <?php while ($exp_level = mysqli_fetch_assoc($experience_levels_result)): ?>
                            <option value="<?php echo $exp_level['selected_experience_level']; ?>"
                                    <?php echo $experience_filter == $exp_level['selected_experience_level'] ? 'selected' : ''; ?>>
                                <?php echo $exp_level['selected_experience_level']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select id="status" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="reviewed" <?php echo $status_filter == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                        <option value="accepted" <?php echo $status_filter == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>

                <div>
                    <label for="job_id" class="block text-sm font-medium text-gray-700 mb-2">Job</label>
                    <select id="job_id" name="job_id" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Jobs</option>
                        <?php while ($job = mysqli_fetch_assoc($jobs_result)): ?>
                            <option value="<?php echo $job['id']; ?>"
                                    <?php echo $job_filter == $job['id'] ? 'selected' : ''; ?>>
                                <?php echo $job['title']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="flex items-end space-x-2">
                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                        Filter
                    </button>
                    <a href="applications.php" class="w-full bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 transition-colors text-center">
                        Clear
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow">
            <?php if (mysqli_num_rows($applications) > 0): ?>
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">
                        Applications
                        <?php if (!empty($experience_filter) || !empty($status_filter) || $job_filter > 0): ?>
                            <span class="text-sm font-normal text-gray-500">(Filtered)</span>
                        <?php endif; ?>
                    </h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applicant</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Experience Level</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($application = mysqli_fetch_assoc($applications)): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo $application['applicant_name']; ?></div>
                                            <div class="text-sm text-gray-500"><?php echo $application['applicant_email']; ?></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo $application['job_title']; ?></div>
                                            <div class="text-sm text-gray-500"><?php echo $application['location']; ?></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                            <?php echo !empty($application['selected_experience_level']) ? $application['selected_experience_level'] : 'Not specified'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M d, Y', strtotime($application['date_applied'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                            <?php
                                            switch($application['status']) {
                                                case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'reviewed': echo 'bg-blue-100 text-blue-800'; break;
                                                case 'accepted': echo 'bg-green-100 text-green-800'; break;
                                                case 'rejected': echo 'bg-red-100 text-red-800'; break;
                                            }
                                            ?>">
                                            <?php echo ucfirst($application['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="application_id" value="<?php echo $application['id']; ?>">
                                                <select name="status" onchange="this.form.submit()"
                                                        class="text-sm border-gray-300 rounded-md">
                                                    <option value="pending" <?php echo $application['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="reviewed" <?php echo $application['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                                    <option value="accepted" <?php echo $application['status'] == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                                    <option value="rejected" <?php echo $application['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="px-6 py-8 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No applications yet</h3>
                    <p class="mt-1 text-sm text-gray-500">Applications will appear here once users start applying for jobs.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
