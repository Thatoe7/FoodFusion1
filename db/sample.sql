-- ============================================
-- FoodFusion Sample Data - NORMALIZED VERSION
-- Complete sample data for all tables with proper relationships
-- ============================================

-- Clear existing data (in proper dependency order)
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE Recipe_Ratings;
TRUNCATE TABLE Recipe_Favorites;
TRUNCATE TABLE Comments;
TRUNCATE TABLE Recipe_Steps;
TRUNCATE TABLE Recipe_Ingredients;
TRUNCATE TABLE Community_Posts;
TRUNCATE TABLE Recipes;
TRUNCATE TABLE User_Login_Attempts;
TRUNCATE TABLE Contacts;
TRUNCATE TABLE Events;
TRUNCATE TABLE Resources;
TRUNCATE TABLE Recipe_Categories;
TRUNCATE TABLE Dietary_Types;
TRUNCATE TABLE Cuisine_Types;
TRUNCATE TABLE Ingredients;
TRUNCATE TABLE Users;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- LOOKUP TABLES DATA
-- ============================================

-- 1. Cuisine Types (already populated in schema)
-- Adding a few more specific ones
INSERT INTO Cuisine_Types (cuisine_name, description) VALUES
('British', 'Traditional British cuisine with hearty comfort foods'),
('German', 'German cuisine featuring sausages, breads, and beer-based dishes'),
('Spanish', 'Spanish cuisine with tapas, paella, and regional specialties'),
('Lebanese', 'Middle Eastern cuisine with mezze, grilled meats, and fresh herbs');

-- 2. Dietary Types (already populated in schema)
-- Adding seasonal/lifestyle options
INSERT INTO Dietary_Types (dietary_name, description) VALUES
('Low-Sodium', 'Diet with reduced sodium content for heart health'),
('High-Protein', 'Diet emphasizing protein-rich foods for fitness'),
('Raw', 'Diet consisting of uncooked, unprocessed foods');

-- 3. Recipe Categories (already populated in schema)
-- Adding more specific categories
INSERT INTO Recipe_Categories (category_name, description) VALUES
('Smoothies', 'Blended fruit and vegetable drinks'),
('Pasta', 'Dishes featuring pasta as the main ingredient'),
('Stir-fries', 'Quick-cooked dishes in a wok or large pan'),
('Grilled', 'Foods cooked on a grill or barbecue');

-- 4. Extended Ingredients List
INSERT INTO Ingredients (ingredient_name, category, unit_type) VALUES
-- Proteins
('Shrimp', 'protein', 'weight'),
('Pork belly', 'protein', 'weight'),
('Turkey breast', 'protein', 'weight'),
('Chickpeas', 'protein', 'weight'),
('Black beans', 'protein', 'weight'),
('Quinoa', 'protein', 'weight'),

-- Vegetables & Herbs
('Spinach', 'vegetable', 'weight'),
('Kale', 'vegetable', 'weight'),
('Mushrooms', 'vegetable', 'weight'),
('Zucchini', 'vegetable', 'count'),
('Eggplant', 'vegetable', 'count'),
('Avocado', 'vegetable', 'count'),
('Cilantro', 'herb', 'weight'),
('Basil', 'herb', 'weight'),
('Parsley', 'herb', 'weight'),
('Mint', 'herb', 'weight'),
('Thyme', 'herb', 'weight'),
('Rosemary', 'herb', 'weight'),

-- Grains & Starches
('Brown rice', 'grain', 'weight'),
('Couscous', 'grain', 'weight'),
('Oats', 'grain', 'weight'),
('Sweet potato', 'starch', 'count'),
('Bread', 'grain', 'count'),
('Tortilla', 'grain', 'count'),

-- Spices & Seasonings
('Cumin', 'spice', 'weight'),
('Paprika', 'spice', 'weight'),
('Turmeric', 'spice', 'weight'),
('Garam masala', 'spice', 'weight'),
('Oregano', 'spice', 'weight'),
('Bay leaves', 'spice', 'count'),
('Lemon juice', 'acid', 'volume'),
('Lime juice', 'acid', 'volume'),
('Vinegar', 'acid', 'volume'),
('Soy sauce', 'condiment', 'volume'),
('Fish sauce', 'condiment', 'volume'),

-- Dairy & Alternatives
('Heavy cream', 'dairy', 'volume'),
('Coconut milk', 'alternative', 'volume'),
('Almond milk', 'alternative', 'volume'),
('Feta cheese', 'dairy', 'weight'),
('Mozzarella', 'dairy', 'weight'),
('Parmesan', 'dairy', 'weight'),

-- Nuts & Seeds
('Almonds', 'nuts', 'weight'),
('Walnuts', 'nuts', 'weight'),
('Pine nuts', 'nuts', 'weight'),
('Sesame seeds', 'seeds', 'weight'),
('Chia seeds', 'seeds', 'weight'),

-- Fruits
('Lemon', 'fruit', 'count'),
('Lime', 'fruit', 'count'),
('Orange', 'fruit', 'count'),
('Apple', 'fruit', 'count'),
('Banana', 'fruit', 'count'),
('Strawberries', 'fruit', 'weight'),
('Blueberries', 'fruit', 'weight'),

-- Pantry Staples
('Honey', 'sweetener', 'volume'),
('Brown sugar', 'sweetener', 'weight'),
('Vanilla extract', 'flavor', 'volume'),
('Baking powder', 'leavening', 'weight'),
('Cornstarch', 'thickener', 'weight');

-- ============================================
-- USERS DATA
-- ============================================

INSERT INTO Users (username, first_name, last_name, email, password_hash, role, profile_image, bio, email_verified) VALUES
('johnadmin', 'John', 'Doe', 'john.doe@foodfusion.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'profiles/john-doe.jpg', 'Head chef and founder of FoodFusion. Passionate about bringing people together through food.', TRUE),
('sarahchef', 'Sarah', 'Johnson', 'sarah.johnson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', 'profiles/sarah-johnson.jpg', 'Professional pastry chef specializing in gluten-free and vegan desserts.', TRUE),
('marcorossi', 'Marco', 'Rossi', 'marco.rossi@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'profiles/marco-rossi.jpg', 'Italian home cook sharing family recipes passed down through generations.', TRUE),
('liwang', 'Li', 'Wang', 'li.wang@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, 'Food blogger exploring Asian fusion cuisine and healthy eating.', TRUE),
('mariagarcia', 'Maria', 'Garcia', 'maria.garcia@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'profiles/maria-garcia.jpg', 'Mexican cuisine enthusiast and taco Tuesday champion!', TRUE),
('rajpatel', 'Raj', 'Patel', 'raj.patel@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, 'Spice master specializing in authentic Indian curries and street food.', TRUE),
('emilybrown', 'Emily', 'Brown', 'emily.brown@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'profiles/emily-brown.jpg', 'Nutritionist and wellness coach promoting healthy, balanced meals.', TRUE),
('davidkim', 'David', 'Kim', 'david.kim@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, 'Korean-American chef blending traditional Korean flavors with modern techniques.', TRUE),
('annamueller', 'Anna', 'Mueller', 'anna.mueller@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'profiles/anna-mueller.jpg', 'German baker and bread enthusiast sharing traditional European recipes.', TRUE),
('jameswilson', 'James', 'Wilson', 'james.wilson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, 'BBQ and grilling expert with a passion for outdoor cooking and smoky flavors.', FALSE),
('veganvicky', 'Victoria', 'Green', 'victoria.green@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'profiles/victoria-green.jpg', 'Plant-based cooking advocate creating delicious vegan versions of classic dishes.', TRUE),
('chefmike', 'Michael', 'Thompson', 'mike.thompson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, 'Professional chef exploring molecular gastronomy and modern cooking techniques.', TRUE);

-- ============================================
-- RECIPES DATA
-- ============================================

INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Classic Spaghetti Carbonara', 'classic-spaghetti-carbonara', 'Authentic Roman pasta dish with eggs, pecorino cheese, and guanciale. Simple ingredients creating extraordinary flavor.', 'images/recipes/carbonara.jpg', 1, 1, 13, 'Medium', 4, 15, 20, 3, TRUE),
('Vegetarian Pad Thai', 'vegetarian-pad-thai', 'Traditional Thai stir-fried noodles made vegetarian with tofu and a perfect balance of sweet, sour, and spicy flavors.', 'images/recipes/pad-thai.jpg', 2, 2, 2, 'Medium', 2, 25, 15, 4, FALSE),
('Chicken Tikka Masala', 'chicken-tikka-masala', 'Tender marinated chicken in a rich, creamy tomato-based curry. The perfect introduction to Indian cuisine.', 'images/recipes/tikka-masala.jpg', 3, 1, 2, 'Hard', 6, 45, 60, 6, TRUE),
('Vegan Buddha Bowl', 'vegan-buddha-bowl', 'Nutritious and colorful bowl packed with quinoa, roasted vegetables, and a creamy tahini dressing.', 'images/recipes/buddha-bowl.jpg', 13, 3, 2, 'Easy', 2, 25, 20, 7, FALSE),
('Tonkotsu Ramen', 'tonkotsu-ramen', 'Rich, creamy pork bone broth ramen with chashu pork, soft-boiled eggs, and traditional toppings.', 'images/recipes/tonkotsu-ramen.jpg', 5, 1, 2, 'Hard', 2, 60, 480, 8, TRUE),
('Mediterranean Quinoa Salad', 'mediterranean-quinoa-salad', 'Fresh and healthy salad combining quinoa with Mediterranean flavors - perfect for meal prep.', 'images/recipes/quinoa-salad.jpg', 6, 2, 10, 'Easy', 4, 15, 15, 7, FALSE),
('Street-Style Beef Tacos', 'street-style-beef-tacos', 'Authentic Mexican street tacos with perfectly seasoned beef and fresh toppings.', 'images/recipes/beef-tacos.jpg', 4, 1, 2, 'Easy', 4, 15, 25, 5, FALSE),
('Gluten-Free Chocolate Cake', 'gluten-free-chocolate-cake', 'Decadently moist chocolate cake made with almond flour - you''ll never know it''s gluten-free!', 'images/recipes/chocolate-cake.jpg', 13, 4, 3, 'Medium', 8, 25, 45, 2, FALSE),
('Greek Moussaka', 'greek-moussaka', 'Traditional layered casserole with eggplant, meat sauce, and creamy béchamel topping.', 'images/recipes/moussaka.jpg', 9, 1, 2, 'Hard', 8, 60, 90, 3, FALSE),
('Vietnamese Pho Bo', 'vietnamese-pho-bo', 'Aromatic beef noodle soup with a complex, deeply flavored broth and fresh herbs.', 'images/recipes/pho-bo.jpg', 11, 1, 9, 'Medium', 4, 45, 180, 4, TRUE),
('Caprese Salad', 'caprese-salad', 'Simple Italian salad showcasing the best of summer - ripe tomatoes, fresh mozzarella, and basil.', 'images/recipes/caprese.jpg', 1, 2, 10, 'Easy', 2, 10, 0, 3, FALSE),
('Korean Bibimbap', 'korean-bibimbap', 'Colorful mixed rice bowl with seasoned vegetables, meat, and spicy gochujang sauce.', 'images/recipes/bibimbap.jpg', 10, 1, 2, 'Medium', 2, 35, 25, 8, FALSE),
('Moroccan Lamb Tagine', 'moroccan-lamb-tagine', 'Slow-cooked North African stew with tender lamb, apricots, and warming spices.', 'images/recipes/lamb-tagine.jpg', 12, 1, 2, 'Hard', 6, 30, 150, 6, FALSE),
('Avocado Toast Supreme', 'avocado-toast-supreme', 'Elevated avocado toast with multiple toppings and flavor combinations.', 'images/recipes/avocado-toast.jpg', 13, 3, 4, 'Easy', 1, 10, 5, 11, FALSE),
('French Coq au Vin', 'french-coq-au-vin', 'Classic French braised chicken in red wine with mushrooms and pearl onions.', 'images/recipes/coq-au-vin.jpg', 8, 1, 2, 'Hard', 4, 45, 90, 9, FALSE),
('Thai Green Curry', 'thai-green-curry', 'Fragrant and spicy Thai curry with coconut milk and fresh vegetables.', 'images/recipes/green-curry.jpg', 2, 3, 2, 'Medium', 4, 20, 25, 4, TRUE),
('Homemade Sourdough Bread', 'homemade-sourdough-bread', 'Traditional artisan sourdough bread with crispy crust and tangy flavor.', 'images/recipes/sourdough.jpg', 8, 2, 12, 'Hard', 1, 30, 240, 9, FALSE),
('Quinoa Power Bowl', 'quinoa-power-bowl', 'High-protein bowl loaded with quinoa, chickpeas, and nutrient-dense vegetables.', 'images/recipes/power-bowl.jpg', 13, 3, 2, 'Easy', 2, 20, 15, 7, FALSE),
('Italian Risotto Milanese', 'italian-risotto-milanese', 'Creamy saffron risotto from Milan - comfort food at its finest.', 'images/recipes/risotto-milanese.jpg', 1, 2, 2, 'Medium', 4, 10, 35, 3, FALSE),
('Korean Kimchi Fried Rice', 'korean-kimchi-fried-rice', 'Spicy and tangy fried rice made with fermented kimchi and leftover rice.', 'images/recipes/kimchi-fried-rice.jpg', 10, 1, 2, 'Easy', 2, 10, 15, 8, FALSE);

-- ============================================
-- RECIPE INGREDIENTS DATA
-- ============================================

-- Carbonara ingredients (recipe_id = 1)
INSERT INTO Recipe_Ingredients (recipe_id, ingredient_id, quantity, unit, preparation_notes, ingredient_order) VALUES
(1, 7, 400, 'g', 'preferably guanciale or pancetta', 1),
(1, 4, 4, 'large', 'room temperature', 2),
(1, 45, 100, 'g', 'freshly grated', 3),
(1, 16, 1, 'tsp', 'freshly ground', 4),
(1, 15, 1, 'tsp', 'for pasta water', 5);

-- Pad Thai ingredients (recipe_id = 2)
INSERT INTO Recipe_Ingredients (recipe_id, ingredient_id, quantity, unit, preparation_notes, ingredient_order) VALUES
(2, 7, 200, 'g', 'rice noodles, soaked', 1),
(2, 5, 200, 'g', 'firm tofu, cubed', 2),
(2, 13, 1, 'large', 'julienned', 3),
(2, 29, 100, 'g', 'fresh bean sprouts', 4),
(2, 42, 3, 'tbsp', NULL, 5),
(2, 40, 2, 'tbsp', NULL, 6),
(2, 52, 2, 'tbsp', NULL, 7),
(2, 47, 50, 'g', 'crushed for garnish', 8);

-- Tikka Masala ingredients (recipe_id = 3)
INSERT INTO Recipe_Ingredients (recipe_id, ingredient_id, quantity, unit, preparation_notes, ingredient_order) VALUES
(3, 1, 800, 'g', 'cut into chunks', 1),
(3, 22, 200, 'ml', 'Greek yogurt preferred', 2),
(2, 9, 2, 'large', 'finely chopped', 3),
(3, 11, 400, 'g', 'canned tomatoes', 4),
(3, 43, 200, 'ml', NULL, 5),
(3, 33, 2, 'tsp', NULL, 6),
(3, 32, 1, 'tsp', NULL, 7),
(3, 10, 3, 'cloves', 'minced with ginger', 8);

-- Buddha Bowl ingredients (recipe_id = 4)
INSERT INTO Recipe_Ingredients (recipe_id, ingredient_id, quantity, unit, preparation_notes, ingredient_order) VALUES
(4, 6, 150, 'g', 'rinsed quinoa', 1),
(4, 40, 1, 'large', 'cubed and roasted', 2),
(4, 15, 200, 'g', 'steamed florets', 3),
(4, 6, 240, 'g', 'canned, drained', 4),
(4, 31, 1, 'whole', 'sliced', 5),
(4, 39, 3, 'tbsp', 'for dressing', 6),
(4, 38, 2, 'tbsp', 'fresh squeezed', 7);

-- Add more recipe ingredients for other recipes (showing pattern)
-- Green Curry ingredients (recipe_id = 16)
INSERT INTO Recipe_Ingredients (recipe_id, ingredient_id, quantity, unit, preparation_notes, ingredient_order) VALUES
(16, 1, 500, 'g', 'sliced thin', 1),
(16, 44, 400, 'ml', 'full-fat coconut milk', 2),
(16, 12, 1, 'large', 'sliced', 3),
(16, 30, 200, 'g', 'sliced', 4),
(16, 27, 50, 'g', 'fresh leaves', 5),
(16, 42, 2, 'tbsp', NULL, 6),
(16, 39, 1, 'tbsp', NULL, 7);

-- ============================================
-- RECIPE STEPS DATA
-- ============================================

-- Carbonara steps (recipe_id = 1)
INSERT INTO Recipe_Steps (recipe_id, step_number, instruction, estimated_time) VALUES
(1, 1, 'Bring a large pot of salted water to boil. Cook spaghetti according to package directions until al dente.', 12),
(1, 2, 'While pasta cooks, cut guanciale into small cubes and fry in a large pan until crispy and golden.', 8),
(1, 3, 'In a large bowl, whisk together eggs, grated pecorino romano, and freshly ground black pepper.', 3),
(1, 4, 'Reserve 1 cup of starchy pasta water before draining. Add hot pasta directly to the pan with guanciale.', 2),
(1, 5, 'Remove pan from heat immediately. Pour egg mixture over pasta, tossing vigorously to create a creamy sauce.', 3),
(1, 6, 'Add pasta water gradually if needed to achieve silky consistency. Serve immediately with extra cheese.', 2);

-- Pad Thai steps (recipe_id = 2)
INSERT INTO Recipe_Steps (recipe_id, step_number, instruction, estimated_time) VALUES
(2, 1, 'Soak rice noodles in warm water for 20-30 minutes until soft and pliable. Drain well.', 25),
(2, 2, 'Press tofu to remove excess water, then cut into cubes. Pan-fry until golden on all sides.', 8),
(2, 3, 'Mix fish sauce, tamarind paste, and brown sugar in a small bowl to create the pad thai sauce.', 2),
(2, 4, 'Heat oil in a wok over high heat. Add drained noodles and sauce, stir-frying for 2-3 minutes.', 3),
(2, 5, 'Add fried tofu, julienned carrots, and bean sprouts. Continue stir-frying until vegetables are tender-crisp.', 4),
(2, 6, 'Garnish with crushed peanuts, lime wedges, and fresh cilantro. Serve immediately while hot.', 2);

-- Tikka Masala steps (recipe_id = 3)
INSERT INTO Recipe_Steps (recipe_id, step_number, instruction, estimated_time) VALUES
(3, 1, 'Marinate chicken chunks in yogurt, garam masala, turmeric, and salt for at least 30 minutes.', 30),
(3, 2, 'Thread marinated chicken onto skewers and grill or broil until cooked through and slightly charred.', 15),
(3, 3, 'In the same pan, sauté finely chopped onions until golden brown and caramelized.', 12),
(3, 4, 'Add minced ginger-garlic paste and cook until fragrant, about 1 minute.', 2),
(3, 5, 'Add crushed tomatoes, remaining spices, and simmer for 15-20 minutes until thick.', 20),
(3, 6, 'Stir in heavy cream and grilled chicken. Simmer for 10 minutes until sauce coats the chicken.', 10),
(3, 7, 'Garnish with fresh cilantro and serve hot with basmati rice or naan bread.', 2);

-- ============================================
-- COMMUNITY POSTS DATA
-- ============================================

INSERT INTO Community_Posts (user_id, title, content, recipe_id, view_count) VALUES
(3, 'The Secret to Perfect Pasta Water', 'After years of making pasta, I''ve learned that the starchy pasta water is liquid gold! Save at least a cup before draining - it''s the key to silky carbonara and cacio e pepe. The starch helps emulsify the sauce and creates that restaurant-quality finish at home.', 1, 234),
(5, 'Taco Tuesday Revolution: Beyond Ground Beef', 'Who says tacos have to be boring? This week I experimented with carnitas, fish tacos, and even jackfruit for my vegan friends. The key is in the seasoning and don''t forget to warm those tortillas! What''s your most creative taco filling?', 7, 189),
(11, 'My Vegan Baking Journey: Aquafaba Magic', 'Just discovered the magic of aquafaba (chickpea liquid) in baking! Made the fluffiest vegan pancakes and even attempted meringues. The science behind it is fascinating - who knew bean water could whip up like egg whites? Next challenge: vegan macarons!', NULL, 156),
(7, 'Meal Prep Game Changer: Buddha Bowl Assembly', 'Sunday meal prep just got easier! I make quinoa and roasted vegetables in bulk, then create different Buddha bowl combinations throughout the week. Pro tip: keep the dressing separate until serving to maintain freshness. This bowl recipe is my current favorite!', 4, 278),
(8, 'Korean Cooking Adventures: Fermentation Fun', 'Started my kimchi fermentation journey last month and I''m obsessed! The complex flavors that develop over time are incredible. Now I''m using it in fried rice, stews, and even as a burger topping. Fermentation is like edible chemistry!', 20, 145),
(6, 'Spice Blending 101: Creating Your Signature Garam Masala', 'Stop buying pre-made spice mixes! Making your own garam masala is easier than you think and the flavor difference is night and day. I roast whole spices in small batches and grind them fresh. Each family in India has their own secret blend - what would yours be?', 3, 198),
(2, 'Gluten-Free Baking: Science and Soul', 'As a professional baker transitioning to gluten-free, I''ve learned it''s all about understanding your flours. Almond flour behaves differently than rice flour, and xanthan gum is your friend. This chocolate cake recipe proves gluten-free doesn''t mean flavor-free!', 8, 287),
(9, 'Sourdough Struggles and Victories', 'Third attempt at maintaining a sourdough starter and finally got it right! The key was consistent feeding schedule and understanding the climate in my kitchen. Nothing beats the smell of fresh bread baking. Patience really is a virtue in bread making.', 17, 134),
(4, 'Street Food Inspiration: Bringing Vietnam Home', 'Missing my travels to Vietnam, so I''re-created pho at home. The secret is charring the aromatics and simmering the broth for hours. It''s a labor of love but so worth it. Food has this amazing ability to transport us to different places and memories.', 10, 256),
(12, 'Molecular Gastronomy at Home: Spherification Success', 'Finally mastered olive oil caviar using sodium alginate! It''s not as complicated as it sounds, and the wow factor is incredible. Molecular gastronomy isn''t just for fancy restaurants - with the right tools, you can create magic in your home kitchen.', NULL, 167);

-- ============================================
-- COMMENTS DATA
-- ============================================

INSERT INTO Comments (post_id, recipe_id, user_id, comment_text) VALUES
-- Comments on posts
(1, NULL, 6, 'This is so true! I used to throw away pasta water until I learned this trick. Game changer for sure!'),
(1, NULL, 8, 'I always save pasta water now, but never thought about using it for carbonara. Trying this tonight!'),
(2, NULL, 7, 'Jackfruit tacos are amazing! I marinate mine in BBQ sauce and they taste just like pulled pork.'),
(2, NULL, 11, 'Love the creativity! I''ve been experimenting with cauliflower "meat" for tacos too.'),
(3, NULL, 2, 'Aquafaba is incredible! I''ve used it in chocolate mousse with fantastic results. The texture is spot on.'),
(4, NULL, 9, 'Meal prep Buddha bowls are my Sunday ritual too! I love how customizable they are throughout the week.'),
(5, NULL, 4, 'Kimchi fried rice is one of my favorites! The fermented flavors add such depth to simple ingredients.'),
(6, NULL, 3, 'Homemade garam masala is definitely superior. I like adding a bit of star anise to mine for extra warmth.'),
(7, NULL, 5, 'Your gluten-free recipes are always so good! My celiac friend will love this chocolate cake.'),
(8, NULL, 1, 'Sourdough is definitely a journey! The satisfaction of baking your own bread is unmatched.'),

-- Comments on recipes
(NULL, 1, 4, 'Made this carbonara last night and it was perfection! The technique really makes a difference.'),
(NULL, 1, 7, 'Finally a carbonara recipe that doesn''t scramble the eggs. Thank you for the detailed steps!'),
(NULL, 3, 2, 'This tikka masala is restaurant quality! The marination time is crucial for tender chicken.'),
(NULL, 4, 6, 'Love this Buddha bowl combination. I added some hemp seeds for extra protein and crunch.'),
(NULL, 10, 8, 'Pho is my comfort food and this recipe brings back memories of my trips to Hanoi. Authentic flavors!'),
(NULL, 16, 11, 'Made this with tofu instead of chicken and it was delicious! Perfect amount of spice.'),
(NULL, 7, 5, 'These tacos are better than my local Mexican restaurant. The seasoning blend is perfect.'),
(NULL, 20, 3, 'Kimchi fried rice is such a great way to use leftover rice! The tanginess cuts through the richness perfectly.'),
(NULL, 8, 9, 'This gluten-free chocolate cake fooled my entire family! Nobody could tell the difference.'),
(NULL, 17, 12, 'Sourdough bread making is an art form. Your starter feeding schedule tips were very helpful.');

-- ============================================
-- RECIPE RATINGS DATA
-- ============================================

INSERT INTO Recipe_Ratings (recipe_id, user_id, rating, review_text) VALUES
(1, 4, 5, 'Absolutely perfect carbonara! The technique explanation made all the difference.'),
(1, 7, 5, 'Finally mastered carbonara thanks to this recipe. No more scrambled eggs!'),
(1, 6, 4, 'Great recipe, though I prefer a bit more pepper. Will definitely make again.'),
(3, 2, 5, 'Restaurant-quality tikka masala at home! The spice balance is perfect.'),
(3, 8, 5, 'My family loved this curry. The marination time really tenderizes the chicken.'),
(3, 11, 4, 'Made this with cashew cream instead of heavy cream - still delicious!'),
(4, 6, 5, 'Perfect healthy meal that actually tastes amazing. Great for meal prep!'),
(4, 9, 4, 'Love the combination of flavors and textures. Very satisfying.'),
(10, 8, 5, 'This pho recipe transported me back to Vietnam. Authentic and delicious.'),
(10, 4, 5, 'Best pho I''ve made at home. The broth is incredibly flavorful.'),
(16, 11, 5, 'Amazing green curry! I used tofu instead of chicken and it was perfect.'),
(16, 7, 4, 'Great curry recipe. I added extra vegetables and it was still delicious.'),
(7, 5, 5, 'These are the best tacos I''ve ever made! Better than restaurants.'),
(8, 2, 4, 'Fantastic gluten-free cake. You''d never know it doesn''t have regular flour.'),
(2, 4, 4, 'Good pad thai recipe. I added extra lime juice for more tang.'),
(5, 8, 5, 'Incredible ramen! Time-consuming but absolutely worth the effort.'),
(6, 7, 3, 'Nice salad but I prefer more protein. Added chickpeas and it was perfect.'),
(17, 9, 5, 'Best sourdough recipe I''ve tried. Clear instructions and amazing results.'),
(20, 8, 4, 'Great way to use up leftover kimchi. Quick and satisfying meal.');

-- ============================================
-- RECIPE FAVORITES DATA
-- ============================================

INSERT INTO Recipe_Favorites (recipe_id, user_id) VALUES
(1, 4), (1, 6), (1, 7), (1, 8),
(3, 2), (3, 8), (3, 11), (3, 12),
(4, 6), (4, 7), (4, 9), (4, 11),
(5, 8), (5, 12),
(7, 5), (7, 6), (7, 9),
(8, 2), (8, 5), (8, 11),
(10, 4), (10, 8), (10, 12),
(16, 7), (16, 11),
(17, 9), (17, 12),
(20, 8), (20, 10);

-- ============================================
-- EVENTS DATA
-- ============================================

INSERT INTO Events (title, slug, description, event_date, start_time, end_time, location, max_participants, current_participants, price, image_url, is_active) VALUES
('Italian Cooking Masterclass', 'italian-cooking-masterclass', 'Learn to make fresh pasta, perfect risotto, and authentic tiramisu with Chef Marco. Discover the secrets of traditional Italian cooking techniques passed down through generations.', '2024-12-15', '14:00:00', '18:00:00', 'FoodFusion Culinary Studio, Downtown', 12, 8, 89.00, 'images/events/italian-masterclass.jpg', TRUE),
('Vegan Holiday Baking Workshop', 'vegan-holiday-baking', 'Create delicious plant-based holiday treats including cookies, cakes, and festive desserts. Perfect for those with dietary restrictions or anyone looking to expand their baking repertoire.', '2024-12-18', '10:00:00', '15:00:00', 'FoodFusion Culinary Studio, Downtown', 15, 12, 75.00, 'images/events/vegan-baking.jpg', TRUE),
('Asian Fusion Night', 'asian-fusion-night', 'Explore the art of fusion cuisine combining traditional Asian flavors with modern Western techniques. Create dishes that bridge cultures and excite the palate.', '2024-12-22', '18:00:00', '21:00:00', 'FoodFusion Culinary Studio, Downtown', 16, 5, 95.00, 'images/events/asian-fusion.jpg', TRUE),
('New Year Brunch Special', 'new-year-brunch-special', 'Start the year right with elegant brunch recipes including eggs benedict, artisanal breads, and champagne cocktails. Perfect for hosting memorable morning gatherings.', '2025-01-05', '09:00:00', '13:00:00', 'FoodFusion Culinary Studio, Downtown', 20, 3, 65.00, 'images/events/brunch-special.jpg', TRUE),
('Knife Skills Bootcamp', 'knife-skills-bootcamp', 'Master professional knife techniques for efficient and safe cooking. Learn proper grip, cutting techniques, and knife maintenance from professional chefs.', '2025-01-12', '15:00:00', '18:00:00', 'FoodFusion Culinary Studio, Downtown', 10, 7, 45.00, 'images/events/knife-skills.jpg', TRUE),
('Fermentation Workshop', 'fermentation-workshop', 'Discover the ancient art of fermentation. Learn to make kimchi, sauerkraut, kombucha, and other fermented foods that promote gut health and incredible flavors.', '2025-01-20', '13:00:00', '17:00:00', 'FoodFusion Culinary Studio, Downtown', 14, 9, 70.00, 'images/events/fermentation.jpg', TRUE),
('Molecular Gastronomy Experience', 'molecular-gastronomy', 'Explore the science behind cooking with spherification, gelification, and other molecular techniques. Create dishes that challenge perception and delight the senses.', '2025-02-02', '16:00:00', '20:00:00', 'FoodFusion Lab, Innovation Center', 8, 2, 120.00, 'images/events/molecular-gastronomy.jpg', TRUE),
('BBQ and Smoking Masterclass', 'bbq-smoking-masterclass', 'Learn the art of low and slow cooking with professional BBQ techniques. Master different wood types, temperature control, and signature rubs and sauces.', '2025-02-15', '11:00:00', '16:00:00', 'FoodFusion Outdoor Kitchen, Riverside', 18, 4, 85.00, 'images/events/bbq-masterclass.jpg', TRUE);

-- ============================================
-- RESOURCES DATA
-- ============================================

INSERT INTO Resources (resource_type, title, description, file_url, file_size, file_type, download_count, is_active) VALUES
('culinary', 'Essential Knife Skills Guide', 'Comprehensive guide covering knife selection, proper grip, basic cuts, and maintenance techniques for home cooks.', 'resources/guides/knife-skills-guide.pdf', 2048576, 'application/pdf', 156, TRUE),
('culinary', 'Spice Pairing Chart', 'Visual chart showing which spices work best together, organized by cuisine type and flavor profiles.', 'resources/charts/spice-pairing-chart.pdf', 1024768, 'application/pdf', 234, TRUE),
('culinary', 'Cooking Temperature Guide', 'Safety reference for proper cooking temperatures for meats, poultry, and seafood with visual doneness indicators.', 'resources/guides/cooking-temperatures.pdf', 856432, 'application/pdf', 189, TRUE),
('culinary', 'Mother Sauces Mastery', 'Step-by-step guide to the five French mother sauces and their derivative sauces with troubleshooting tips.', 'resources/guides/mother-sauces.pdf', 1536789, 'application/pdf', 167, TRUE),
('culinary', 'Bread Baking Troubleshooting', 'Common bread baking problems and solutions, from dense loaves to overproofing issues.', 'resources/guides/bread-troubleshooting.pdf', 1203456, 'application/pdf', 198, TRUE),
('culinary', 'Meal Planning Template', 'Customizable weekly meal planning template with shopping list generator and prep schedule.', 'resources/templates/meal-planning-template.pdf', 512345, 'application/pdf', 312, TRUE),
('culinary', 'Seasonal Cooking Calendar', 'Month-by-month guide to seasonal produce, suggested recipes, and preservation techniques.', 'resources/guides/seasonal-cooking.pdf', 1876543, 'application/pdf', 145, TRUE),
('culinary', 'Fermentation Starter Guide', 'Beginner-friendly guide to starting your fermentation journey with safety guidelines and basic recipes.', 'resources/guides/fermentation-basics.pdf', 1345678, 'application/pdf', 134, TRUE),
('educational', 'Food Safety Guidelines', 'Comprehensive food safety handbook covering storage, preparation, and sanitation practices for home kitchens.', 'resources/education/food-safety.pdf', 2234567, 'application/pdf', 278, TRUE),
('educational', 'Nutrition Basics Infographic', 'Colorful infographic explaining macronutrients, micronutrients, and balanced eating principles.', 'resources/education/nutrition-basics.pdf', 789432, 'application/pdf', 223, TRUE),
('educational', 'Kitchen Equipment Essentials', 'Guide to must-have kitchen tools and equipment with buying recommendations for different budgets.', 'resources/education/kitchen-equipment.pdf', 1567890, 'application/pdf', 201, TRUE),
('educational', 'Sustainable Cooking Practices', 'Tips for reducing food waste, choosing sustainable ingredients, and eco-friendly cooking methods.', 'resources/education/sustainable-cooking.pdf', 1098765, 'application/pdf', 167, TRUE),
('educational', 'Food Storage and Preservation', 'Complete guide to proper food storage, freezing techniques, and extending ingredient freshness.', 'resources/education/food-storage.pdf', 1432109, 'application/pdf', 189, TRUE),
('educational', 'Cooking Measurement Conversions', 'Handy reference for converting between metric and imperial measurements, with volume and weight equivalents.', 'resources/education/measurement-conversions.pdf', 456789, 'application/pdf', 345, TRUE);

-- ============================================
-- USER LOGIN ATTEMPTS DATA (for security tracking)
-- ============================================

INSERT INTO User_Login_Attempts (user_id, ip_address, attempted_at, success, user_agent) VALUES
(1, '192.168.1.100', '2024-11-20 08:30:15', TRUE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, '10.0.0.50', '2024-11-20 09:15:22', TRUE, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'),
(3, '172.16.0.25', '2024-11-20 10:45:33', TRUE, 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_7_1 like Mac OS X) AppleWebKit/605.1.15'),
(4, '192.168.1.105', '2024-11-20 11:20:10', TRUE, 'Mozilla/5.0 (Android 11; Mobile; rv:94.0) Gecko/94.0 Firefox/94.0'),
(5, '10.0.0.75', '2024-11-20 12:30:45', FALSE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(5, '10.0.0.75', '2024-11-20 12:31:12', FALSE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(5, '10.0.0.75', '2024-11-20 12:31:45', TRUE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

-- ============================================
-- CONTACT MESSAGES DATA
-- ============================================

INSERT INTO Contacts (name, email, subject, message, status, priority, assigned_to) VALUES
('Alice Cooper', 'alice.cooper@email.com', 'Recipe Request: More Gluten-Free Desserts', 'Hi! I absolutely love your website and the community here. I have celiac disease and I''m always looking for new gluten-free dessert recipes. Your chocolate cake recipe was incredible! Could you please add more gluten-free dessert options? I''d especially love to see recipes for cookies, pies, and holiday treats. Thank you so much for creating such an inclusive platform!', 'in_progress', 'medium', 2),
('Bob Martinez', 'bob.martinez@email.com', 'Private Cooking Class Inquiry', 'Hello! I''m very interested in your Italian cooking masterclass, but I was wondering if you offer private sessions? I''d like to book a surprise cooking lesson for my wife''s 50th birthday. She''s been wanting to learn how to make fresh pasta for years. Could we arrange something special? I''m flexible with dates and willing to pay premium rates for a personalized experience.', 'new', 'high', NULL),
('Carol Thompson', 'carol.t@email.com', 'Website Appreciation', 'I just wanted to take a moment to express how much I appreciate your website! The recipe collection is amazing, and the step-by-step photos make everything so much easier to follow. I''ve successfully made five recipes so far, and each one turned out perfectly. The community aspect is wonderful too - I love reading other people''s cooking experiences and tips. Keep up the fantastic work!', 'resolved', 'low', 1),
('Daniel Lee', 'daniel.lee@email.com', 'Partnership Proposal - Organic Farm', 'Greetings! I represent Green Valley Organic Farm, and we''re interested in exploring partnership opportunities with FoodFusion. We could supply fresh, locally-grown organic ingredients for your cooking classes and events. We specialize in heirloom vegetables, herbs, and seasonal produce. We believe our partnership could enhance the quality of your offerings while supporting sustainable agriculture. Would you be interested in discussing this further?', 'new', 'medium', NULL),
('Eva Rodriguez', 'eva.rodriguez@email.com', 'Technical Issue: Photo Upload Problem', 'I''m having trouble uploading photos to my community posts. Every time I select an image and submit my post, the photo seems to disappear. I''ve tried different file formats (JPG, PNG) and sizes, but the problem persists. I''m using Chrome on Windows 10. This is frustrating because I love sharing pictures of my cooking results with the community. Could you please help me resolve this issue?', 'in_progress', 'high', 1),
('Frank Williams', 'frank.williams@chef.com', 'Guest Chef Collaboration', 'Hello! I''m a professional chef with 15 years of experience, and I''m interested in collaborating with FoodFusion. I specialize in modern American cuisine with farm-to-table principles. I''d love to contribute some exclusive recipes to your collection or potentially teach a masterclass. I have experience with cooking demonstrations and food photography. Would you be interested in featuring guest chefs on your platform?', 'new', 'medium', NULL),
('Grace Kim', 'grace.kim@email.com', 'Dietary Restriction Suggestions', 'I''ve been following your site for months and love the variety of recipes! As someone with multiple food allergies (nuts, shellfish, eggs), I sometimes struggle to find suitable recipes. Would it be possible to add more detailed allergen information to recipes? Maybe tags or filters for common allergens? This would make it so much easier for people like me to find safe recipes to try. Thank you for considering this suggestion!', 'new', 'low', NULL);

-- ============================================
-- DATA SUMMARY AND VERIFICATION
-- ============================================

-- Display comprehensive summary of all inserted data
SELECT 'FoodFusion Normalized Database - Sample Data Insertion Complete!' as Status;

SELECT 
    'LOOKUP TABLES' as Category,
    'Cuisine_Types' as Table_Name, 
    COUNT(*) as Record_Count,
    'Foundation data for recipe categorization' as Purpose
FROM Cuisine_Types
UNION ALL
SELECT '', 'Dietary_Types', COUNT(*), 'Dietary preference classifications' FROM Dietary_Types
UNION ALL
SELECT '', 'Recipe_Categories', COUNT(*), 'Recipe type organization' FROM Recipe_Categories
UNION ALL
SELECT '', 'Ingredients', COUNT(*), 'Master ingredient list for consistency' FROM Ingredients
UNION ALL
SELECT 'MAIN TABLES', 'Users', COUNT(*), 'User accounts and profiles' FROM Users
UNION ALL
SELECT '', 'Recipes', COUNT(*), 'Recipe collection with normalized references' FROM Recipes
UNION ALL
SELECT '', 'Recipe_Ingredients', COUNT(*), 'Ingredient lists for recipes' FROM Recipe_Ingredients
UNION ALL
SELECT '', 'Recipe_Steps', COUNT(*), 'Cooking instructions' FROM Recipe_Steps
UNION ALL
SELECT '', 'Community_Posts', COUNT(*), 'User-generated content' FROM Community_Posts
UNION ALL
SELECT '', 'Comments', COUNT(*), 'User interactions and feedback' FROM Comments
UNION ALL
SELECT 'ENGAGEMENT', 'Recipe_Ratings', COUNT(*), 'User ratings and reviews' FROM Recipe_Ratings
UNION ALL
SELECT '', 'Recipe_Favorites', COUNT(*), 'Saved recipes by users' FROM Recipe_Favorites
UNION ALL
SELECT 'PLATFORM FEATURES', 'Events', COUNT(*), 'Cooking classes and workshops' FROM Events
UNION ALL
SELECT '', 'Resources', COUNT(*), 'Downloadable cooking resources' FROM Resources
UNION ALL
SELECT '', 'Contacts', COUNT(*), 'Customer inquiries and feedback' FROM Contacts
UNION ALL
SELECT 'SECURITY', 'User_Login_Attempts', COUNT(*), 'Authentication tracking' FROM User_Login_Attempts;

-- Verification queries to check data relationships
SELECT 
    'DATA RELATIONSHIPS VERIFICATION' as Check_Type,
    'Recipes with complete ingredient lists' as Description,
    COUNT(DISTINCT r.recipe_id) as Count
FROM Recipes r 
INNER JOIN Recipe_Ingredients ri ON r.recipe_id = ri.recipe_id
WHERE r.recipe_id IN (1,2,3,4,16)
UNION ALL
SELECT 
    '',
    'Recipes with step-by-step instructions',
    COUNT(DISTINCT r.recipe_id)
FROM Recipes r 
INNER JOIN Recipe_Steps rs ON r.recipe_id = rs.recipe_id
WHERE r.recipe_id IN (1,2,3)
UNION ALL
SELECT 
    '',
    'Users with recipe contributions',
    COUNT(DISTINCT u.user_id)
FROM Users u 
INNER JOIN Recipes r ON u.user_id = r.user_id
UNION ALL
SELECT 
    '',
    'Recipes with ratings',
    COUNT(DISTINCT r.recipe_id)
FROM Recipes r 
INNER JOIN Recipe_Ratings rr ON r.recipe_id = rr.recipe_id
UNION ALL
SELECT 
    '',
    'Active upcoming events',
    COUNT(*)
FROM Events 
WHERE event_date >= CURDATE() AND is_active = TRUE;

-- Final success message
SELECT 
    'SUCCESS!' as Status,
    'Your FoodFusion database is now fully populated with normalized sample data.' as Message,
    'Ready for PHP application development and testing.' as Next_Step;