<?php
session_start();
require_once '../config.php';

// Check if applicant is logged in
if (!isset($_SESSION['applicant_id'])) {
    header('Location: login.php');
    exit();
}

$applicant_id = $_SESSION['applicant_id'];

// Get all applications for the current user
$sql = "SELECT a.*, j.title as job_title, j.location, j.salary FROM applications a JOIN jobs j ON a.job_id = j.id WHERE a.user_id = $applicant_id ORDER BY a.date_applied DESC";
$applications = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - Job Finder</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">My Applications</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="jobs.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                        Browse Jobs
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
        <?php if (mysqli_num_rows($applications) > 0): ?>
            <div class="space-y-6">
                <?php while ($application = mysqli_fetch_assoc($applications)): ?>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="text-xl font-semibold text-gray-900"><?php echo $application['job_title']; ?></h3>
                                <div class="flex items-center text-gray-600 mt-1 space-x-4">
                                    <span class="flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        <?php echo $application['location']; ?>
                                    </span>
                                    <span class="flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                        </svg>
                                        <?php echo $application['salary']; ?>
                                    </span>
                                </div>
                            </div>

                            <span class="px-3 py-1 rounded-full text-sm font-medium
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
                        </div>

                        <div class="flex justify-between items-center pt-4 border-t border-gray-200">
                            <div class="text-sm text-gray-500">
                                Applied on <?php echo date('F d, Y \a\t g:i A', strtotime($application['date_applied'])); ?>
                            </div>

                            <div class="flex space-x-3">
                                <?php if ($application['status'] == 'accepted'): ?>
                                    <span class="text-green-600 text-sm font-medium">🎉 Congratulations!</span>
                                <?php elseif ($application['status'] == 'rejected'): ?>
                                    <span class="text-gray-500 text-sm">Better luck next time!</span>
                                <?php else: ?>
                                    <span class="text-blue-600 text-sm">Application under review</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg shadow p-8 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">No applications yet</h3>
                <p class="mt-1 text-sm text-gray-500">You haven't applied for any jobs yet.</p>
                <div class="mt-6">
                    <a href="jobs.php"
                       class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                        Browse Available Jobs
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
