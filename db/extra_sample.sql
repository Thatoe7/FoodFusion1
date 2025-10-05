-- FoodFusion Extra Sample Data
-- This file adds recipes for all missing cuisine, dietary, and category types.

-- ============================================
-- MISSING CUISINE TYPES
-- ============================================

-- Chinese (cuisine_id: 7)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Authentic Kung Pao Chicken', 'authentic-kung-pao-chicken', 'A classic Sichuan stir-fry with spicy chicken, peanuts, and vegetables.', 'images/pad-thai.jpg', 7, 1, 2, 'Medium', 3, 20, 15, 4, TRUE),
('Simple Egg Drop Soup', 'simple-egg-drop-soup', 'A light and comforting Chinese soup that is incredibly easy to make.', 'images/pho.jpg', 7, 2, 9, 'Easy', 4, 5, 10, 8, FALSE);

-- British (cuisine_id: 14)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Classic Shepherd''s Pie', 'classic-shepherds-pie', 'Hearty British comfort food with a rich lamb filling and mashed potato topping.', 'images/moussaka.jpg', 14, 1, 2, 'Medium', 6, 30, 45, 9, TRUE);

-- German (cuisine_id: 15)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Wiener Schnitzel', 'wiener-schnitzel', 'A traditional German dish of thin, breaded and pan-fried veal cutlet.', 'images/coq-au-vin.jpg', 15, 1, 2, 'Medium', 4, 20, 10, 9, FALSE),
('German Potato Salad', 'german-potato-salad', 'A tangy and warm potato salad made with a vinegar-based dressing.', 'images/quinoa-salad.jpg', 15, 1, 10, 'Easy', 6, 15, 25, 9, FALSE);

-- Spanish (cuisine_id: 16)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Traditional Spanish Paella', 'traditional-spanish-paella', 'A flavorful and iconic Spanish rice dish with seafood, chorizo, and saffron.', 'images/bibimbap.jpg', 16, 1, 2, 'Hard', 6, 30, 50, 5, TRUE);

-- Lebanese (cuisine_id: 17)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Hummus with Tahini', 'hummus-with-tahini', 'A creamy and smooth Lebanese dip made from chickpeas and tahini.', 'images/buddha-bowl.jpg', 17, 3, 1, 'Easy', 8, 10, 0, 7, FALSE);

-- Myanmar (cuisine_id: 18)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Burmese Tea Leaf Salad (Laphet Thoke)', 'burmese-tea-leaf-salad', 'A unique and savory salad from Myanmar with fermented tea leaves and crunchy toppings.', 'images/healthy-eating.jpg', 18, 2, 10, 'Medium', 4, 20, 5, 4, FALSE);

-- ============================================
-- MISSING DIETARY TYPES
-- ============================================

-- Keto (dietary_id: 5)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Keto Cauliflower Mac and Cheese', 'keto-cauliflower-mac-cheese', 'A creamy and cheesy low-carb alternative to traditional mac and cheese.', 'images/carbonara.jpg', 13, 5, 2, 'Medium', 4, 15, 25, 7, TRUE);

-- Paleo (dietary_id: 6)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Paleo Sweet Potato Brownies', 'paleo-sweet-potato-brownies', 'Rich and fudgy grain-free brownies made with sweet potatoes.', 'images/chocolate-cake.jpg', 13, 6, 3, 'Medium', 12, 20, 35, 2, FALSE);

-- Dairy-Free (dietary_id: 7)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Dairy-Free Butter Chicken', 'dairy-free-butter-chicken', 'A creamy and flavorful Indian curry made with coconut milk instead of dairy.', 'images/tikka-masala.jpg', 3, 7, 2, 'Medium', 4, 20, 30, 6, FALSE);

-- Low-Carb (dietary_id: 8)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Low-Carb Bell Pepper Nachos', 'low-carb-bell-pepper-nachos', 'A healthy and delicious low-carb version of nachos using bell peppers instead of chips.', 'images/beef-tacos.jpg', 4, 8, 1, 'Easy', 4, 15, 15, 5, FALSE);

-- Halal (dietary_id: 9)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Halal Chicken Shawarma Plate', 'halal-chicken-shawarma-plate', 'A delicious plate of Halal chicken shawarma with all the fixings.', 'images/tagine.jpg', 6, 9, 2, 'Medium', 2, 20, 15, 6, TRUE);

-- Kosher (dietary_id: 10)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Classic Beef Brisket (Kosher)', 'classic-beef-brisket-kosher', 'A tender and flavorful beef brisket, perfect for a Kosher holiday meal.', 'images/coq-au-vin.jpg', 13, 10, 2, 'Hard', 8, 30, 240, 9, FALSE);

-- Low-Sodium (dietary_id: 11)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Low-Sodium Herb-Crusted Salmon', 'low-sodium-herb-crusted-salmon', 'A heart-healthy and flavorful salmon dish made with no added salt.', 'images/healthy-eating.jpg', 6, 11, 2, 'Easy', 2, 10, 15, 7, FALSE);

-- High-Protein (dietary_id: 12)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('High-Protein Lentil Soup', 'high-protein-lentil-soup', 'A hearty and satisfying soup packed with plant-based protein.', 'images/pho.jpg', 13, 12, 9, 'Easy', 6, 15, 40, 7, TRUE);

-- Raw (dietary_id: 13)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Raw Vegan Pad Thai', 'raw-vegan-pad-thai', 'A vibrant and healthy raw version of Pad Thai with spiralized vegetables.', 'images/pad-thai.jpg', 2, 13, 10, 'Medium', 2, 25, 0, 11, FALSE);

-- ============================================
-- MISSING RECIPE CATEGORIES
-- ============================================

-- Appetizers (category_id: 1)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Bruschetta with Tomato and Basil', 'bruschetta-tomato-basil', 'A classic Italian appetizer with fresh tomatoes, garlic, and basil on toasted bread.', 'images/caprese.jpg', 1, 2, 1, 'Easy', 6, 15, 5, 3, TRUE);

-- Lunch (category_id: 5)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Turkey Club Sandwich', 'turkey-club-sandwich', 'A classic triple-decker sandwich perfect for a hearty lunch.', 'images/avocado-toast.jpg', 13, 1, 5, 'Easy', 1, 10, 5, 1, FALSE);

-- Dinner (category_id: 6)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('One-Pan Roasted Chicken and Veggies', 'one-pan-roast-chicken-veggies', 'An easy and delicious weeknight dinner with minimal cleanup.', 'images/coq-au-vin.jpg', 8, 1, 6, 'Easy', 4, 15, 45, 9, TRUE);

-- Snacks (category_id: 7)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Homemade Granola Bars', 'homemade-granola-bars', 'Healthy and customizable granola bars for a perfect on-the-go snack.', 'images/cookie-swap.jpg', 13, 2, 7, 'Easy', 12, 10, 25, 7, FALSE);

-- Beverages (category_id: 8)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Classic Mojito', 'classic-mojito', 'A refreshing Cuban cocktail with mint, lime, and rum.', 'images/live-pasta.jpg', 13, 3, 8, 'Easy', 1, 5, 0, 5, FALSE);

-- Sides (category_id: 11)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Creamy Garlic Mashed Potatoes', 'creamy-garlic-mashed-potatoes', 'The perfect side dish for any meal, fluffy and full of garlic flavor.', 'images/ramen-naruto.jpg', 13, 1, 11, 'Easy', 6, 10, 20, 1, FALSE);

-- Smoothies (category_id: 13)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Green Detox Smoothie', 'green-detox-smoothie', 'A healthy and delicious smoothie packed with spinach, fruit, and other superfoods.', 'images/buddha-bowl.jpg', 13, 3, 13, 'Easy', 2, 5, 0, 7, TRUE);

-- Stir-fries (category_id: 15)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Beef and Broccoli Stir-Fry', 'beef-broccoli-stir-fry', 'A quick and easy Chinese-American stir-fry that is better than takeout.', 'images/bibimbap.jpg', 7, 1, 15, 'Easy', 4, 15, 10, 4, FALSE);

-- Grilled (category_id: 16)
INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured) VALUES
('Grilled Chicken Skewers with Peanut Sauce', 'grilled-chicken-skewers-peanut-sauce', 'Tender grilled chicken skewers with a delicious and creamy Thai peanut sauce.', 'images/pad-thai.jpg', 2, 1, 16, 'Medium', 4, 25, 15, 10, TRUE);