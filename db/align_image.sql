UPDATE Recipes SET image_url = 'images/carbonara.jpg' WHERE slug = 'classic-spaghetti-carbonara';
UPDATE Recipes SET image_url = 'images/pad-thai.jpg' WHERE slug = 'vegetarian-pad-thai';
UPDATE Recipes SET image_url = 'images/tikka-masala.jpg' WHERE slug = 'chicken-tikka-masala';
UPDATE Recipes SET image_url = 'images/buddha-bowl.jpg' WHERE slug = 'vegan-buddha-bowl';
UPDATE Recipes SET image_url = 'images/ramen.jpg' WHERE slug = 'tonkotsu-ramen';
UPDATE Recipes SET image_url = 'images/quinoa-salad.jpg' WHERE slug = 'mediterranean-quinoa-salad';
UPDATE Recipes SET image_url = 'images/beef-tacos.jpg' WHERE slug = 'street-style-beef-tacos';
UPDATE Recipes SET image_url = 'images/chocolate-cake.jpg' WHERE slug = 'gluten-free-chocolate-cake';
UPDATE Recipes SET image_url = 'images/moussaka.jpg' WHERE slug = 'greek-moussaka';
UPDATE Recipes SET image_url = 'images/pho.jpg' WHERE slug = 'vietnamese-pho-bo';
UPDATE Recipes SET image_url = 'images/caprese.jpg' WHERE slug = 'caprese-salad';
UPDATE Recipes SET image_url = 'images/bibimbap.jpg' WHERE slug = 'korean-bibimbap';
UPDATE Recipes SET image_url = 'images/tagine.jpg' WHERE slug = 'moroccan-lamb-tagine';
UPDATE Recipes SET image_url = 'images/avocado-toast.jpg' WHERE slug = 'avocado-toast-supreme';
UPDATE Recipes SET image_url = 'images/coq-au-vin.jpg' WHERE slug = 'french-coq-au-vin';

-- Note: Some image URLs in the sample data did not have corresponding images in the images directory.
-- 'images/recipes/green-curry.jpg'
-- 'images/recipes/sourdough.jpg'
-- 'images/recipes/power-bowl.jpg'
-- 'images/recipes/risotto-milanese.jpg'
-- 'images/recipes/kimchi-fried-rice.jpg'
-- 'images/recipes/tonkotsu-ramen.jpg' was changed to 'images/ramen.jpg'
-- 'images/recipes/pho-bo.jpg' was changed to 'images/pho.jpg'
-- 'images/recipes/lamb-tagine.jpg' was changed to 'images/tagine.jpg'

-- Event Image Updates
UPDATE Events SET image_url = 'images/harvest-festival.jpg' WHERE slug = 'thanksgiving-prep-workshop';
UPDATE Events SET image_url = 'images/live-pasta.jpg' WHERE slug = 'italian-pasta-masterclass';
UPDATE Events SET image_url = 'images/ramen-naruto.jpg' WHERE slug = 'korean-night-kbbq-banchan';
UPDATE Events SET image_url = 'images/healthy-eating.jpg' WHERE slug = 'plant-based-holiday-feast';
UPDATE Events SET image_url = 'images/beef-tacos.jpg' WHERE slug = 'knife-skills-butchery';
UPDATE Events SET image_url = 'images/french-pastry.jpg' WHERE slug = 'artisan-bread-sourdough';
UPDATE Events SET image_url = 'images/bibimbap.jpg' WHERE slug = 'mexican-street-food-fiesta';
UPDATE Events SET image_url = 'images/cookie-swap.jpg' WHERE slug = 'holiday-cookie-decorating';
UPDATE Events SET image_url = 'images/french-pastry.jpg' WHERE slug = 'french-pastry-dessert';
UPDATE Events SET image_url = 'images/tikka-masala.jpg' WHERE slug = 'indian-curry-spice-blending';
UPDATE Events SET image_url = 'images/valentine-dinner.jpg' WHERE slug = 'holiday-cocktails-appetizers';
UPDATE Events SET image_url = 'images/chocolate-cake.jpg' WHERE slug = 'chocolate-making-workshop';
UPDATE Events SET image_url = 'images/carbonara.jpg' WHERE slug = 'new-years-eve-elegant-dinner';
UPDATE Events SET image_url = 'images/caprese.jpg' WHERE slug = 'family-pizza-making';
UPDATE Events SET image_url = 'images/buddha-bowl.jpg' WHERE slug = 'molecular-mixology';
UPDATE Events SET image_url = 'images/quinoa-salad.jpg' WHERE slug = 'comfort-food-world';