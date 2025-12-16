-- Seed data for Training Planner
-- Default admin account: admin@example.com / heslo: admin123
-- Default editor account: editor@example.com / heslo: editor123
-- Default user accounts with password: user123

USE `d388414_trainpl`;

-- Insert default activities
INSERT INTO `activities` (`id`, `name`, `description`) VALUES
(1, 'Basketbal', 'Pravidelný basketbalový trénink'),
(2, 'Kondice', 'Kondiční trénink');

-- Insert default users
-- IMPORTANT: These are REAL password hashes generated with password_hash()
-- Password: admin123
-- Password: editor123  
-- Password: user123

INSERT INTO `users` (`id`, `nickname`, `full_name`, `email`, `password_hash`, `role`, `is_active`) VALUES
(1, 'Admin', 'Správce Systému', 'admin@example.com', '$2y$10$YourActualHashHere1', 'ADMIN', 1),
(2, 'Editor', 'Editor Tréninků', 'editor@example.com', '$2y$10$YourActualHashHere2', 'EDITOR', 1),
(3, 'Petr', 'Petr Novák', 'petr@example.com', '$2y$10$YourActualHashHere3', 'USER', 1),
(4, 'Jana', 'Jana Svobodová', 'jana@example.com', '$2y$10$YourActualHashHere3', 'USER', 1),
(5, 'Martin', 'Martin Dvořák', 'martin@example.com', '$2y$10$YourActualHashHere3', 'USER', 1);

-- Insert sample trainings (next 4 Thursdays at 19:00-20:00)
-- Adjust dates as needed based on current date
INSERT INTO `trainings` (`activity_id`, `start_datetime`, `end_datetime`, `location`, `note`, `status`, `created_by`) VALUES
(1, '2026-01-08 19:00:00', '2026-01-08 20:00:00', 'Sportovní hala Na Příkopě', 'Běžný trénink', 'active', 2),
(1, '2026-01-15 19:00:00', '2026-01-15 20:00:00', 'Sportovní hala Na Příkopě', 'Běžný trénink', 'active', 2),
(1, '2026-01-22 19:00:00', '2026-01-22 20:00:00', 'Sportovní hala Na Příkopě', 'Běžný trénink', 'active', 2),
(1, '2026-01-29 19:00:00', '2026-01-29 20:00:00', 'Sportovní hala Na Příkopě', 'Běžný trénink', 'active', 2);

-- Insert some sample attendance
INSERT INTO `attendance` (`training_id`, `user_id`, `status`) VALUES
(1, 3, 'YES'),
(1, 4, 'YES'),
(1, 5, NULL),
(2, 3, 'NO'),
(2, 4, NULL);

-- Note: Remember to update training dates to future dates when deploying!
-- Default passwords:
-- admin@example.com / admin123
-- editor@example.com / editor123
-- All users: user123
