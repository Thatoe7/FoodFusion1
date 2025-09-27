
-- Cuisine Types (Combined from database2.sql and sample.sql)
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
('International', 'Fusion and international dishes from various traditions'),
('British', 'Traditional British cuisine with hearty comfort foods'),
('German', 'German cuisine featuring sausages, breads, and beer-based dishes'),
('Spanish', 'Spanish cuisine with tapas, paella, and regional specialties'),
('Lebanese', 'Middle Eastern cuisine with mezze, grilled meats, and fresh herbs'),
('Myanmar', 'Burmese cuisine featuring curries, salads, and fermented ingredients with unique Southeast Asian flavors');

-- Dietary Types (Combined from database2.sql and sample.sql)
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
('Kosher', 'Food prepared according to Jewish dietary law'),
('Low-Sodium', 'Diet with reduced sodium content for heart health'),
('High-Protein', 'Diet emphasizing protein-rich foods for fitness'),
('Raw', 'Diet consisting of uncooked, unprocessed foods');

-- Recipe Categories (Combined from database2.sql and sample.sql)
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
('Breads', 'Baked goods made from flour and water'),
('Smoothies', 'Blended fruit and vegetable drinks'),
('Pasta', 'Dishes featuring pasta as the main ingredient'),
('Stir-fries', 'Quick-cooked dishes in a wok or large pan'),
('Grilled', 'Foods cooked on a grill or barbecue');

-- Ingredients Master List (Combined from database2.sql and sample.sql)
INSERT INTO Ingredients (ingredient_name, category, unit_type) VALUES
-- From database2.sql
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
('Yogurt', 'dairy', 'volume'),
-- From sample.sql
('Shrimp', 'protein', 'weight'),
('Pork belly', 'protein', 'weight'),
('Turkey breast', 'protein', 'weight'),
('Chickpeas', 'protein', 'weight'),
('Black beans', 'protein', 'weight'),
('Quinoa', 'protein', 'weight'),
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
('Brown rice', 'grain', 'weight'),
('Couscous', 'grain', 'weight'),
('Oats', 'grain', 'weight'),
('Sweet potato', 'starch', 'count'),
('Bread', 'grain', 'count'),
('Tortilla', 'grain', 'count'),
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
('Heavy cream', 'dairy', 'volume'),
('Coconut milk', 'alternative', 'volume'),
('Almond milk', 'alternative', 'volume'),
('Feta cheese', 'dairy', 'weight'),
('Mozzarella', 'dairy', 'weight'),
('Parmesan', 'dairy', 'weight'),
('Almonds', 'nuts', 'weight'),
('Walnuts', 'nuts', 'weight'),
('Pine nuts', 'nuts', 'weight'),
('Sesame seeds', 'seeds', 'weight'),
('Chia seeds', 'seeds', 'weight'),
('Lemon', 'fruit', 'count'),
('Lime', 'fruit', 'count'),
('Orange', 'fruit', 'count'),
('Apple', 'fruit', 'count'),
('Banana', 'fruit', 'count'),
('Strawberries', 'fruit', 'weight'),
('Blueberries', 'fruit', 'weight'),
('Honey', 'sweetener', 'volume'),
('Brown sugar', 'sweetener', 'weight'),
('Vanilla extract', 'flavor', 'volume'),
('Baking powder', 'leavening', 'weight'),
('Cornstarch', 'thickener', 'weight');

-- ============================================
-- 5. INSERT MAIN TABLES DATA (from sample.sql)
-- NOTE: Foreign key constraints will be checked here.
-- ============================================

-- Users Data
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


-- Recipes Data
-- The IDs below rely on the combined lookup table data.
-- Cuisine IDs: 1-Italian, 2-Thai, 3-Indian, 4-Mexican, 5-Japanese, 6-Mediterranean, 8-French, 9-Greek, 10-Korean, 11-Vietnamese, 12-Moroccan, 13-International (from database2.sql)
-- Dietary IDs: 1-Regular, 2-Vegetarian, 3-Vegan, 4-Gluten-Free (from database2.sql)
-- Category IDs: 2-Main Courses, 3-Desserts, 4-Breakfast, 9-Soups, 10-Salads, 12-Breads, 13-Smoothies, 14-Pasta (from database2.sql)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Classic Spaghetti Carbonara', 'classic-spaghetti-carbonara', 'Authentic Roman pasta dish with eggs, pecorino cheese, and guanciale. Simple ingredients creating extraordinary flavor.', 'images/recipes/carbonara.jpg', 1, 1, 14, 'Medium', 4, 15, 20, 3, TRUE),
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

-- Recipe Ingredients Data
-- Ingredient IDs must match the combined list above.
INSERT INTO Recipe_Ingredients (recipe_id, ingredient_id, quantity, unit, preparation_notes, ingredient_order) VALUES
-- Carbonara (recipe_id = 1)
(1, 24, 400, 'g', 'preferably guanciale or pancetta', 1), -- Pork belly (ID 24)
(1, 4, 4, 'large', 'room temperature', 2), -- Eggs (ID 4)
(1, 71, 100, 'g', 'freshly grated', 3), -- Parmesan (ID 71)
(1, 17, 1, 'tsp', 'freshly ground', 4), -- Black pepper (ID 17)
(1, 16, 1, 'tsp', 'for pasta water', 5), -- Salt (ID 16)

-- Pad Thai (recipe_id = 2)
(2, 7, 200, 'g', 'rice noodles, soaked', 1), -- Pasta (ID 7) - Assuming 7 is the closest to 'rice noodles'
(2, 5, 200, 'g', 'firm tofu, cubed', 2), -- Tofu (ID 5)
(2, 40, 1, 'large', 'julienned', 3), -- Carrot (ID 13) - Assuming ID 40 is Carrots in the combined list
(2, 33, 100, 'g', 'fresh bean sprouts', 4), -- Placeholder for Bean Sprouts
(2, 60, 3, 'tbsp', NULL, 5), -- Fish sauce (ID 60)
(2, 59, 2, 'tbsp', NULL, 6), -- Soy sauce (ID 59)
(2, 77, 2, 'tbsp', NULL, 7), -- Brown sugar (ID 77)
(2, 63, 50, 'g', 'crushed for garnish', 8), -- Almonds (ID 63) - Assuming 'crushed peanuts' is represented by Almonds

-- Tikka Masala (recipe_id = 3)
(3, 1, 800, 'g', 'cut into chunks', 1), -- Chicken breast (ID 1)
(3, 22, 200, 'ml', 'Greek yogurt preferred', 2), -- Yogurt (ID 22)
(3, 9, 2, 'large', 'finely chopped', 3), -- Onion (ID 9)
(3, 11, 400, 'g', 'canned tomatoes', 4), -- Tomato (ID 11) - Assuming canned tomatoes is represented by Tomato
(3, 61, 200, 'ml', NULL, 5), -- Heavy cream (ID 61)
(3, 56, 2, 'tsp', NULL, 6), -- Garam masala (ID 56)
(3, 55, 1, 'tsp', NULL, 7), -- Turmeric (ID 55)
(3, 10, 3, 'cloves', 'minced with ginger', 8), -- Garlic (ID 10)

-- Buddha Bowl (recipe_id = 4)
(4, 28, 150, 'g', 'rinsed quinoa', 1), -- Quinoa (ID 28)
(4, 52, 1, 'large', 'cubed and roasted', 2), -- Sweet Potato (ID 52) - Assuming 40 was originally sweet potato
(4, 37, 200, 'g', 'steamed florets', 3), -- Broccoli (ID 15) - Assuming 37 is the closest to broccoli
(4, 26, 240, 'g', 'canned, drained', 4), -- Chickpeas (ID 26)
(4, 43, 1, 'whole', 'sliced', 5), -- Avocado (ID 43)
(4, 69, 3, 'tbsp', 'for dressing', 6), -- Placeholder for Tahini (Original 39 - Lime Juice)
(4, 58, 2, 'tbsp', 'fresh squeezed', 7), -- Lemon juice (ID 58)

-- Green Curry (recipe_id = 16)
(16, 1, 500, 'g', 'sliced thin', 1), -- Chicken breast (ID 1)
(16, 62, 400, 'ml', 'full-fat coconut milk', 2), -- Coconut milk (ID 62)
(16, 44, 1, 'large', 'sliced', 3), -- Zucchini (ID 44) - Assuming 12 was originally Zucchini
(16, 32, 200, 'g', 'sliced', 4), -- Mushrooms (ID 32)
(16, 46, 50, 'g', 'fresh leaves', 5), -- Basil (ID 46)
(16, 60, 2, 'tbsp', NULL, 6), -- Fish sauce (ID 60)
(16, 59, 1, 'tbsp', NULL, 7); -- Soy sauce (ID 59)


-- Recipe Steps Data
INSERT INTO Recipe_Steps (recipe_id, step_number, instruction, estimated_time) VALUES
-- Carbonara steps (recipe_id = 1)
(1, 1, 'Bring a large pot of salted water to boil. Cook spaghetti according to package directions until al dente.', 12),
(1, 2, 'While pasta cooks, cut guanciale into small cubes and fry in a large pan until crispy and golden.', 8),
(1, 3, 'In a large bowl, whisk together eggs, grated pecorino romano, and freshly ground black pepper.', 3),
(1, 4, 'Reserve 1 cup of starchy pasta water before draining. Add hot pasta directly to the pan with guanciale.', 2),
(1, 5, 'Remove pan from heat immediately. Pour egg mixture over pasta, tossing vigorously to create a creamy sauce.', 3),
(1, 6, 'Add pasta water gradually if needed to achieve silky consistency. Serve immediately with extra cheese.', 2),
-- Pad Thai steps (recipe_id = 2)
(2, 1, 'Soak rice noodles in warm water for 20-30 minutes until soft and pliable. Drain well.', 25),
(2, 2, 'Press tofu to remove excess water, then cut into cubes. Pan-fry until golden on all sides.', 8),
(2, 3, 'Mix fish sauce, tamarind paste, and brown sugar in a small bowl to create the pad thai sauce.', 2),
(2, 4, 'Heat oil in a wok over high heat. Add drained noodles and sauce, stir-frying for 2-3 minutes.', 3),
(2, 5, 'Add fried tofu, julienned carrots, and bean sprouts. Continue stir-frying until vegetables are tender-crisp.', 4),
(2, 6, 'Garnish with crushed peanuts, lime wedges, and fresh cilantro. Serve immediately while hot.', 2),
-- Tikka Masala steps (recipe_id = 3)
(3, 1, 'Marinate chicken chunks in yogurt, garam masala, turmeric, and salt for at least 30 minutes.', 30),
(3, 2, 'Thread marinated chicken onto skewers and grill or broil until cooked through and slightly charred.', 15),
(3, 3, 'In the same pan, sauté finely chopped onions until golden brown and caramelized.', 12),
(3, 4, 'Add minced ginger-garlic paste and cook until fragrant, about 1 minute.', 2),
(3, 5, 'Add crushed tomatoes, remaining spices, and simmer for 15-20 minutes until thick.', 20),
(3, 6, 'Stir in heavy cream and grilled chicken. Simmer for 10 minutes until sauce coats the chicken.', 10),
(3, 7, 'Garnish with fresh cilantro and serve hot with basmati rice or naan bread.', 2);


-- Community Posts Data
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


-- Comments Data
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


-- Recipe Ratings Data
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

-- Recipe Favorites Data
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

-- Events Data
INSERT INTO Events (title, slug, description, event_date, start_time, end_time, location, max_participants, current_participants, price, image_url, is_active) VALUES
('Thanksgiving Prep Workshop', 'thanksgiving-prep-workshop', 'Master the perfect Thanksgiving feast! Learn to roast the perfect turkey, make silky gravy, and create show-stopping sides. Includes make-ahead tips and timing strategies for stress-free hosting.', '2025-11-08', '09:00:00', '15:00:00', 'FoodFusion Culinary Studio, Downtown', 18, 12, 95.00, 'images/events/thanksgiving-prep.jpg', TRUE),
('Italian Pasta Making Masterclass', 'italian-pasta-masterclass', 'Join Chef Marco for an authentic Italian pasta experience! Learn to make fresh tagliatelle, filled ravioli, and perfect gnocchi from scratch. Includes wine pairing and traditional sauce techniques.', '2025-11-12', '14:00:00', '18:00:00', 'FoodFusion Culinary Studio, Downtown', 14, 9, 89.00, 'images/events/pasta-masterclass.jpg', TRUE),
('Korean Night: K-BBQ & Banchan', 'korean-night-kbbq-banchan', 'Dive into Korean cuisine with Chef David! Master Korean BBQ techniques, create authentic banchan (side dishes), and learn the art of kimchi making. Includes soju pairing and table setting traditions.', '2025-11-15', '17:00:00', '21:00:00', 'FoodFusion Asian Kitchen, Eastside', 16, 8, 78.00, 'images/events/korean-night.jpg', TRUE),
('Plant-Based Holiday Feast', 'plant-based-holiday-feast', 'Create stunning vegan holiday dishes that will impress everyone! Learn to make walnut lentil loaf, cashew cream sauces, and decadent dairy-free desserts. Perfect for mixed dietary gatherings.', '2025-11-19', '10:00:00', '16:00:00', 'FoodFusion Culinary Studio, Downtown', 20, 15, 85.00, 'images/events/vegan-holiday.jpg', TRUE),
('Knife Skills & Butchery Basics', 'knife-skills-butchery', 'Master professional knife techniques and basic butchery skills! Learn proper cuts, knife maintenance, and how to break down whole chickens and fish. Includes premium knife care kit.', '2025-11-22', '13:00:00', '17:00:00', 'FoodFusion Professional Kitchen, Downtown', 12, 7, 110.00, 'images/events/knife-butchery.jpg', TRUE),
('Artisan Bread & Sourdough Workshop', 'artisan-bread-sourdough', 'Discover the magic of bread making with Anna! Create your own sourdough starter, learn shaping techniques, and bake artisan loaves. Take home fresh bread and starter culture.', '2025-11-26', '08:00:00', '14:00:00', 'FoodFusion Bakery Studio, Westside', 15, 11, 75.00, 'images/events/sourdough-workshop.jpg', TRUE),
('Mexican Street Food Fiesta', 'mexican-street-food-fiesta', 'Celebrate authentic Mexican flavors! Learn to make tacos al pastor, elote, tamales, and fresh salsas. Includes mezcal tasting and traditional cooking techniques with Chef Maria.', '2025-11-29', '16:00:00', '20:00:00', 'FoodFusion Outdoor Kitchen, Riverside', 22, 6, 72.00, 'images/events/mexican-fiesta.jpg', TRUE),
('Holiday Cookie Decorating', 'holiday-cookie-decorating', 'Create beautiful holiday cookies perfect for gifting! Learn royal icing techniques, piping skills, and creative decorating methods. Family-friendly event - kids welcome with adults.', '2025-12-03', '14:00:00', '17:00:00', 'FoodFusion Bakery Studio, Westside', 24, 18, 55.00, 'images/events/cookie-decorating.jpg', TRUE),
('French Pastry & Dessert Workshop', 'french-pastry-dessert', 'Master classic French pastries with Chef Sarah! Create éclairs, macarons, and tarte tatin. Learn tempering chocolate, making pastry cream, and professional presentation techniques.', '2025-12-06', '09:00:00', '15:00:00', 'FoodFusion Pastry Studio, Downtown', 12, 5, 125.00, 'images/events/french-pastry.jpg', TRUE),
('Indian Curry & Spice Blending', 'indian-curry-spice-blending', 'Explore the depths of Indian cuisine with Raj! Learn to toast and blend whole spices, create authentic curries, and master tandoori techniques. Includes spice kit to take home.', '2025-12-10', '17:00:00', '21:00:00', 'FoodFusion Spice Kitchen, Downtown', 16, 12, 82.00, 'images/events/indian-spices.jpg', TRUE),
('Holiday Cocktails & Appetizers', 'holiday-cocktails-appetizers', 'Perfect your party hosting skills! Learn to craft seasonal cocktails, elegant canapés, and impressive appetizers. Includes presentation tips and party planning strategies.', '2025-12-13', '18:00:00', '22:00:00', 'FoodFusion Event Space, Downtown', 20, 14, 68.00, 'images/events/holiday-cocktails.jpg', TRUE),
('Chocolate Making Workshop', 'chocolate-making-workshop', 'Indulge in the art of chocolate! Learn tempering, molding, and creating filled chocolates. Make truffles, bark, and bonbons perfect for holiday gifting. Includes premium chocolate kit.', '2025-12-17', '13:00:00', '18:00:00', 'FoodFusion Chocolate Lab, Innovation Center', 14, 8, 95.00, 'images/events/chocolate-workshop.jpg', TRUE),
('New Year''s Eve Elegant Dinner', 'new-years-eve-elegant-dinner', 'Ring in 2026 with style! Learn to create an elegant 5-course dinner menu featuring beef wellington, lobster bisque, and champagne desserts. Perfect for impressive entertaining.', '2025-12-20', '15:00:00', '20:00:00', 'FoodFusion Fine Dining Studio, Downtown', 10, 3, 150.00, 'images/events/nye-dinner.jpg', TRUE),
('Family Pizza Making Fun', 'family-pizza-making', 'Fun for the whole family! Learn to make pizza dough from scratch, create custom toppings, and use traditional wood-fired techniques. Each family makes multiple pizzas to enjoy together.', '2025-12-23', '11:00:00', '15:00:00', 'FoodFusion Pizza Kitchen, Riverside', 30, 22, 45.00, 'images/events/family-pizza.jpg', TRUE),
('Molecular Mixology Experience', 'molecular-mixology', 'Push the boundaries of cocktail creation! Learn spherification, smoking techniques, and edible garnishes. Create Instagram-worthy drinks using molecular gastronomy techniques.', '2025-12-27', '19:00:00', '23:00:00', 'FoodFusion Innovation Lab, Innovation Center', 12, 4, 115.00, 'images/events/molecular-mixology.jpg', TRUE),
('Comfort Food Around the World', 'comfort-food-world', 'Explore global comfort foods! Make Japanese ramen, Italian risotto, American mac and cheese, and Indian dal. Learn how different cultures define comfort through food.', '2025-12-30', '12:00:00', '17:00:00', 'FoodFusion International Kitchen, Downtown', 18, 9, 88.00, 'images/events/comfort-food-world.jpg', TRUE);

INSERT INTO resources (user_id, title, description, file_path, category_id, type_id)
VALUES
(2, 'Knife Skills Tutorial', 'Learn essential chopping and slicing techniques.', 'videos/knife_skills.mp4', 1, 4),
(2, 'Vegan Pasta Recipe Card', 'Printable recipe card for vegan pasta lovers.', 'files/vegan_pasta.pdf', 1, 5),
(2, 'Baking Basics PDF', 'Step-by-step guide to baking bread at home.', 'files/baking_basics.pdf', 1, 1),
(2, 'Healthy Cooking Video', 'Quick and healthy meals in 30 minutes.', 'videos/healthy_cooking.mp4', 1, 2),
(2, 'Grilling Techniques Tutorial', 'Master grilling meat and vegetables.', 'videos/grilling_tutorial.mp4', 1, 4),
(2, 'Salad Dressing Infographic', 'Quick guide to making 5 types of salad dressings.', 'images/salad_dressings.png', 1, 3),
(2, 'Soups & Stocks PDF', 'Essential guide to preparing soups and stock bases.', 'files/soups_stocks.pdf', 1, 1),
(2, 'Pasta Making Video', 'Learn to make fresh pasta from scratch.', 'videos/pasta_making.mp4', 1, 2),
(2, 'Dessert Recipe Card', 'Printable dessert recipe for quick sweets.', 'files/dessert_card.pdf', 1, 5);

INSERT INTO resources (user_id, title, description, file_path, category_id, type_id)
VALUES
(3, 'Renewable Energy Infographic', 'A visual guide comparing solar, wind, and hydro power.', 'files/renewable_infographic.png', 2, 3),
(3, 'Solar Energy Basics PDF', 'Introduction to solar panels and efficiency.', 'files/solar_basics.pdf', 2, 1),
(3, 'Wind Power Video', 'Explains how wind turbines generate electricity.', 'videos/wind_power.mp4', 2, 2),
(3, 'Energy Efficiency Tutorial', 'Simple steps to reduce household energy use.', 'videos/energy_efficiency.mp4', 2, 4),
(3, 'Climate Change Infographic', 'Illustrates greenhouse effect and solutions.', 'images/climate_change.png', 2, 3),
(3, 'Hydropower PDF', 'Overview of hydropower plants and efficiency.', 'files/hydropower.pdf', 2, 1),
(3, 'Sustainable Living Video', 'Practical tips for a greener lifestyle.', 'videos/sustainable_living.mp4', 2, 2);

-- User Login Attempts Data
INSERT INTO User_Login_Attempts (user_id, ip_address, attempted_at, success, user_agent) VALUES
(1, '192.168.1.100', '2024-11-20 08:30:15', TRUE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(2, '10.0.0.50', '2024-11-20 09:15:22', TRUE, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'),
(3, '172.16.0.25', '2024-11-20 10:45:33', TRUE, 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_7_1 like Mac OS X) AppleWebKit/605.1.15'),
(4, '192.168.1.105', '2024-11-20 11:20:10', TRUE, 'Mozilla/5.0 (Android 11; Mobile; rv:94.0) Gecko/94.0 Firefox/94.0'),
(5, '10.0.0.75', '2024-11-20 12:30:45', FALSE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(5, '10.0.0.75', '2024-11-20 12:31:12', FALSE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(5, '10.0.0.75', '2024-11-20 12:31:45', TRUE, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

-- Contact Messages Data
INSERT INTO Contacts (name, email, subject, message, status, priority, assigned_to) VALUES
('Alice Cooper', 'alice.cooper@email.com', 'Recipe Request: More Gluten-Free Desserts', 'Hi! I absolutely love your website and the community here. I have celiac disease and I''m always looking for new gluten-free dessert recipes. Your chocolate cake recipe was incredible! Could you please add more gluten-free dessert options? I''d especially love to see recipes for cookies, pies, and holiday treats. Thank you so much for creating such an inclusive platform!', 'in_progress', 'medium', 2),
('Bob Martinez', 'bob.martinez@email.com', 'Private Cooking Class Inquiry', 'Hello! I''m very interested in your Italian cooking masterclass, but I was wondering if you offer private sessions? I''d like to book a surprise cooking lesson for my wife''s 50th birthday. She''s been wanting to learn how to make fresh pasta for years. Could we arrange something special? I''m flexible with dates and willing to pay premium rates for a personalized experience.', 'new', 'high', NULL),
('Carol Thompson', 'carol.t@email.com', 'Website Appreciation', 'I just wanted to take a moment to express how much I appreciate your website! The recipe collection is amazing, and the step-by-step photos make everything so much easier to follow. I''ve successfully made five recipes so far, and each one turned out perfectly. The community aspect is wonderful too - I love reading other people''s cooking experiences and tips. Keep up the fantastic work!', 'resolved', 'low', 1),
('Daniel Lee', 'daniel.lee@email.com', 'Partnership Proposal - Organic Farm', 'Greetings! I represent Green Valley Organic Farm, and we''re interested in exploring partnership opportunities with FoodFusion. We could supply fresh, locally-grown organic ingredients for your cooking classes and events. We specialize in heirloom vegetables, herbs, and seasonal produce. We believe our partnership could enhance the quality of your offerings while supporting sustainable agriculture. Would you be interested in discussing this further?', 'new', 'medium', NULL),
('Eva Rodriguez', 'eva.rodriguez@email.com', 'Technical Issue: Photo Upload Problem', 'I''m having trouble uploading photos to my community posts. Every time I select an image and submit my post, the photo seems to disappear. I''ve tried different file formats (JPG, PNG) and sizes, but the problem persists. I''m using Chrome on Windows 10. This is frustrating because I love sharing pictures of my cooking results with the community. Could you please help me resolve this issue?', 'in_progress', 'high', 1),
('Frank Williams', 'frank.williams@chef.com', 'Guest Chef Collaboration', 'Hello! I''m a professional chef with 15 years of experience, and I''m interested in collaborating with FoodFusion. I specialize in modern American cuisine with farm-to-table principles. I''d love to contribute some exclusive recipes to your collection or potentially teach a masterclass. I have experience with cooking demonstrations and food photography. Would you be interested in featuring guest chefs on your platform?', 'new', 'medium', NULL),
('Grace Kim', 'grace.kim@email.com', 'Dietary Restriction Suggestions', 'I''ve been following your site for months and love the variety of recipes! As someone with multiple food allergies (nuts, shellfish, eggs), I sometimes struggle to find suitable recipes. Would it be possible to add more detailed allergen information to recipes? Maybe tags or filters for common allergens? This would make it so much easier for people like me to find safe recipes to try. Thank you for considering this suggestion!', 'new', 'low', NULL);

-- ============================================
-- 6. CREATE VIEWS AND TRIGGERS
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

-- User activity summary
CREATE VIEW User_Activity_Summary AS
SELECT 
    u.user_id,
    u.username,
    CONCAT(u.first_name, ' ', u.last_name) as full_name,
    COUNT(DISTINCT r.recipe_id) as recipes_created,
    COUNT(DISTINCT cp.post_id) as posts_created,
    COUNT(DISTINCT c.comment_id) as comments_made,
    COUNT(DISTINCT rt.rating_id) as ratings_given,
    u.created_at as member_since
FROM Users u
LEFT JOIN Recipes r ON u.user_id = r.user_id
LEFT JOIN Community_Posts cp ON u.user_id = cp.user_id
LEFT JOIN Comments c ON u.user_id = c.user_id
LEFT JOIN Recipe_Ratings rt ON u.user_id = rt.user_id
WHERE u.is_active = TRUE
GROUP BY u.user_id;

-- TRIGGERS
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
