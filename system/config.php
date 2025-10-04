<?php
// Database configuration
$servername = "localhost";
$username = "root"; // Default XAMPP username
$password = ""; // Default XAMPP password (empty)
$dbname = "jobfinder";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to avoid encoding issues
mysqli_set_charset($conn, "utf8");

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

// Function to hash password
function hashPassword($password) {
    return md5($password); // Using MD5 as requested (though bcrypt is more secure)
}

// Function to encode array to JSON for database storage
function skillsToJson($skills) {
    if (is_array($skills)) {
        return json_encode($skills);
    }
    return $skills; // Return as-is if already JSON string
}

// Function to decode JSON skills from database
function jsonToSkills($skillsJson) {
    if (empty($skillsJson)) {
        return array();
    }
    $decoded = json_decode($skillsJson, true);
    return is_array($decoded) ? $decoded : array();
}

// Function to check if a skill is selected in an array of selected skills
function isSkillSelected($selectedSkills, $skill) {
    return is_array($selectedSkills) && in_array($skill, $selectedSkills);
}

// Function to encode experience levels array to JSON for database storage
function experienceLevelsToJson($experienceLevels) {
    if (is_array($experienceLevels)) {
        return json_encode($experienceLevels);
    }
    return $experienceLevels; // Return as-is if already JSON string
}

// Function to decode JSON experience levels from database
function jsonToExperienceLevels($experienceLevelsJson) {
    if (empty($experienceLevelsJson)) {
        return array();
    }
    $decoded = json_decode($experienceLevelsJson, true);
    return is_array($decoded) ? $decoded : array();
}
?>
