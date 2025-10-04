<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $location = sanitize($_POST['location']);
    $salary = sanitize($_POST['salary']);
    $requirements = sanitize($_POST['requirements']);

    // Handle skills as array
    $skills = array();

    // Add predefined skills if selected
    if (isset($_POST['skills']) && is_array($_POST['skills'])) {
        $skills = array_merge($skills, array_filter($_POST['skills']));
    }

    // Add custom skills if provided
    if (isset($_POST['custom_skills']) && is_array($_POST['custom_skills'])) {
        foreach ($_POST['custom_skills'] as $customSkill) {
            if (!empty($customSkill['name']) && isset($customSkill['enabled'])) {
                $skills[] = sanitize($customSkill['name']);
            }
        }
    }

    // Remove duplicates and empty values
    $skills = array_unique(array_filter($skills));

    // Handle experience levels as array
    $experienceLevels = array();

    // Add predefined experience levels if selected
    if (isset($_POST['experience_levels']) && is_array($_POST['experience_levels'])) {
        $experienceLevels = array_merge($experienceLevels, array_filter($_POST['experience_levels']));
    }

    // Add custom experience levels if provided
    if (isset($_POST['custom_experience']) && is_array($_POST['custom_experience'])) {
        foreach ($_POST['custom_experience'] as $customExperience) {
            if (!empty($customExperience['name']) && isset($customExperience['enabled'])) {
                $experienceLevels[] = sanitize($customExperience['name']);
            }
        }
    }

    // Remove duplicates and empty values
    $experienceLevels = array_unique(array_filter($experienceLevels));

    if (empty($title) || empty($description) || empty($location) || empty($salary) || empty($requirements)) {
        $error = 'Please fill in all fields';
    } else {
        $skillsJson = skillsToJson($skills);
        $experienceLevelsJson = experienceLevelsToJson($experienceLevels);
        $sql = "INSERT INTO jobs (title, description, location, salary, requirements, skills, experience_levels) VALUES ('$title', '$description', '$location', '$salary', '$requirements', '$skillsJson', '$experienceLevelsJson')";

        if (mysqli_query($conn, $sql)) {
            $success = 'Job posted successfully!';
        } else {
            $error = 'Error posting job: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Job - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">Add New Job</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-900">← Back to Dashboard</a>
                    <a href="logout.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 transition-colors">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-6">Post a New Job</h2>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700">Job Title</label>
                    <input type="text" id="title" name="title" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="e.g. Software Developer">
                </div>

                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
                    <input type="text" id="location" name="location" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="e.g. New York, NY">
                </div>

                <div>
                    <label for="salary" class="block text-sm font-medium text-gray-700">Salary Range</label>
                    <input type="text" id="salary" name="salary" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                           placeholder="e.g. $80,000 - $120,000">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Job Description</label>
                    <textarea id="description" name="description" rows="6" required
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                              placeholder="Describe the job responsibilities, requirements, and company culture..."></textarea>
                </div>

                <div>
                    <label for="requirements" class="block text-sm font-medium text-gray-700">Requirements (Text)</label>
                    <textarea id="requirements" name="requirements" rows="4" required
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                              placeholder="List the required skills, experience, education, etc..."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">Skills (Checkboxes for Applicants)</label>

                    <!-- Predefined Skills -->
                    <div class="mb-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Common Skills:</h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="PHP" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">PHP</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="JavaScript" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">JavaScript</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="Python" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">Python</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="MySQL" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">MySQL</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="HTML/CSS" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">HTML/CSS</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="React" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">React</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="Node.js" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">Node.js</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="Git" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">Git</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="Agile Development" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">Agile Development</span>
                            </label>
                        </div>
                    </div>

                    <!-- Custom Skills Section -->
                    <div class="border-t border-gray-200 pt-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Custom Skills:</h4>
                        <div id="custom-skills-container">
                            <!-- Dynamic custom skills will be added here -->
                        </div>

                        <button type="button" onclick="addCustomSkill()"
                                class="mt-2 inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Add Custom Skill
                        </button>
                    </div>

                    <p class="mt-2 text-sm text-gray-500">Select common skills above or add your own custom skills that applicants can choose from when applying.</p>
                </div>

                <!-- Experience Levels Section -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">Experience Level Requirements</label>

                    <!-- Predefined Experience Levels -->
                    <div class="mb-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Common Experience Levels:</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="Entry Level (0-1 years)" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">Entry Level (0-1 years)</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="1-2 years" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">1-2 years</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="3-5 years" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">3-5 years</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="5-10 years" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">5-10 years</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="10+ years" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">10+ years</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="Senior Level" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">Senior Level</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="Lead/Principal" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">Lead/Principal</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="No Experience Required" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700">No Experience Required</span>
                            </label>
                        </div>
                    </div>

                    <!-- Custom Experience Levels Section -->
                    <div class="border-t border-gray-200 pt-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Custom Experience Levels:</h4>
                        <div id="custom-experience-container">
                            <!-- Dynamic custom experience levels will be added here -->
                        </div>

                        <button type="button" onclick="addCustomExperience()"
                                class="mt-2 inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Add Custom Experience Level
                        </button>
                    </div>

                    <p class="mt-2 text-sm text-gray-500">Select the experience levels that applicants can choose from when applying for this job. This helps filter applications by experience.</p>
                </div>

                <div class="flex justify-end space-x-3">
                    <a href="dashboard.php"
                       class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                        Post Job
                    </button>
                </div>
            </form>
        </div>
    <script>
        let skillCounter = 0;
        let experienceCounter = 0;

        function addCustomSkill() {
            skillCounter++;
            const container = document.getElementById('custom-skills-container');

            const skillDiv = document.createElement('div');
            skillDiv.className = 'flex items-center gap-3 mb-3 p-3 bg-gray-50 rounded-md';
            skillDiv.id = `custom-skill-${skillCounter}`;

            skillDiv.innerHTML = `
                <div class="flex-1">
                    <input type="text" name="custom_skills[${skillCounter}][name]"
                           placeholder="Enter skill name (e.g., Laravel, AWS, Machine Learning)"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm"
                           required>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="custom_skills[${skillCounter}][enabled]"
                           checked class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                    <span class="ml-2 text-sm text-gray-700">Enable</span>
                </div>
                <button type="button" onclick="removeCustomSkill(${skillCounter})"
                        class="inline-flex items-center p-2 border border-transparent rounded-full text-red-400 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            `;

            container.appendChild(skillDiv);
        }

        function removeCustomSkill(skillId) {
            const skillDiv = document.getElementById(`custom-skill-${skillId}`);
            if (skillDiv) {
                skillDiv.remove();
            }
        }

        function addCustomExperience() {
            experienceCounter++;
            const container = document.getElementById('custom-experience-container');

            const experienceDiv = document.createElement('div');
            experienceDiv.className = 'flex items-center gap-3 mb-3 p-3 bg-gray-50 rounded-md';
            experienceDiv.id = `custom-experience-${experienceCounter}`;

            experienceDiv.innerHTML = `
                <div class="flex-1">
                    <input type="text" name="custom_experience[${experienceCounter}][name]"
                           placeholder="Enter experience level (e.g., Junior, Mid-Level, Expert)"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm"
                           required>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="custom_experience[${experienceCounter}][enabled]"
                           checked class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                    <span class="ml-2 text-sm text-gray-700">Enable</span>
                </div>
                <button type="button" onclick="removeCustomExperience(${experienceCounter})"
                        class="inline-flex items-center p-2 border border-transparent rounded-full text-red-400 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            `;

            container.appendChild(experienceDiv);
        }

        function removeCustomExperience(experienceId) {
            const experienceDiv = document.getElementById(`custom-experience-${experienceId}`);
            if (experienceDiv) {
                experienceDiv.remove();
            }
        }
    </script>
