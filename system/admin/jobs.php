<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle delete job
if (isset($_GET['delete'])) {
    $job_id = (int)$_GET['delete'];
    $sql = "DELETE FROM jobs WHERE id = $job_id";
    mysqli_query($conn, $sql);
    header('Location: jobs.php');
    exit();
}

// Get all jobs
$sql = "SELECT * FROM jobs ORDER BY date_posted DESC";
$jobs = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Jobs - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">Manage Jobs</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="add_job.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                        Add New Job
                    </a>
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-900">← Dashboard</a>
                    <a href="logout.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white rounded-lg shadow">
            <?php if (mysqli_num_rows($jobs) > 0): ?>
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">All Job Listings</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job Details</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Salary</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Posted Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($job = mysqli_fetch_assoc($jobs)): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo $job['title']; ?></div>
                                            <div class="text-sm text-gray-500 max-w-xs truncate"><?php echo substr($job['description'], 0, 100) . '...'; ?></div>
                                            <?php
                                            $jobExperienceLevels = jsonToExperienceLevels($job['experience_levels']);
                                            if (!empty($jobExperienceLevels)):
                                            ?>
                                            <div class="mt-2">
                                                <span class="text-xs font-medium text-gray-500">Experience:</span>
                                                <div class="flex flex-wrap gap-1 mt-1">
                                                    <?php foreach (array_slice($jobExperienceLevels, 0, 2) as $expLevel): ?>
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                                                            <?php echo $expLevel; ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                    <?php if (count($jobExperienceLevels) > 2): ?>
                                                        <span class="text-xs text-gray-500">+<?php echo count($jobExperienceLevels) - 2; ?> more</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $job['location']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $job['salary']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M d, Y', strtotime($job['date_posted'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <a href="edit_job.php?id=<?php echo $job['id']; ?>"
                                               class="text-blue-600 hover:text-blue-900">Edit</a>
                                            <a href="jobs.php?delete=<?php echo $job['id']; ?>"
                                               class="text-red-600 hover:text-red-900"
                                               onclick="return confirm('Are you sure you want to delete this job?')">Delete</a>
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
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0V6a2 2 0 012 2v6a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2V6"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No jobs posted</h3>
                    <p class="mt-1 text-sm text-gray-500">Get started by creating your first job listing.</p>
                    <div class="mt-6">
                        <a href="add_job.php"
                           class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                            Add New Job
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
