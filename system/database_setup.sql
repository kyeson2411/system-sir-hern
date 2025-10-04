-- Job Finder Database Setup
-- Run this script to create the jobfinder database and tables

CREATE DATABASE IF NOT EXISTS jobfinder;
USE jobfinder;

-- Users table for both admins and applicants
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'applicant') NOT NULL DEFAULT 'applicant',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Jobs table for job listings
CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(100) NOT NULL,
    salary VARCHAR(50) NOT NULL,
    requirements TEXT NOT NULL,
    skills JSON NULL, -- JSON array of skill options for checkboxes
    experience_levels JSON NULL, -- JSON array of experience level options for checkboxes
    date_posted TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Applications table for job applications
CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    job_id INT NOT NULL,
    experience_qualification TEXT NOT NULL, -- Applicant's experience and qualification description
    selected_skills JSON NULL, -- JSON array of selected skills by applicant
    selected_experience_level VARCHAR(50) NULL, -- Selected experience level by applicant
    date_applied TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'reviewed', 'accepted', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_application (user_id, job_id)
);

-- Insert default admin user (username: admin, password: 123)
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@jobfinder.com', MD5('123'), 'admin');

-- Insert some sample jobs for testing
INSERT INTO jobs (title, description, location, salary, requirements, skills, experience_levels) VALUES
('Software Developer', 'We are looking for a skilled software developer to join our team. You will be responsible for developing web applications using modern technologies.', 'New York, NY', '$80,000 - $120,000', 'Bachelor\'s degree in Computer Science, 3+ years experience', '["PHP", "JavaScript", "MySQL", "HTML/CSS", "Git", "Agile Development"]', '["1-2 years", "3-5 years", "5-10 years", "10+ years"]'),
('Marketing Manager', 'Join our marketing team to develop and execute marketing strategies. You will work closely with the sales team to drive business growth.', 'Los Angeles, CA', '$70,000 - $90,000', 'Bachelor\'s degree in Marketing or related field, 5+ years experience', '["Digital Marketing", "SEO/SEM", "Content Strategy", "Analytics", "Social Media", "Project Management"]', '["3-5 years", "5-10 years", "10+ years"]'),
('Data Analyst', 'We need a data analyst to help us make data-driven decisions. You will analyze business data and create reports for management.', 'Chicago, IL', '$60,000 - $80,000', 'Bachelor\'s degree in Statistics or related field, 2+ years experience', '["Excel", "SQL", "Python", "Tableau", "Statistics", "Data Visualization"]', '["1-2 years", "3-5 years", "5-10 years"]');

-- Insert some sample applications for testing (with new fields)
INSERT INTO applications (user_id, job_id, experience_qualification, selected_skills, selected_experience_level, status) VALUES
(1, 1, 'I have 4 years of experience in web development using PHP, JavaScript, and MySQL. I\'ve worked on several e-commerce projects and have strong problem-solving skills.', '["PHP", "JavaScript", "MySQL", "HTML/CSS"]', '3-5 years', 'pending'),
(1, 2, 'I have 3 years of experience in digital marketing with a focus on social media campaigns and content creation. I have a proven track record of increasing brand engagement.', '["Digital Marketing", "Content Strategy", "Social Media"]', '3-5 years', 'reviewed');
