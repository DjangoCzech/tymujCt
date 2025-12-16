-- Migration: Add activation_token column to users table
-- Run this if you already have the database created

USE `d388414_trainpl`;

ALTER TABLE `users` 
ADD COLUMN `activation_token` VARCHAR(64) NULL AFTER `is_active`;
