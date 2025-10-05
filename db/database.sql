-- ============================================
-- FoodFusion Database Schema - NORMALIZED VERSION
-- Enhanced with proper normalization, indexing, and constraints
-- ============================================

-- Drop existing tables in dependency order
DROP TABLE IF EXISTS Recipe_Ratings;
DROP TABLE IF EXISTS Recipe_Favorites;
DROP TABLE IF EXISTS Comments;
DROP TABLE IF EXISTS Recipe_Steps;
DROP TABLE IF EXISTS Recipe_Ingredients;
DROP TABLE IF EXISTS Community_Posts;
DROP TABLE IF EXISTS Recipes;
DROP TABLE IF EXISTS User_Login_Attempts;
DROP TABLE IF EXISTS Contacts;
DROP TABLE IF EXISTS Events;
DROP TABLE IF EXISTS Resources;
DROP TABLE IF EXISTS Recipe_Categories;
DROP TABLE IF EXISTS Dietary_Types;
DROP TABLE IF EXISTS Cuisine_Types;
DROP TABLE IF EXISTS Ingredients;
DROP TABLE IF EXISTS Users;

-- ============================================
-- LOOKUP TABLES (for normalization)
-- ============================================

-- 1. Cuisine Types (normalized from varchar field)
CREATE TABLE Cuisine_Types (
    cuisine_id INT AUTO_INCREMENT PRIMARY KEY,
    cuisine_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Dietary Types (normalized from varchar field)
CREATE TABLE Dietary_Types (
    dietary_id INT AUTO_INCREMENT PRIMARY KEY,
    dietary_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Ingredients Master List (for consistency)
CREATE TABLE Ingredients (
    ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
    ingredient_name VARCHAR(100) UNIQUE NOT NULL,
    category VARCHAR(50), -- e.g., 'protein', 'vegetable', 'spice'
    unit_type VARCHAR(20), -- e.g., 'weight', 'volume', 'count'
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Recipe Categories (for better organization)
CREATE TABLE Recipe_Categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Roles Table
CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) UNIQUE NOT NULL
);

-- ============================================
-- MAIN TABLES
-- ============================================

-- 5. Enhanced Users Table
CREATE TABLE Users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role_id INT,
    profile_image VARCHAR(255),
    bio TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    failed_login_attempts INT DEFAULT 0,
    account_locked_until TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id),
    
    INDEX idx_email (email),
    INDEX idx_username (username),
    INDEX idx_active (is_active)
);

-- 6. User Login Attempts (security tracking)
CREATE TABLE User_Login_Attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    ip_address VARCHAR(45),
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    success BOOLEAN DEFAULT FALSE,
    user_agent TEXT,
    
    CONSTRAINT fk_login_attempts_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    INDEX idx_user_attempts (user_id, attempted_at),
    INDEX idx_ip_attempts (ip_address, attempted_at)
);

-- 7. Enhanced Recipes Table
CREATE TABLE Recipes (
    recipe_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(150) UNIQUE NOT NULL, -- for SEO-friendly URLs
    description TEXT,
    image_url VARCHAR(255),
    cuisine_id INT,
    dietary_id INT,
    category_id INT,
    difficulty ENUM('Easy','Medium','Hard') NOT NULL,
    servings INT NOT NULL DEFAULT 1,
    prep_time INT NOT NULL, -- in minutes
    cook_time INT NOT NULL, -- in minutes
    total_time INT GENERATED ALWAYS AS (prep_time + cook_time) STORED,
    user_id INT,
    is_featured BOOLEAN DEFAULT FALSE,
    is_published BOOLEAN DEFAULT TRUE,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_recipes_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE SET NULL,
    CONSTRAINT fk_recipes_cuisine FOREIGN KEY (cuisine_id) REFERENCES Cuisine_Types(cuisine_id) ON DELETE SET NULL,
    CONSTRAINT fk_recipes_dietary FOREIGN KEY (dietary_id) REFERENCES Dietary_Types(dietary_id) ON DELETE SET NULL,
    CONSTRAINT fk_recipes_category FOREIGN KEY (category_id) REFERENCES Recipe_Categories(category_id) ON DELETE SET NULL,
    
    INDEX idx_cuisine (cuisine_id),
    INDEX idx_dietary (dietary_id),
    INDEX idx_difficulty (difficulty),
    INDEX idx_featured (is_featured),
    INDEX idx_published (is_published),
    INDEX idx_total_time (total_time),
    INDEX idx_slug (slug)
);

-- 8. Enhanced Recipe Ingredients
CREATE TABLE Recipe_Ingredients (
    recipe_ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    ingredient_id INT NOT NULL,
    quantity DECIMAL(8,2) NOT NULL,
    unit VARCHAR(20) NOT NULL, -- e.g., 'g', 'ml', 'cups', 'pieces'
    preparation_notes VARCHAR(100), -- e.g., 'chopped', 'diced', 'optional'
    ingredient_order INT DEFAULT 1,
    
    CONSTRAINT fk_recipe_ingredients_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE CASCADE,
    CONSTRAINT fk_recipe_ingredients_ingredient FOREIGN KEY (ingredient_id) REFERENCES Ingredients(ingredient_id) ON DELETE RESTRICT,
    
    UNIQUE KEY unique_recipe_ingredient (recipe_id, ingredient_id),
    INDEX idx_recipe_order (recipe_id, ingredient_order)
);

-- 9. Enhanced Recipe Steps
CREATE TABLE Recipe_Steps (
    step_id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    step_number INT NOT NULL,
    instruction TEXT NOT NULL,
    image_url VARCHAR(255), -- optional step image
    estimated_time INT, -- time for this step in minutes
    
    CONSTRAINT fk_steps_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_recipe_step (recipe_id, step_number),
    INDEX idx_recipe_steps (recipe_id, step_number)
);

-- 10. Enhanced Community Posts
CREATE TABLE Community_Posts (
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    image_url VARCHAR(255),
    recipe_id INT, -- optional link to a recipe
    is_published BOOLEAN DEFAULT TRUE,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_posts_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE SET NULL,
    
    INDEX idx_user_posts (user_id),
    INDEX idx_published (is_published),
    INDEX idx_created (created_at)
);
CREATE TABLE post_likes (
    like_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_post_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_post FOREIGN KEY (post_id) REFERENCES Community_Posts(post_id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (user_id, post_id) -- each user can only like once
);


-- 11. Enhanced Comments
CREATE TABLE Comments (
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT,
    recipe_id INT,
    user_id INT NOT NULL,
    parent_comment_id INT, -- for nested comments/replies
    comment_text TEXT NOT NULL,
    is_approved BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES Community_Posts(post_id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_parent FOREIGN KEY (parent_comment_id) REFERENCES Comments(comment_id) ON DELETE CASCADE,
    
    -- Ensure comment is on either a post or recipe, not both
    CONSTRAINT chk_comment_target CHECK (
        (post_id IS NOT NULL AND recipe_id IS NULL) OR 
        (post_id IS NULL AND recipe_id IS NOT NULL)
    ),
    
    INDEX idx_post_comments (post_id),
    INDEX idx_recipe_comments (recipe_id),
    INDEX idx_user_comments (user_id),
    INDEX idx_parent_comments (parent_comment_id)
);

-- 12. Recipe Ratings (new feature)
CREATE TABLE Recipe_Ratings (
    rating_id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_ratings_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE CASCADE,
    CONSTRAINT fk_ratings_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_user_recipe_rating (recipe_id, user_id),
    INDEX idx_recipe_ratings (recipe_id)
);

-- 13. Recipe Favorites (new feature)
CREATE TABLE Recipe_Favorites (
    favorite_id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_favorites_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE CASCADE,
    CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_user_recipe_favorite (recipe_id, user_id),
    INDEX idx_user_favorites (user_id)
);


DROP TABLE IF EXISTS Events;

CREATE TABLE Events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, -- Added: who created the event
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(150) UNIQUE NOT NULL,
    description TEXT,
    full_description TEXT, -- Added: for detailed view
    event_date DATE NOT NULL,
    start_time TIME,
    end_time TIME,
    location VARCHAR(255),
    max_participants INT,
    current_participants INT DEFAULT 0,
    price DECIMAL(10,2) DEFAULT 0.00,
    image_url VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_events_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    
    INDEX idx_event_date (event_date),
    INDEX idx_active_events (is_active),
    INDEX idx_slug (slug),
    INDEX idx_user_events (user_id)
);
-- 15. Enhanced Resources
CREATE TABLE resource_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL
);

CREATE TABLE resource_types (
    type_id INT AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(100) NOT NULL
);


CREATE TABLE resources (
    resource_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, -- links to uploader/author
    title VARCHAR(255) NOT NULL,
    description TEXT,
    file_path VARCHAR(255),  -- or external URL
    category_id INT NOT NULL,
    type_id INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (category_id) REFERENCES resource_categories(category_id),
    FOREIGN KEY (type_id) REFERENCES resource_types(type_id)
);


-- 16. Enhanced Contacts
CREATE TABLE Contacts (
    contact_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'in_progress', 'resolved', 'closed') DEFAULT 'new',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    assigned_to INT, -- admin user who handles this
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_contacts_assigned FOREIGN KEY (assigned_to) REFERENCES Users(user_id) ON DELETE SET NULL,
    
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_submitted_date (submitted_at)
);

-- ============================================
-- VIEWS FOR COMMON QUERIES
-- ============================================

-- Recipe summary view with ratings
CREATE VIEW Recipe_Summary AS
SELECT 
    r.recipe_id,
    r.title,
    r.slug,
    r.description,
    r.image_url,
    ct.cuisine_name,
    dt.dietary_name,
    rc.category_name,
    r.difficulty,
    r.servings,
    r.prep_time,
    r.cook_time,
    r.total_time,
    r.view_count,
    r.is_featured,
    CONCAT(u.first_name, ' ', u.last_name) as author_name,
    AVG(rt.rating) as average_rating,
    COUNT(rt.rating_id) as rating_count,
    COUNT(rf.favorite_id) as favorite_count,
    r.created_at,
    r.updated_at
FROM Recipes r
LEFT JOIN Users u ON r.user_id = u.user_id
LEFT JOIN Cuisine_Types ct ON r.cuisine_id = ct.cuisine_id
LEFT JOIN Dietary_Types dt ON r.dietary_id = dt.dietary_id
LEFT JOIN Recipe_Categories rc ON r.category_id = rc.category_id
LEFT JOIN Recipe_Ratings rt ON r.recipe_id = rt.recipe_id
LEFT JOIN Recipe_Favorites rf ON r.recipe_id = rf.recipe_id
WHERE r.is_published = TRUE
GROUP BY r.recipe_id;

DROP VIEW IF EXISTS Recipe_Summary;

CREATE VIEW Recipe_Summary AS
SELECT 
    r.recipe_id,
    r.title,
    r.slug,
    r.description,
    r.image_url,
    ct.cuisine_name,
    dt.dietary_name,
    rc.category_name,
    r.difficulty,
    r.servings,
    r.prep_time,
    r.cook_time,
    r.total_time,
    r.view_count,
    r.is_featured,
    CONCAT(u.first_name, ' ', u.last_name) as author_name,
    u.username,
    AVG(rt.rating) as average_rating,
    COUNT(DISTINCT rt.rating_id) as rating_count,
    COUNT(DISTINCT rf.favorite_id) as favorite_count,
    r.created_at,
    r.updated_at
FROM Recipes r
LEFT JOIN Users u ON r.user_id = u.user_id
LEFT JOIN Cuisine_Types ct ON r.cuisine_id = ct.cuisine_id
LEFT JOIN Dietary_Types dt ON r.dietary_id = dt.dietary_id
LEFT JOIN Recipe_Categories rc ON r.category_id = rc.category_id
LEFT JOIN Recipe_Ratings rt ON r.recipe_id = rt.recipe_id
LEFT JOIN Recipe_Favorites rf ON r.recipe_id = rf.recipe_id
WHERE r.is_published = TRUE
GROUP BY r.recipe_id, r.title, r.slug, r.description, r.image_url,
         ct.cuisine_name, dt.dietary_name, rc.category_name,
         r.difficulty, r.servings, r.prep_time, r.cook_time, r.total_time,
         r.view_count, r.is_featured, u.first_name, u.last_name, u.username,
         r.created_at, r.updated_at;



-- User activity summary
CREATE VIEW User_Activity_Summary AS
SELECT 
    u.user_id,
    u.username,
    CONCAT(u.first_name, ' ', u.last_name) as full_name,
    r.role_name,
    COUNT(DISTINCT r.recipe_id) as recipes_created,
    COUNT(DISTINCT cp.post_id) as posts_created,
    COUNT(DISTINCT c.comment_id) as comments_made,
    COUNT(DISTINCT rt.rating_id) as ratings_given,
    u.created_at as member_since
FROM Users u
LEFT JOIN roles r ON u.role_id = r.role_id
LEFT JOIN Recipes r ON u.user_id = r.user_id
LEFT JOIN Community_Posts cp ON u.user_id = cp.user_id
LEFT JOIN Comments c ON u.user_id = c.user_id
LEFT JOIN Recipe_Ratings rt ON u.user_id = rt.user_id
WHERE u.is_active = TRUE
GROUP BY u.user_id;

-- ============================================
-- TRIGGERS FOR DATA CONSISTENCY
-- ============================================

DELIMITER //

-- Update recipe total time when prep or cook time changes
CREATE TRIGGER update_recipe_participants
AFTER INSERT ON Recipe_Ratings
FOR EACH ROW
BEGIN
    -- Could add logic here to update recipe popularity scores
    UPDATE Recipes 
    SET updated_at = CURRENT_TIMESTAMP 
    WHERE recipe_id = NEW.recipe_id;
END//

-- Prevent self-referencing comments
CREATE TRIGGER prevent_self_parent_comment
BEFORE INSERT ON Comments
FOR EACH ROW
BEGIN
    IF NEW.comment_id = NEW.parent_comment_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Comment cannot be its own parent';
    END IF;
END//

DELIMITER ;

-- ============================================
-- SAMPLE DATA FOR LOOKUP TABLES
-- ============================================

-- Cuisine Types
INSERT INTO Cuisine_Types (cuisine_name, description) VALUES
('Italian', 'Traditional Italian cuisine featuring pasta, pizza, and regional specialties'),
('Thai', 'Southeast Asian cuisine known for bold flavors and aromatic herbs'),
('Indian', 'Diverse cuisine from the Indian subcontinent with rich spices and curries'),
('Mexican', 'Traditional Mexican dishes with corn, beans, and chili peppers'),
('Japanese', 'Japanese cuisine emphasizing fresh ingredients and seasonal flavors'),
('Mediterranean', 'Cuisine from the Mediterranean region featuring olive oil and fresh vegetables'),
('Chinese', 'Traditional Chinese cooking with diverse regional styles'),
('French', 'Classic French cuisine known for refined techniques and rich flavors'),
('Greek', 'Traditional Greek cuisine with Mediterranean influences'),
('Korean', 'Korean cuisine featuring fermented foods and bold flavors'),
('Vietnamese', 'Fresh Vietnamese cuisine with aromatic herbs and light broths'),
('Moroccan', 'North African cuisine with aromatic spices and tagines'),
('International', 'Fusion and international dishes from various traditions');

-- Dietary Types
INSERT INTO Dietary_Types (dietary_name, description) VALUES
('Regular', 'No specific dietary restrictions'),
('Vegetarian', 'Plant-based diet excluding meat and fish'),
('Vegan', 'Plant-based diet excluding all animal products'),
('Gluten-Free', 'Diet excluding gluten-containing grains'),
('Keto', 'Low-carb, high-fat diet'),
('Paleo', 'Diet based on foods available to Paleolithic humans'),
('Dairy-Free', 'Diet excluding dairy products'),
('Low-Carb', 'Diet with reduced carbohydrate content'),
('Halal', 'Food prepared according to Islamic law'),
('Kosher', 'Food prepared according to Jewish dietary law');

-- Recipe Categories
INSERT INTO Recipe_Categories (category_name, description) VALUES
('Appetizers', 'Small dishes served before the main course'),
('Main Courses', 'Primary dishes of a meal'),
('Desserts', 'Sweet dishes served at the end of a meal'),
('Breakfast', 'Morning meal dishes'),
('Lunch', 'Midday meal dishes'),
('Dinner', 'Evening meal dishes'),
('Snacks', 'Light foods eaten between meals'),
('Beverages', 'Drinks and liquid refreshments'),
('Soups', 'Liquid dishes with vegetables, meat, or legumes'),
('Salads', 'Cold dishes with raw or cooked vegetables'),
('Sides', 'Dishes that accompany main courses'),
-- Breads
INSERT INTO roles (role_name) VALUES
('admin'),
('moderator'),
('user');

-- Common Ingredients
INSERT INTO Ingredients (ingredient_name, category, unit_type) VALUES
('Chicken breast', 'protein', 'weight'),
('Ground beef', 'protein', 'weight'),
('Salmon fillet', 'protein', 'weight'),
('Eggs', 'protein', 'count'),
('Tofu', 'protein', 'weight'),
('Rice', 'grain', 'weight'),
('Pasta', 'grain', 'weight'),
('Flour', 'grain', 'weight'),
('Onion', 'vegetable', 'count'),
('Garlic', 'vegetable', 'count'),
('Tomato', 'vegetable', 'count'),
('Bell pepper', 'vegetable', 'count'),
('Carrot', 'vegetable', 'count'),
('Potato', 'vegetable', 'count'),
('Broccoli', 'vegetable', 'weight'),
('Salt', 'seasoning', 'weight'),
('Black pepper', 'seasoning', 'weight'),
('Olive oil', 'fat', 'volume'),
('Butter', 'fat', 'weight'),
('Milk', 'dairy', 'volume'),
('Cheese', 'dairy', 'weight'),
('Yogurt', 'dairy', 'volume');





INSERT INTO `resource_categories` (`category_id`, `category_name`) VALUES
(1, 'Culinary'),
(2, 'Educational');

-- --------------------------------------------------------


INSERT INTO `resource_types` (`type_id`, `type_name`) VALUES
(1, 'PDF'),
(2, 'Video'),
(3, 'Infographic'),
(4, 'Tutorial'),
(5, 'Recipe Card');

-- Display completion message
SELECT 'Normalized database schema created successfully!' as Status;