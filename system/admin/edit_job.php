<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$job_id = (int)$_GET['id'];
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
        $sql = "UPDATE jobs SET title = '$title', description = '$description', location = '$location', salary = '$salary', requirements = '$requirements', skills = '$skillsJson', experience_levels = '$experienceLevelsJson' WHERE id = $job_id";

        if (mysqli_query($conn, $sql)) {
            $success = 'Job updated successfully!';
            $job['title'] = $title;
            $job['description'] = $description;
            $job['location'] = $location;
            $job['salary'] = $salary;
            $job['requirements'] = $requirements;
            $job['skills'] = $skillsJson;
            $job['experience_levels'] = $experienceLevelsJson;
        } else {
            $error = 'Error updating job: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Job - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">Edit Job</h1>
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
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit Job Listing</h2>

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
                    <input type="text" id="title" name="title" value="<?php echo $job['title']; ?>" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
                    <input type="text" id="location" name="location" value="<?php echo $job['location']; ?>" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label for="salary" class="block text-sm font-medium text-gray-700">Salary Range</label>
                    <input type="text" id="salary" name="salary" value="<?php echo $job['salary']; ?>" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Job Description</label>
                    <textarea id="description" name="description" rows="6" required
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo $job['description']; ?></textarea>
                </div>

                <div>
                    <label for="requirements" class="block text-sm font-medium text-gray-700">Requirements (Text)</label>
                    <textarea id="requirements" name="requirements" rows="4" required
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo $job['requirements']; ?></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">Skills (Checkboxes for Applicants)</label>

                    <!-- Predefined Skills -->
                    <div class="mb-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Common Skills:</h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <?php
                            $currentSkills = jsonToSkills($job['skills']);
                            $predefinedSkills = ['PHP', 'JavaScript', 'Python', 'MySQL', 'HTML/CSS', 'React', 'Node.js', 'Git', 'Agile Development'];
                            foreach ($predefinedSkills as $skill):
                            ?>
                            <label class="flex items-center">
                                <input type="checkbox" name="skills[]" value="<?php echo $skill; ?>"
                                       <?php echo in_array($skill, $currentSkills) ? 'checked' : ''; ?>
                                       class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700"><?php echo $skill; ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Custom Skills Section -->
                    <div class="border-t border-gray-200 pt-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Custom Skills:</h4>
                        <div id="custom-skills-container">
                            <?php
                            // Show existing custom skills
                            foreach ($currentSkills as $index => $skill) {
                                if (!in_array($skill, $predefinedSkills)) {
                                    $skillId = $index + 1;
                                    echo "
                                    <div class='flex items-center gap-3 mb-3 p-3 bg-gray-50 rounded-md' id='custom-skill-{$skillId}'>
                                        <div class='flex-1'>
                                            <input type='text' name='custom_skills[{$skillId}][name]' value='{$skill}'
                                                   class='w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm'>
                                        </div>
                                        <div class='flex items-center'>
                                            <input type='checkbox' name='custom_skills[{$skillId}][enabled]' checked
                                                   class='rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200'>
                                            <span class='ml-2 text-sm text-gray-700'>Enable</span>
                                        </div>
                                        <button type='button' onclick='removeCustomSkill({$skillId})'
                                                class='inline-flex items-center p-2 border border-transparent rounded-full text-red-400 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500'>
                                            <svg class='w-4 h-4' fill='none' stroke='currentColor' viewBox='0 0 24 24'>
                                                <path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M6 18L18 6M6 6l12 12'></path>
                                            </svg>
                                        </button>
                                    </div>";
                                }
                            }
                            ?>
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
                            <?php
                            $currentExperienceLevels = jsonToExperienceLevels($job['experience_levels']);
                            $predefinedExperienceLevels = ['Entry Level (0-1 years)', '1-2 years', '3-5 years', '5-10 years', '10+ years', 'Senior Level', 'Lead/Principal', 'No Experience Required'];
                            foreach ($predefinedExperienceLevels as $expLevel):
                            ?>
                            <label class="flex items-center">
                                <input type="checkbox" name="experience_levels[]" value="<?php echo $expLevel; ?>"
                                       <?php echo in_array($expLevel, $currentExperienceLevels) ? 'checked' : ''; ?>
                                       class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200">
                                <span class="ml-2 text-sm text-gray-700"><?php echo $expLevel; ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Custom Experience Levels Section -->
                    <div class="border-t border-gray-200 pt-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Custom Experience Levels:</h4>
                        <div id="custom-experience-container">
                            <?php
                            // Show existing custom experience levels
                            foreach ($currentExperienceLevels as $index => $expLevel) {
                                if (!in_array($expLevel, $predefinedExperienceLevels)) {
                                    $expId = $index + 1;
                                    echo "
                                    <div class='flex items-center gap-3 mb-3 p-3 bg-gray-50 rounded-md' id='custom-experience-{$expId}'>
                                        <div class='flex-1'>
                                            <input type='text' name='custom_experience[{$expId}][name]' value='{$expLevel}'
                                                   class='w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm'>
                                        </div>
                                        <div class='flex items-center'>
                                            <input type='checkbox' name='custom_experience[{$expId}][enabled]' checked
                                                   class='rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200'>
                                            <span class='ml-2 text-sm text-gray-700'>Enable</span>
                                        </div>
                                        <button type='button' onclick='removeCustomExperience({$expId})'
                                                class='inline-flex items-center p-2 border border-transparent rounded-full text-red-400 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500'>
                                            <svg class='w-4 h-4' fill='none' stroke='currentColor' viewBox='0 0 24 24'>
                                                <path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M6 18L18 6M6 6l12 12'></path>
                                            </svg>
                                        </button>
                                    </div>";
                                }
                            }
                            ?>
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
                    <a href="jobs.php"
                       class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                        Update Job
                    </button>
                </div>
            </form>
        </div>
    <script>
        let skillCounter = <?php echo count($currentSkills) + 1; ?>;
        let experienceCounter = <?php echo count($currentExperienceLevels) + 1; ?>;

        function addCustomSkill() {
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
            skillCounter++;
        }

        function removeCustomSkill(skillId) {
            const skillDiv = document.getElementById(`custom-skill-${skillId}`);
            if (skillDiv) {
                skillDiv.remove();
            }
        }

        function addCustomExperience() {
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
            experienceCounter++;
        }

        function removeCustomExperience(experienceId) {
            const experienceDiv = document.getElementById(`custom-experience-${experienceId}`);
            if (experienceDiv) {
                experienceDiv.remove();
            }
        }
    </script>
