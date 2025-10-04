<?php
session_start();
require_once '../config.php';

// Check if applicant is logged in
if (!isset($_SESSION['applicant_id'])) {
    header('Location: login.php');
    exit();
}

$applicant_id = $_SESSION['applicant_id'];
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$location = isset($_GET['location']) ? sanitize($_GET['location']) : '';

// Build query for jobs
$where_conditions = array();
$where_conditions[] = "1=1"; // Always true condition

if (!empty($search)) {
    $where_conditions[] = "(title LIKE '%$search%' OR description LIKE '%$search%')";
}

if (!empty($location)) {
    $where_conditions[] = "location LIKE '%$location%'";
}

$where_clause = implode(' AND ', $where_conditions);

// Get all jobs with optional filtering
$sql = "SELECT * FROM jobs WHERE $where_clause ORDER BY date_posted DESC";
$jobs = mysqli_query($conn, $sql);

// Check if user has already applied for a job
function hasApplied($conn, $user_id, $job_id) {
    $sql = "SELECT id FROM applications WHERE user_id = $user_id AND job_id = $job_id";
    $result = mysqli_query($conn, $sql);
    return mysqli_num_rows($result) > 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Jobs - Job Finder</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">Browse Jobs</h1>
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
        <!-- Search and Filter -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <form method="GET" class="grid md:grid-cols-3 gap-4">
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">Search Jobs</label>
                    <input type="text" id="search" name="search"
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="Job title or keywords">
                </div>

                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                    <input type="text" id="location" name="location"
                           value="<?php echo htmlspecialchars($location); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="City or state">
                </div>

                <div class="flex items-end">
                    <button type="submit"
                            class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                        Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Job Listings -->
        <div class="space-y-6">
            <?php if (mysqli_num_rows($jobs) > 0): ?>
                <?php while ($job = mysqli_fetch_assoc($jobs)): ?>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <h3 class="text-xl font-semibold text-gray-900 mb-2"><?php echo $job['title']; ?></h3>
                                <div class="flex items-center text-gray-600 mb-3 space-x-4">
                                    <span class="flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        <?php echo $job['location']; ?>
                                    </span>
                                    <span class="flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                        </svg>
                                        <?php echo $job['salary']; ?>
                                    </span>
                                    <span class="text-sm text-gray-500">
                                        Posted <?php echo date('M d, Y', strtotime($job['date_posted'])); ?>
                                    </span>
                                </div>

                                <p class="text-gray-700 mb-4 line-clamp-3">
                                    <?php echo substr($job['description'], 0, 200) . (strlen($job['description']) > 200 ? '...' : ''); ?>
                                </p>

                                <div class="mb-4">
                                    <h4 class="font-medium text-gray-900 mb-2">Requirements:</h4>
                                    <p class="text-gray-700">
                                        <?php echo substr($job['requirements'], 0, 150) . (strlen($job['requirements']) > 150 ? '...' : ''); ?>
                                    </p>
                                </div>

                                <?php
                                $jobExperienceLevels = jsonToExperienceLevels($job['experience_levels']);
                                if (!empty($jobExperienceLevels)):
                                ?>
                                <div class="mb-4">
                                    <h4 class="font-medium text-gray-900 mb-2">Experience Levels:</h4>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($jobExperienceLevels as $expLevel): ?>
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                                <?php echo $expLevel; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-4 border-t border-gray-200">
                            <div class="text-sm text-gray-500">
                                <?php if (hasApplied($conn, $applicant_id, $job['id'])): ?>
                                    <span class="text-green-600 font-medium">✓ Already applied</span>
                                <?php endif; ?>
                            </div>

                            <div class="flex space-x-3">
                                <?php if (!hasApplied($conn, $applicant_id, $job['id'])): ?>
                                    <a href="apply.php?job_id=<?php echo $job['id']; ?>"
                                       class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition-colors">
                                        Apply Now
                                    </a>
                                <?php endif; ?>
                                <button onclick="toggleJobDetails(<?php echo $job['id']; ?>)"
                                        class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                                    View Details
                                </button>
                            </div>
                        </div>

                        <!-- Expandable Details -->
                        <div id="job-details-<?php echo $job['id']; ?>" class="hidden mt-4 pt-4 border-t border-gray-200">
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <h4 class="font-medium text-gray-900 mb-2">Full Description:</h4>
                                    <p class="text-gray-700 whitespace-pre-line"><?php echo $job['description']; ?></p>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900 mb-2">Requirements:</h4>
                                    <p class="text-gray-700 whitespace-pre-line"><?php echo $job['requirements']; ?></p>

                                    <?php
                                    $jobExperienceLevels = jsonToExperienceLevels($job['experience_levels']);
                                    if (!empty($jobExperienceLevels)):
                                    ?>
                                    <div class="mt-4">
                                        <h5 class="font-medium text-gray-900 mb-2">Experience Levels:</h5>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($jobExperienceLevels as $expLevel): ?>
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                                    <?php echo $expLevel; ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="bg-white rounded-lg shadow p-8 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No jobs found</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        <?php if (!empty($search) || !empty($location)): ?>
                            Try adjusting your search criteria or browse all jobs.
                        <?php else: ?>
                            No jobs are currently available.
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($search) || !empty($location)): ?>
                        <div class="mt-6">
                            <a href="jobs.php"
                               class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                View All Jobs
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleJobDetails(jobId) {
            const details = document.getElementById('job-details-' + jobId);
            details.classList.toggle('hidden');
        }
    </script>
</body>
</html>
