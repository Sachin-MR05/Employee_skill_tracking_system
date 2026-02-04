-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 02, 2025 at 01:24 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `employee_skill_tracking`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `training_id` int(11) DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `user_id`, `training_id`, `attendance_date`, `status`) VALUES
(1, 3, 1, '2024-01-01', 'Present'),
(2, 3, 1, '2024-01-02', 'Present'),
(3, 3, 1, '2024-01-03', 'Absent'),
(4, 3, 1, '2024-01-04', 'Present'),
(5, 4, 2, '2024-02-01', 'Present'),
(6, 4, 2, '2024-02-02', 'Present'),
(7, 4, 2, '2024-02-03', 'Absent'),
(8, 3, 1, '2025-05-03', 'Present'),
(9, 3, 3, '2025-05-09', 'Present'),
(10, 3, 3, '2025-05-10', 'Present'),
(11, 3, 3, '2025-05-11', 'Present'),
(12, 6, 8, '2025-05-28', 'Present'),
(13, 3, 8, '2025-05-28', 'Present'),
(14, 3, 10, '2025-05-28', 'Present');

--
-- Triggers `attendance`
--
DELIMITER $$
CREATE TRIGGER `update_course_completion` AFTER INSERT ON `attendance` FOR EACH ROW BEGIN
  DECLARE total_days INT;
  DECLARE attended_days INT;
  DECLARE attendance_percentage DECIMAL(5,2);

  -- Total training days
  SELECT DATEDIFF(End_Date, Start_Date) + 1 INTO total_days
  FROM training_programs
  WHERE Training_ID = NEW.training_id;

  -- Attended days
  SELECT COUNT(*) INTO attended_days
  FROM attendance
  WHERE user_id = NEW.user_id AND training_id = NEW.training_id AND status = 'Present';

  -- Calculate attendance percentage
  SET attendance_percentage = (attended_days / total_days) * 100;

  -- Insert or update course_completion table
  INSERT INTO course_completion (user_id, training_id, attendance_percentage, completion_status, certification_status, completion_date)
  VALUES (
    NEW.user_id,
    NEW.training_id,
    attendance_percentage,
    CASE WHEN attendance_percentage >= 70 THEN 'Completed' ELSE 'Incomplete' END,
    CASE WHEN attendance_percentage >= 70 THEN 'Eligible' ELSE 'Not Eligible' END,
    (SELECT End_Date FROM training_programs WHERE Training_ID = NEW.training_id)
  )
  ON DUPLICATE KEY UPDATE
    attendance_percentage = attendance_percentage,
    completion_status = CASE WHEN attendance_percentage >= 70 THEN 'Completed' ELSE 'Incomplete' END,
    certification_status = CASE WHEN attendance_percentage >= 70 THEN 'Eligible' ELSE 'Not Eligible' END;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `training_id` int(11) NOT NULL,
  `certificate_id` varchar(20) NOT NULL,
  `issue_date` date NOT NULL,
  `employee_name` varchar(100) NOT NULL,
  `program_name` varchar(100) NOT NULL,
  `download_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `certificates`
--

INSERT INTO `certificates` (`id`, `user_id`, `training_id`, `certificate_id`, `issue_date`, `employee_name`, `program_name`, `download_count`, `created_at`) VALUES
(1, 3, 3, '910E8124', '2025-05-23', 'John Doe', 'Database Management system', 8, '2025-05-23 15:33:49');

--
-- Triggers `certificates`
--
DELIMITER $$
CREATE TRIGGER `update_certificate_download_count` AFTER UPDATE ON `certificates` FOR EACH ROW BEGIN
    -- This trigger can be used to track download statistics
    -- You can add logic here if needed
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `course_completion`
--

CREATE TABLE `course_completion` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `training_id` int(11) DEFAULT NULL,
  `attendance_percentage` decimal(5,2) DEFAULT 0.00,
  `completion_status` varchar(20) DEFAULT NULL,
  `certification_status` varchar(20) DEFAULT NULL,
  `completion_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_completion`
--

INSERT INTO `course_completion` (`id`, `user_id`, `training_id`, `attendance_percentage`, `completion_status`, `certification_status`, `completion_date`) VALUES
(1, 3, 1, 40.00, 'Incomplete', 'Not Eligible', '2024-01-10'),
(5, 4, 2, 40.00, 'Incomplete', 'Not Eligible', '2024-02-05'),
(14, 3, 3, 100.00, 'Completed', 'Eligible', '2025-05-11'),
(17, 6, 8, 50.00, 'Incomplete', 'Not Eligible', '2025-05-29'),
(18, 3, 8, 50.00, 'Incomplete', 'Not Eligible', '2025-05-29'),
(19, 3, 10, 50.00, 'Incomplete', 'Not Eligible', '2025-05-29');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `Employee_ID` int(11) NOT NULL,
  `User_ID` int(11) DEFAULT NULL,
  `Name` varchar(100) NOT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `Email` varchar(100) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `Department` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `employment_status` enum('Full-time','Part-time','Contract','Intern') DEFAULT NULL,
  `photo_filename` varchar(255) DEFAULT NULL,
  `HR_Manager_ID` int(11) DEFAULT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `Joining_Date` date DEFAULT NULL,
  `Created_At` datetime DEFAULT current_timestamp(),
  `hire_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`Employee_ID`, `User_ID`, `Name`, `gender`, `Email`, `date_of_birth`, `address`, `city`, `state`, `postal_code`, `country`, `Department`, `position`, `salary`, `employment_status`, `photo_filename`, `HR_Manager_ID`, `Phone`, `emergency_contact_name`, `emergency_contact_phone`, `Joining_Date`, `Created_At`, `hire_date`) VALUES
(1, 3, 'John Doe', '', 'john@example.com', '2000-01-01', 'karur', 'karur', 'tamil nadu', '639007', 'india', 'IT', NULL, NULL, NULL, '3_1748447259_WhatsApp Image 2025-05-09 at 20.51.07_9e57e845.jpg', 1, '1234567890', 'name', 'name', '2023-01-10', '2025-05-03 20:09:24', NULL),
(2, 4, 'Jane Smith', NULL, 'jane@example.com', NULL, NULL, NULL, NULL, NULL, NULL, 'HR', NULL, NULL, NULL, NULL, 1, '2345678901', NULL, NULL, '2023-03-15', '2025-05-03 20:09:24', NULL),
(4, NULL, 'Alice Johnson', NULL, 'alice@example.com', NULL, NULL, NULL, NULL, NULL, NULL, 'IT', NULL, NULL, NULL, NULL, 2, NULL, NULL, NULL, NULL, '2025-05-03 22:16:25', NULL),
(6, 6, 'Dhareesh', '', 'dhareesh@gmail.com', NULL, '', '', '', '', '', 'aiml', NULL, NULL, NULL, '6_1748422036_dhareesh.jpg', 2, '1234567890', '', '', '2025-05-28', '2025-05-28 14:05:20', NULL),
(8, 8, 'PRATHISH', NULL, 'alice@example.com', NULL, NULL, NULL, NULL, NULL, NULL, 'aiml', NULL, NULL, NULL, NULL, 2, '1234567890', NULL, NULL, '2025-05-28', '2025-05-28 22:39:53', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `training_id` int(11) DEFAULT NULL,
  `enrollment_date` date DEFAULT NULL,
  `attendance_percentage` float DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`id`, `user_id`, `training_id`, `enrollment_date`, `attendance_percentage`) VALUES
(1, 3, 1, '2023-12-25', 80),
(2, 4, 2, '2024-01-25', 75),
(3, 3, 3, '2025-05-09', 0),
(4, 6, 8, '2025-05-28', 0),
(5, 3, 8, '2025-05-28', 0),
(6, 3, 10, '2025-05-28', 0);

-- --------------------------------------------------------

--
-- Table structure for table `hr`
--

CREATE TABLE `hr` (
  `HR_ID` int(11) NOT NULL,
  `User_ID` int(11) DEFAULT NULL,
  `Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Department` varchar(100) DEFAULT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `employment_status` varchar(50) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `photo_filename` varchar(255) DEFAULT NULL,
  `Created_At` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hr`
--

INSERT INTO `hr` (`HR_ID`, `User_ID`, `Name`, `Email`, `Department`, `Phone`, `gender`, `date_of_birth`, `address`, `city`, `state`, `postal_code`, `country`, `emergency_contact_name`, `emergency_contact_phone`, `position`, `employment_status`, `joining_date`, `photo_filename`, `Created_At`) VALUES
(1, 2, 'Alice HR', 'alice.hr@example.com', 'Human Resources', '9876543210', 'Female', '1985-07-15', '123 HR Street', 'HR City', 'HR State', '12345', 'United States', 'Emergency Contact', '9876543210', 'HR Manager', 'Full-time', '2022-01-01', 'hr_2_1748447565.jpg', '2025-05-03 20:09:57');

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `performance_reviews`
--

CREATE TABLE `performance_reviews` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `hr_manager_id` int(11) DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `performance_rating` int(11) DEFAULT NULL CHECK (`performance_rating` between 1 and 5),
  `comments` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `Report_ID` int(11) NOT NULL,
  `User_ID` int(11) DEFAULT NULL,
  `Report_Type` varchar(100) DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `Status` enum('Pending','Completed','Reviewed') DEFAULT 'Pending',
  `Created_At` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`Report_ID`, `User_ID`, `Report_Type`, `Description`, `Status`, `Created_At`) VALUES
(1, 3, 'Training Feedback', 'The Python Bootcamp was very informative', 'Completed', '2025-05-03 20:14:25'),
(2, 4, 'Skill Request', 'Need advanced leadership training', 'Pending', '2025-05-03 20:14:25');

-- --------------------------------------------------------

--
-- Table structure for table `trainings_attendance`
--

CREATE TABLE `trainings_attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainings_attendance`
--

INSERT INTO `trainings_attendance` (`id`, `user_id`, `title`) VALUES
(1, 3, 'Python Bootcamp'),
(2, 4, 'Soft Skills Workshop');

-- --------------------------------------------------------

--
-- Table structure for table `training_enrollments`
--

CREATE TABLE `training_enrollments` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `training_program_id` int(11) DEFAULT NULL,
  `hr_manager_id` int(11) DEFAULT NULL,
  `enrollment_date` date DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `status` enum('Upcoming','In Progress','Completed','Cancelled') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `training_programs`
--

CREATE TABLE `training_programs` (
  `Training_ID` int(11) NOT NULL,
  `Program_Name` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL,
  `Start_Date` date DEFAULT NULL,
  `End_Date` date DEFAULT NULL,
  `skills` text NOT NULL,
  `creator_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `training_programs`
--

INSERT INTO `training_programs` (`Training_ID`, `Program_Name`, `Description`, `Start_Date`, `End_Date`, `skills`, `creator_id`) VALUES
(1, 'Python Bootcamp', 'An intensive Python training program', '2024-01-01', '2024-01-10', 'Python, OOP', 2),
(2, 'Soft Skills Workshop', 'Improve communication and team collaboration', '2024-02-01', '2024-02-05', 'Communication, Teamwork', 2),
(3, 'Database Management system', 'It helps you to learn fully about the dbms', '2025-05-09', '2025-05-11', 'DBMS', 2),
(4, 'python', 'learn python in 2 days', '2025-05-12', '2025-05-13', 'Python', 2),
(8, 'full stack', '11', '2025-05-28', '2025-05-29', 'c', 2),
(10, 'full stack', 'FULL STACK', '2025-05-28', '2025-05-29', 'Communication', 2);

-- --------------------------------------------------------

--
-- Table structure for table `training_skills`
--

CREATE TABLE `training_skills` (
  `id` int(11) NOT NULL,
  `training_id` int(11) DEFAULT NULL,
  `skill_name` varchar(255) DEFAULT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `training_skills`
--

INSERT INTO `training_skills` (`id`, `training_id`, `skill_name`, `user_id`) VALUES
(1, 1, 'Python', 3),
(2, 1, 'OOP', 3),
(3, 2, 'Communication', 4),
(4, 2, 'Teamwork', 4),
(9, 8, 'c', 0),
(12, 10, 'Communication', 0),
(13, 10, 'HTML', 0);

-- --------------------------------------------------------

--
-- Table structure for table `training_videos`
--

CREATE TABLE `training_videos` (
  `id` int(11) NOT NULL,
  `training_id` int(11) NOT NULL,
  `day_number` int(11) NOT NULL,
  `training_date` date NOT NULL,
  `video_filename` varchar(255) NOT NULL,
  `video_title` varchar(200) DEFAULT NULL,
  `video_description` text DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `duration` time DEFAULT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `view_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `training_videos`
--

INSERT INTO `training_videos` (`id`, `training_id`, `day_number`, `training_date`, `video_filename`, `video_title`, `video_description`, `file_size`, `duration`, `upload_date`, `is_active`, `view_count`) VALUES
(1, 8, 1, '2025-05-28', '8_day1_1748418988.mp4', '1', '1', 43224, NULL, '2025-05-28 07:56:28', 1, 0),
(2, 8, 2, '2025-05-29', '8_day2_1748419004.mp4', '1', '1', 43224, NULL, '2025-05-28 07:56:44', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `User_ID` int(11) NOT NULL,
  `Username` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Role` enum('Admin','HR','Employee') NOT NULL,
  `status` enum('pending','approved') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`User_ID`, `Username`, `Password`, `Role`, `status`) VALUES
(1, 'admin1', '$2y$10$63LirdjqEnju6QgDjKAwsOX45LOhJLk7uazDHzrOsdX6gJVm2BgXW', 'Admin', 'approved'),
(2, 'hr1', '$2y$10$I1GodT8HpqhL2NU6tm7fcOhTiDG/LmyXipD2q1KzD3nUhNFw0l2eW', 'HR', 'approved'),
(3, 'emp1', '$2y$10$0E9UTlHgdhzJyq5sMleJoOe.oW62w3OxRi95U0SnEQjcbTfA5d3/G', 'Employee', 'approved'),
(4, 'emp2', 'emppass2', 'Employee', 'approved'),
(6, 'dhareesh', '$2y$10$IetgPV60jg9eU6sSM3M09ONeBpmAnqpAOAtLVNSn5shEi8.Q88EtG', 'Employee', 'approved'),
(8, 'PRATHISH', '$2y$10$mqN8OK4mptQk9h687cREre3LLpUcoctjihYxnGuchnaSzLkfkcSM2', 'Employee', 'approved');

-- --------------------------------------------------------

--
-- Table structure for table `users_skills`
--

CREATE TABLE `users_skills` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `skill_name` varchar(255) DEFAULT NULL,
  `usi` int(11) NOT NULL,
  `suid` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users_skills`
--

INSERT INTO `users_skills` (`id`, `user_id`, `skill_name`, `usi`, `suid`) VALUES
(1, 3, 'Python', 1, 1),
(2, 3, 'SQL', 2, 1),
(3, 4, 'Communication', 3, 2),
(4, 4, 'Conflict Resolution', 4, 2);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `training_id` (`training_id`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cert` (`user_id`,`training_id`),
  ADD UNIQUE KEY `certificate_id` (`certificate_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `training_id` (`training_id`);

--
-- Indexes for table `course_completion`
--
ALTER TABLE `course_completion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`training_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`Employee_ID`),
  ADD KEY `HR_Manager_ID` (`HR_Manager_ID`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `training_id` (`training_id`);

--
-- Indexes for table `hr`
--
ALTER TABLE `hr`
  ADD PRIMARY KEY (`HR_ID`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`Report_ID`);

--
-- Indexes for table `trainings_attendance`
--
ALTER TABLE `trainings_attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `training_enrollments`
--
ALTER TABLE `training_enrollments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `training_programs`
--
ALTER TABLE `training_programs`
  ADD PRIMARY KEY (`Training_ID`),
  ADD KEY `creator_id` (`creator_id`);

--
-- Indexes for table `training_skills`
--
ALTER TABLE `training_skills`
  ADD PRIMARY KEY (`id`),
  ADD KEY `training_id` (`training_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `training_videos`
--
ALTER TABLE `training_videos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `training_id` (`training_id`),
  ADD KEY `training_date` (`training_date`),
  ADD KEY `day_number` (`day_number`),
  ADD KEY `idx_training_day` (`training_id`,`day_number`),
  ADD KEY `idx_active_videos` (`is_active`,`training_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`User_ID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `course_completion`
--
ALTER TABLE `course_completion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `Employee_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `hr`
--
ALTER TABLE `hr`
  MODIFY `HR_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `Report_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `trainings_attendance`
--
ALTER TABLE `trainings_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `training_enrollments`
--
ALTER TABLE `training_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `training_programs`
--
ALTER TABLE `training_programs`
  MODIFY `Training_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `training_skills`
--
ALTER TABLE `training_skills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `training_videos`
--
ALTER TABLE `training_videos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `User_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `certificates`
--
ALTER TABLE `certificates`
  ADD CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`User_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`training_id`) REFERENCES `training_programs` (`Training_ID`) ON DELETE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`HR_Manager_ID`) REFERENCES `users` (`User_ID`);

--
-- Constraints for table `training_programs`
--
ALTER TABLE `training_programs`
  ADD CONSTRAINT `training_programs_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`User_ID`);

--
-- Constraints for table `training_videos`
--
ALTER TABLE `training_videos`
  ADD CONSTRAINT `training_videos_ibfk_1` FOREIGN KEY (`training_id`) REFERENCES `training_programs` (`Training_ID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
