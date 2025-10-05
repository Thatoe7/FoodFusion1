-- Phase 1: Database Normalization for User Roles

-- Step 1: Create the new 'roles' table
CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) UNIQUE NOT NULL
);

-- Step 2: Populate the 'roles' table with existing roles
INSERT INTO roles (role_name) VALUES ('user'), ('admin'), ('moderator');

-- Step 3: Add the 'role_id' column to the 'users' table
ALTER TABLE Users ADD COLUMN role_id INT;

-- Step 4: Update the 'users' table to set the 'role_id' based on the old 'role' column
UPDATE Users u
JOIN roles r ON u.role = r.role_name
SET u.role_id = r.role_id;

-- Step 5: Add a foreign key constraint
ALTER TABLE Users
ADD CONSTRAINT fk_users_role
FOREIGN KEY (role_id) REFERENCES roles(role_id);

-- Step 6: Remove the old 'role' column
ALTER TABLE Users DROP COLUMN role;
