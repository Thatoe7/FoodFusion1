-- ============================================
-- FoodFusion Database Schema - CORRECTED
-- Drop existing tables first to avoid conflicts
-- ============================================

-- Drop tables in reverse order (child tables first)
DROP TABLE IF EXISTS Comments;
DROP TABLE IF EXISTS Recipe_Steps;
DROP TABLE IF EXISTS Recipe_Ingredients;
DROP TABLE IF EXISTS Community_Posts;
DROP TABLE IF EXISTS Recipes;
DROP TABLE IF EXISTS Contacts;
DROP TABLE IF EXISTS Resources;
DROP TABLE IF EXISTS Events;
DROP TABLE IF EXISTS Users;

-- 1. Users Table
CREATE TABLE Users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Recipes Table (Fixed foreign key reference)
CREATE TABLE Recipes (
    recipe_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    cuisine_type VARCHAR(50),
    dietary_type VARCHAR(50),
    difficulty ENUM('Easy','Medium','Hard'),
    servings INT,
    prep_time INT,
    cook_time INT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recipes_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE SET NULL
);

-- 3. Recipe_Ingredients Table
CREATE TABLE Recipe_Ingredients (
    ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT,
    ingredient_name VARCHAR(100),
    quantity VARCHAR(50),
    CONSTRAINT fk_ingredients_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE CASCADE
);

-- 4. Recipe_Steps Table
CREATE TABLE Recipe_Steps (
    step_id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT,
    step_number INT,
    instruction TEXT,
    CONSTRAINT fk_steps_recipe FOREIGN KEY (recipe_id) REFERENCES Recipes(recipe_id) ON DELETE CASCADE
);

-- 5. Community_Posts Table
CREATE TABLE Community_Posts (
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(150),
    content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

-- 6. Comments Table
CREATE TABLE Comments (
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT,
    user_id INT,
    comment_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES Community_Posts(post_id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

-- 7. Resources Table
CREATE TABLE Resources (
    resource_id INT AUTO_INCREMENT PRIMARY KEY,
    resource_type ENUM('culinary','educational'),
    title VARCHAR(150),
    file_url VARCHAR(255),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 8. Events Table
CREATE TABLE Events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150),
    description TEXT,
    event_date DATE,
    image_url VARCHAR(255)
);

-- 9. Contacts Table
CREATE TABLE Contacts (
    contact_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100),
    subject VARCHAR(150),
    message TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- ============================================
-- FoodFusion Sample Data - Academic Project Ready
-- Comprehensive data for all tables
-- ============================================

-- 1. Sample Users (10 users for good variety)
INSERT INTO Users (first_name, last_name, email, password_hash, role) VALUES
('John', 'Doe', 'john.doe@foodfusion.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Sarah', 'Johnson', 'sarah.johnson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Marco', 'Rossi', 'marco.rossi@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Li', 'Wang', 'li.wang@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Maria', 'Garcia', 'maria.garcia@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Raj', 'Patel', 'raj.patel@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Emily', 'Brown', 'emily.brown@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('David', 'Kim', 'david.kim@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Anna', 'Mueller', 'anna.mueller@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('James', 'Wilson', 'james.wilson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- 2. Sample Recipes (15 diverse recipes)
INSERT INTO Recipes (title, description, image_url, cuisine_type, dietary_type, difficulty, servings, prep_time, cook_time, user_id) VALUES
('Classic Spaghetti Carbonara', 'Authentic Italian pasta dish with eggs, cheese, and pancetta', 'images/carbonara.jpg', 'Italian', 'Regular', 'Medium', 4, 15, 20, 3),
('Vegetarian Pad Thai', 'Thai stir-fried noodles with tofu and vegetables', 'images/pad-thai.jpg', 'Thai', 'Vegetarian', 'Medium', 2, 20, 15, 4),
('Chicken Tikka Masala', 'Creamy Indian curry with tender chicken pieces', 'images/tikka-masala.jpg', 'Indian', 'Regular', 'Hard', 6, 30, 45, 6),
('Vegan Buddha Bowl', 'Nutritious bowl with quinoa, vegetables, and tahini dressing', 'images/buddha-bowl.jpg', 'International', 'Vegan', 'Easy', 2, 25, 15, 7),
('Japanese Ramen', 'Rich tonkotsu ramen with chashu pork and soft-boiled egg', 'images/ramen.jpg', 'Japanese', 'Regular', 'Hard', 2, 45, 180, 8),
('Mediterranean Quinoa Salad', 'Fresh salad with quinoa, tomatoes, cucumber, and feta', 'images/quinoa-salad.jpg', 'Mediterranean', 'Vegetarian', 'Easy', 4, 15, 10, 2),
('Beef Tacos', 'Mexican street-style tacos with seasoned ground beef', 'images/beef-tacos.jpg', 'Mexican', 'Regular', 'Easy', 4, 10, 20, 5),
('Gluten-Free Chocolate Cake', 'Decadent chocolate cake made with almond flour', 'images/chocolate-cake.jpg', 'International', 'Gluten-Free', 'Medium', 8, 20, 35, 9),
('Greek Moussaka', 'Traditional layered casserole with eggplant and meat sauce', 'images/moussaka.jpg', 'Greek', 'Regular', 'Hard', 6, 45, 90, 3),
('Vietnamese Pho', 'Aromatic beef noodle soup with herbs and spices', 'images/pho.jpg', 'Vietnamese', 'Regular', 'Medium', 4, 30, 120, 4),
('Caprese Salad', 'Simple Italian salad with tomatoes, mozzarella, and basil', 'images/caprese.jpg', 'Italian', 'Vegetarian', 'Easy', 2, 10, 0, 2),
('Korean Bibimbap', 'Mixed rice bowl with vegetables, meat, and gochujang', 'images/bibimbap.jpg', 'Korean', 'Regular', 'Medium', 2, 25, 20, 8),
('Moroccan Tagine', 'Slow-cooked stew with lamb, apricots, and spices', 'images/tagine.jpg', 'Moroccan', 'Regular', 'Hard', 4, 20, 150, 6),
('Avocado Toast', 'Trendy breakfast with smashed avocado on sourdough', 'images/avocado-toast.jpg', 'International', 'Vegan', 'Easy', 1, 5, 5, 7),
('French Coq au Vin', 'Classic French chicken braised in red wine', 'images/coq-au-vin.jpg', 'French', 'Regular', 'Hard', 4, 30, 75, 9);

-- 3. Recipe Ingredients (Sample for first 5 recipes)
INSERT INTO Recipe_Ingredients (recipe_id, ingredient_name, quantity) VALUES
-- Carbonara ingredients
(1, 'Spaghetti', '400g'),
(1, 'Pancetta', '150g'),
(1, 'Eggs', '4 large'),
(1, 'Parmesan cheese', '100g grated'),
(1, 'Black pepper', '1 tsp'),
(1, 'Salt', 'to taste'),

-- Pad Thai ingredients
(2, 'Rice noodles', '200g'),
(2, 'Firm tofu', '150g'),
(2, 'Bean sprouts', '100g'),
(2, 'Carrots', '1 large, julienned'),
(2, 'Fish sauce', '2 tbsp'),
(2, 'Tamarind paste', '1 tbsp'),
(2, 'Brown sugar', '1 tbsp'),
(2, 'Peanuts', '50g crushed'),

-- Tikka Masala ingredients
(3, 'Chicken breast', '500g cubed'),
(3, 'Yogurt', '200ml'),
(3, 'Onions', '2 large'),
(3, 'Tomato puree', '400g'),
(3, 'Heavy cream', '200ml'),
(3, 'Garam masala', '2 tsp'),
(3, 'Turmeric', '1 tsp'),
(3, 'Ginger-garlic paste', '2 tbsp'),

-- Buddha Bowl ingredients
(4, 'Quinoa', '1 cup'),
(4, 'Sweet potato', '1 large, cubed'),
(4, 'Broccoli', '1 head'),
(4, 'Chickpeas', '1 can'),
(4, 'Avocado', '1 whole'),
(4, 'Tahini', '3 tbsp'),
(4, 'Lemon juice', '2 tbsp'),

-- Ramen ingredients
(5, 'Ramen noodles', '2 portions'),
(5, 'Pork belly', '300g'),
(5, 'Eggs', '2 whole'),
(5, 'Green onions', '3 stalks'),
(5, 'Miso paste', '2 tbsp'),
(5, 'Chicken stock', '1 liter');

-- 4. Recipe Steps (Sample for first 3 recipes)
INSERT INTO Recipe_Steps (recipe_id, step_number, instruction) VALUES
-- Carbonara steps
(1, 1, 'Bring a large pot of salted water to boil and cook spaghetti according to package directions.'),
(1, 2, 'While pasta cooks, fry pancetta in a large pan until crispy.'),
(1, 3, 'In a bowl, whisk together eggs, grated Parmesan, and black pepper.'),
(1, 4, 'Drain pasta, reserving 1 cup pasta water. Add hot pasta to pan with pancetta.'),
(1, 5, 'Remove from heat, add egg mixture, tossing quickly to create creamy sauce.'),
(1, 6, 'Add pasta water if needed to achieve desired consistency. Serve immediately.'),

-- Pad Thai steps
(2, 1, 'Soak rice noodles in warm water until soft, then drain.'),
(2, 2, 'Press tofu and cut into cubes. Pan-fry until golden on all sides.'),
(2, 3, 'Mix fish sauce, tamarind paste, and brown sugar in a small bowl.'),
(2, 4, 'Heat oil in wok, add noodles and sauce mixture, stir-fry for 2 minutes.'),
(2, 5, 'Add tofu, carrots, and bean sprouts. Continue stir-frying for 3-4 minutes.'),
(2, 6, 'Garnish with crushed peanuts and serve with lime wedges.'),

-- Tikka Masala steps
(3, 1, 'Marinate chicken in yogurt and spices for at least 30 minutes.'),
(3, 2, 'Grill or pan-fry marinated chicken until cooked through. Set aside.'),
(3, 3, 'In same pan, sauté onions until golden brown.'),
(3, 4, 'Add ginger-garlic paste and cook for 1 minute.'),
(3, 5, 'Add tomato puree, spices, and simmer for 15 minutes.'),
(3, 6, 'Add cooked chicken and cream. Simmer for 10 minutes until thick.'),
(3, 7, 'Garnish with fresh cilantro and serve with basmati rice.');

-- 5. Community Posts (8 diverse posts)
INSERT INTO Community_Posts (user_id, title, content) VALUES
(2, 'My Grandmother''s Secret Pasta Sauce', 'I finally got my Italian grandmother to share her secret pasta sauce recipe! The key is using San Marzano tomatoes and letting it simmer for at least 3 hours. She also adds a tiny bit of sugar to balance the acidity.'),
(5, 'Best Taco Tuesday Tips', 'After years of making tacos every Tuesday, here are my top tips: 1) Always warm your tortillas, 2) Layer ingredients in the right order, 3) Don''t overfill them! What are your favorite taco combinations?'),
(4, 'Vegan Baking Adventures', 'Just discovered aquafaba (chickpea liquid) as an egg substitute in baking! Made the fluffiest vegan pancakes yesterday. Has anyone tried using it in meringues?'),
(7, 'Spice Organization Hacks', 'Reorganized my spice cabinet using magnetic containers on the fridge door. Game changer! Now I can see everything and cooking is so much more efficient. Sharing photos in the comments.'),
(8, 'Korean Cooking Journey', 'Started learning Korean cuisine last month. Made kimchi from scratch - it''s fermenting beautifully! Next challenge: perfect Korean fried chicken. Any authentic recipe recommendations?'),
(6, 'Meal Prep Sunday Success', 'Prepped 5 days of healthy lunches in 2 hours! Buddha bowls with different protein sources. The key is cooking grains in bulk and having various toppings ready. Saves so much time during the week!'),
(3, 'Failed Soufflé Chronicles', 'Third attempt at chocolate soufflé and it collapsed again! I think I''m overbeating the egg whites. Any soufflé experts here with advice? Getting frustrated but won''t give up!'),
(9, 'Local Farmers Market Finds', 'Found the most amazing heirloom tomatoes at the farmers market today! Planning to make a simple caprese salad to let their flavor shine. Love supporting local farmers and getting the freshest ingredients.');

-- 6. Comments (15 comments for engagement)
INSERT INTO Comments (post_id, user_id, comment_text) VALUES
(1, 3, 'San Marzano tomatoes make such a difference! I grow my own basil too - adds amazing freshness.'),
(1, 6, 'Would love to try this recipe! How much sugar does she typically add?'),
(2, 7, 'Love taco Tuesday! I always add pickled jalapeños and fresh lime. Changes everything!'),
(2, 4, 'Carnitas are my go-to protein. Slow-cooked for 8 hours until it falls apart.'),
(3, 2, 'Aquafaba is amazing! I''ve used it in chocolate mousse with great results.'),
(3, 8, 'Yes! Aquafaba meringues work wonderfully. Just need to whip them longer than regular meringues.'),
(4, 5, 'Magnetic spice containers are brilliant! I did the same thing last year and love it.'),
(5, 4, 'Try Maangchi''s recipes on YouTube - she''s the Korean cooking queen!'),
(5, 7, 'Korean fried chicken is my weakness. Double frying is the secret to extra crispiness.'),
(6, 9, 'Meal prep is life! I do something similar with overnight oats for breakfast.'),
(7, 2, 'Don''t give up! Make sure your bowl is completely grease-free when whipping whites.'),
(7, 8, 'Temperature is crucial too - even opening the oven door can cause collapse.'),
(8, 3, 'Heirloom tomatoes are the best! Try them with good olive oil and flaky sea salt.'),
(8, 6, 'Nothing beats fresh, local produce. Your caprese salad sounds perfect!'),
(4, 9, 'I need to try this organization method. My spice cabinet is chaos right now!');

-- 7. Events (6 upcoming events)
INSERT INTO Events (title, description, event_date, image_url) VALUES
('Italian Cooking Masterclass', 'Learn to make fresh pasta, risotto, and tiramisu from Chef Marco', '2024-12-15', 'images/italian-class.jpg'),
('Vegan Holiday Baking Workshop', 'Create delicious plant-based holiday treats and desserts', '2024-12-18', 'images/vegan-baking.jpg'),
('Asian Fusion Night', 'Explore fusion techniques combining Asian flavors with Western cooking', '2024-12-22', 'images/asian-fusion.jpg'),
('New Year Brunch Special', 'Start the year right with elegant brunch recipes and techniques', '2025-01-05', 'images/brunch-class.jpg'),
('Knife Skills Bootcamp', 'Master professional knife techniques for efficient cooking', '2025-01-12', 'images/knife-skills.jpg'),
('Fermentation Workshop', 'Learn to make kimchi, sauerkraut, and kombucha at home', '2025-01-20', 'images/fermentation.jpg');

-- 8. Resources (12 diverse resources)
INSERT INTO Resources (resource_type, title, file_url) VALUES
('culinary', 'Essential Knife Skills Guide', 'resources/knife-skills-guide.pdf'),
('culinary', 'Spice Pairing Chart', 'resources/spice-pairing-chart.pdf'),
('culinary', 'Cooking Temperature Guide', 'resources/cooking-temperatures.pdf'),
('culinary', 'Sauce Making Basics', 'resources/sauce-basics.pdf'),
('culinary', 'Bread Baking Troubleshooting', 'resources/bread-troubleshooting.pdf'),
('culinary', 'Meal Planning Template', 'resources/meal-planning-template.pdf'),
('educational', 'Food Safety Guidelines', 'resources/food-safety.pdf'),
('educational', 'Nutrition Basics Infographic', 'resources/nutrition-basics.pdf'),
('educational', 'Kitchen Equipment Guide', 'resources/kitchen-equipment.pdf'),
('educational', 'Seasonal Produce Calendar', 'resources/seasonal-produce.pdf'),
('educational', 'Food Storage Tips', 'resources/food-storage.pdf'),
('educational', 'Cooking Measurement Conversions', 'resources/measurement-conversions.pdf');

-- 9. Contact Messages (5 sample inquiries)
INSERT INTO Contacts (name, email, subject, message) VALUES
('Alice Cooper', 'alice.cooper@email.com', 'Recipe Request', 'Hi! I love your website. Could you please add more gluten-free dessert recipes? I have celiac disease and it''s hard to find good options. Thank you!'),
('Bob Martinez', 'bob.martinez@email.com', 'Cooking Class Inquiry', 'I''m interested in the Italian cooking masterclass. Do you offer private sessions? I''d like to book for my wife''s birthday surprise.'),
('Carol Thompson', 'carol.t@email.com', 'Website Feedback', 'Just wanted to say your recipe collection is amazing! The step-by-step photos are so helpful. Keep up the great work!'),
('Daniel Lee', 'daniel.lee@email.com', 'Partnership Proposal', 'I represent a local organic farm and would love to discuss partnership opportunities. We could supply fresh ingredients for your cooking classes.'),
('Eva Rodriguez', 'eva.rodriguez@email.com', 'Technical Issue', 'I''m having trouble uploading photos to my community posts. The images seem to disappear after I submit. Could you please help?');

-- Display summary of inserted data
SELECT 'Data insertion completed!' as Status;
SELECT 'Users' as Table_Name, COUNT(*) as Record_Count FROM Users
UNION ALL
SELECT 'Recipes', COUNT(*) FROM Recipes
UNION ALL
SELECT 'Recipe_Ingredients', COUNT(*) FROM Recipe_Ingredients
UNION ALL
SELECT 'Recipe_Steps', COUNT(*) FROM Recipe_Steps
UNION ALL
SELECT 'Community_Posts', COUNT(*) FROM Community_Posts
UNION ALL
SELECT 'Comments', COUNT(*) FROM Comments
UNION ALL
SELECT 'Events', COUNT(*) FROM Events
UNION ALL
SELECT 'Resources', COUNT(*) FROM Resources
UNION ALL
SELECT 'Contacts', COUNT(*) FROM Contacts;