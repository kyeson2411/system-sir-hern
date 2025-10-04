<?php
session_start();
require_once '../config.php';

// Check if applicant is logged in
if (!isset($_SESSION['applicant_id'])) {
    header('Location: login.php');
    exit();
}

$applicant_id = $_SESSION['applicant_id'];
$job_id = (int)$_GET['job_id'];
$error = '';
$success = '';

// Get job details
$sql = "SELECT * FROM jobs WHERE id = $job_id";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) != 1) {
    header('Location: jobs.php');
    exit();
}

$job = mysqli_fetch_assoc($result);

// Check if already applied
$check_sql = "SELECT id FROM applications WHERE user_id = $applicant_id AND job_id = $job_id";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) > 0) {
    $error = 'You have already applied for this job.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    $experience = sanitize($_POST['experience']);
    $selectedExperienceLevel = sanitize($_POST['experience_level']);
    $selectedSkills = array();
    if (isset($_POST['selected_skills']) && is_array($_POST['selected_skills'])) {
        $selectedSkills = array_filter($_POST['selected_skills']); // Remove empty values
    }

    if (empty($experience) || empty($selectedExperienceLevel)) {
        $error = 'Please describe your experience and qualifications, and select an experience level.';
    } else {
        $selectedSkillsJson = skillsToJson($selectedSkills);
        $sql = "INSERT INTO applications (user_id, job_id, experience_qualification, selected_skills, selected_experience_level) VALUES ($applicant_id, $job_id, '$experience', '$selectedSkillsJson', '$selectedExperienceLevel')";

        if (mysqli_query($conn, $sql)) {
            $success = 'Application submitted successfully!';
        } else {
            $error = 'Error submitting application: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Job - Job Finder</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">Apply for Job</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="jobs.php" class="text-gray-600 hover:text-gray-900">← Back to Jobs</a>
                    <a href="logout.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Job Details Card -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Job Details</h2>

            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2"><?php echo $job['title']; ?></h3>
                    <div class="space-y-2 text-gray-600">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <?php echo $job['location']; ?>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                            <?php echo $job['salary']; ?>
                        </div>
                    </div>
                </div>

                <div>
                    <h4 class="font-medium text-gray-900 mb-2">Description:</h4>
                    <p class="text-gray-700"><?php echo $job['description']; ?></p>
                </div>
            </div>
        </div>

        <!-- Application Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-6">Submit Application</h2>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $success; ?>
                    <br><br>
                    <a href="applications.php" class="text-blue-600 hover:text-blue-500 font-medium">View My Applications</a>
                </div>
            <?php endif; ?>

            <?php if (empty($error) && empty($success)): ?>
                <div class="mb-6">
                    <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-blue-700">
                                    You are about to apply for <strong><?php echo $job['title']; ?></strong>.
                                    Make sure you meet the requirements before submitting your application.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" class="space-y-6">
                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Requirements:</h4>
                        <div class="bg-gray-50 p-4 rounded-md">
                            <p class="text-gray-700 whitespace-pre-line"><?php echo $job['requirements']; ?></p>
                        </div>
                    </div>

                    <?php
                    // Get skills for this job
                    $jobSkills = jsonToSkills($job['skills']);
                    if (!empty($jobSkills)):
                    ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">Select Your Skills</label>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <?php foreach ($jobSkills as $skill): ?>
                                <label class="flex items-center">
                                    <input type="checkbox" name="selected_skills[]" value="<?php echo $skill; ?>" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                    <span class="ml-2 text-sm text-gray-700"><?php echo $skill; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">Select all the skills from the list above that you possess.</p>
                    </div>
                    <?php endif; ?>

                    <?php
                    // Get experience levels for this job
                    $jobExperienceLevels = jsonToExperienceLevels($job['experience_levels']);
                    if (!empty($jobExperienceLevels)):
                    ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">Select Your Experience Level *</label>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <?php foreach ($jobExperienceLevels as $expLevel): ?>
                                <label class="flex items-center">
                                    <input type="radio" name="experience_level" value="<?php echo $expLevel; ?>" required
                                           class="border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                    <span class="ml-2 text-sm text-gray-700"><?php echo $expLevel; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">Select the experience level that best matches your background.</p>
                    </div>
                    <?php endif; ?>

                    <div>
                        <label for="experience" class="block text-sm font-medium text-gray-700">Experience & Qualifications *</label>
                        <textarea id="experience" name="experience" rows="6" required
                                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Describe your relevant experience, qualifications, and why you're a good fit for this position..."></textarea>
                        <p class="mt-1 text-sm text-gray-500">Please provide detailed information about your background and experience.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirmation</label>
                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-yellow-700">
                                        By submitting this application, you confirm that you have read and understood the job requirements and believe you are qualified for this position.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <a href="jobs.php"
                           class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancel
                        </a>
                        <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                            Submit Application
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
