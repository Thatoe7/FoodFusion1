<?php
/**
 * Sample Data Insertion Script for FoodFusion
 * Run this script to populate the database with sample data for testing
 */

require_once '../includes/db_connect.php';

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    echo "Inserting sample data...\n";

    // Sample Users
    $users = [
        ['admin', 'Admin', 'User', 'admin@foodfusion.com', password_hash('admin123', PASSWORD_BCRYPT), 'admin'],
        ['john_chef', 'John', 'Smith', 'john@example.com', password_hash('password123', PASSWORD_BCRYPT), 'user'],
        ['maria_cook', 'Maria', 'Garcia', 'maria@example.com', password_hash('password123', PASSWORD_BCRYPT), 'user'],
        ['chef_tony', 'Tony', 'Romano', 'tony@example.com', password_hash('password123', PASSWORD_BCRYPT), 'user'],
        ['sarah_baker', 'Sarah', 'Johnson', 'sarah@example.com', password_hash('password123', PASSWORD_BCRYPT), 'user']
    ];

    $stmt = $pdo->prepare("INSERT INTO Users (username, first_name, last_name, email, password_hash, role, is_active, email_verified) VALUES (?, ?, ?, ?, ?, ?, 1, 1)");
    foreach ($users as $user) {
        $stmt->execute($user);
    }
    echo "✓ Users inserted\n";

    // Sample Recipes
    $recipes = [
        [
            'Classic Spaghetti Carbonara',
            'classic-spaghetti-carbonara',
            'A traditional Italian pasta dish with eggs, cheese, pancetta, and pepper.',
            'images/carbonara.jpg',
            1, // Italian cuisine
            1, // Regular dietary
            2, // Main Courses category
            'Medium',
            4,
            15,
            20,
            2, // john_chef user_id
            1, // is_featured
            1  // is_published
        ],
        [
            'Thai Pad Thai',
            'thai-pad-thai',
            'Sweet and savory stir-fried rice noodles with shrimp, tofu, and peanuts.',
            'images/pad-thai.jpg',
            2, // Thai cuisine
            1, // Regular dietary
            2, // Main Courses
            'Medium',
            4,
            10,
            15,
            3, // maria_cook
            1,
            1
        ],
        [
            'Chicken Tikka Masala',
            'chicken-tikka-masala',
            'Creamy and flavorful Indian curry with tender chicken pieces.',
            'images/tikka-masala.jpg',
            3, // Indian cuisine
            1, // Regular dietary
            2, // Main Courses
            'Hard',
            6,
            30,
            45,
            4, // chef_tony
            1,
            1
        ],
        [
            'Avocado Toast',
            'avocado-toast',
            'Simple and healthy breakfast with mashed avocado on sourdough bread.',
            'images/avocado-toast.jpg',
            13, // International
            2, // Vegetarian
            4, // Breakfast
            'Easy',
            2,
            5,
            5,
            5, // sarah_baker
            0,
            1
        ],
        [
            'Chocolate Lava Cake',
            'chocolate-lava-cake',
            'Decadent individual chocolate cakes with molten chocolate center.',
            'images/chocolate-cake.jpg',
            8, // French
            1, // Regular
            3, // Desserts
            'Hard',
            4,
            20,
            12,
            2, // john_chef
            1,
            1
        ],
        [
            'Greek Moussaka',
            'greek-moussaka',
            'Traditional Greek casserole with layers of eggplant, meat, and béchamel sauce.',
            'images/moussaka.jpg',
            9, // Greek
            1, // Regular
            2, // Main Courses
            'Hard',
            8,
            45,
            60,
            4, // chef_tony
            1,
            1
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO Recipes (title, slug, description, image_url, cuisine_id, dietary_id, category_id, difficulty, servings, prep_time, cook_time, user_id, is_featured, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($recipes as $recipe) {
        $stmt->execute($recipe);
    }
    echo "✓ Recipes inserted\n";

    // Sample Events
    $events = [
        [
            'Italian Cooking Masterclass',
            'italian-cooking-masterclass',
            'Learn to make authentic Italian dishes from a professional chef.',
            date('Y-m-d', strtotime('+7 days')),
            '18:00:00',
            '21:00:00',
            'FoodFusion Culinary Studio',
            20,
            5,
            75.00,
            'images/live-pasta.jpg',
            1
        ],
        [
            'Thai Street Food Workshop',
            'thai-street-food-workshop',
            'Discover the secrets of Thai street food in this hands-on workshop.',
            date('Y-m-d', strtotime('+14 days')),
            '17:30:00',
            '20:30:00',
            'Downtown Kitchen Space',
            15,
            8,
            65.00,
            'images/pad-thai.jpg',
            1
        ],
        [
            'Pastry & Desserts Class',
            'pastry-desserts-class',
            'Master the art of French pastry and create beautiful desserts.',
            date('Y-m-d', strtotime('+21 days')),
            '14:00:00',
            '17:00:00',
            'Pastry Academy',
            12,
            3,
            85.00,
            'images/french-pastry.jpg',
            1
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO Events (title, slug, description, event_date, start_time, end_time, location, max_participants, current_participants, price, image_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($events as $event) {
        $stmt->execute($event);
    }
    echo "✓ Events inserted\n";

    // Sample Community Posts
    $posts = [
        [
            2, // john_chef
            'My First Attempt at Sourdough Bread',
            'After weeks of nurturing my sourdough starter, I finally baked my first loaf! The crust is golden and crispy, and the crumb has beautiful holes. The tangy flavor is incredible. Any tips for getting an even better oven spring?',
            null, // no image
            null, // no linked recipe
            1,
            15
        ],
        [
            3, // maria_cook
            'Best Local Markets for Fresh Ingredients',
            'I\'ve been exploring different farmers markets in the city, and I wanted to share some hidden gems I\'ve discovered. The produce quality makes such a difference in cooking! Here are my top 5 recommendations...',
            null,
            null,
            1,
            8
        ],
        [
            4, // chef_tony
            'Knife Skills Workshop - Key Takeaways',
            'Just attended an amazing knife skills workshop and learned so much! Proper knife technique really does make cooking faster and safer. The julienne technique was a game-changer for my mise en place.',
            null,
            null,
            1,
            12
        ],
        [
            5, // sarah_baker
            'Vegan Baking Substitutions That Actually Work',
            'As someone who recently went vegan, I\'ve been experimenting with egg and dairy substitutes in baking. Here are the combinations that have given me the best results so far...',
            null,
            null,
            1,
            20
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO Community_Posts (user_id, title, content, image_url, recipe_id, is_published, view_count) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($posts as $post) {
        $stmt->execute($post);
    }
    echo "✓ Community posts inserted\n";

    // Sample Comments
    $comments = [
        [1, null, 3, 'Looks amazing! I love the color of that crust. What hydration percentage did you use for the dough?', 1],
        [1, null, 4, 'Great tips! I\'ll definitely try the claw grip technique you mentioned.', 1],
        [2, null, 2, 'Thanks for sharing! I\'ve been looking for good markets in the area.', 1],
        [3, null, 5, 'Aquafaba works great as an egg substitute in most recipes. Have you tried it?', 1],
        [4, null, 2, 'The Sunday market downtown is my favorite too! Their heirloom tomatoes are incredible.', 1]
    ];

    $stmt = $pdo->prepare("INSERT INTO Comments (post_id, recipe_id, user_id, comment_text, is_approved) VALUES (?, ?, ?, ?, ?)");
    foreach ($comments as $comment) {
        $stmt->execute($comment);
    }
    echo "✓ Comments inserted\n";

    // Sample Recipe Ratings
    $ratings = [
        [1, 2, 5, 'Perfect recipe! Followed it exactly and it turned out amazing.'],
        [1, 3, 4, 'Really good, but I found it a bit salty. Next time I\'ll reduce the pancetta.'],
        [2, 2, 5, 'Best Pad Thai I\'ve ever made at home!'],
        [2, 4, 4, 'Great flavors, took a bit longer than expected but worth it.'],
        [3, 3, 5, 'Restaurant quality! The spice blend is perfect.'],
        [3, 4, 4, 'Delicious curry, my family loved it.'],
        [4, 5, 3, 'Good recipe but could use more seasoning.'],
        [5, 2, 5, 'Simple but perfect! Great for busy mornings.']
    ];

    $stmt = $pdo->prepare("INSERT INTO Recipe_Ratings (recipe_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)");
    foreach ($ratings as $rating) {
        $stmt->execute($rating);
    }
    echo "✓ Recipe ratings inserted\n";

    // Sample Recipe Favorites
    $favorites = [
        [1, 2], [1, 3], [1, 5], // Carbonara favorites
        [2, 2], [2, 3], // Pad Thai favorites
        [3, 4], [3, 5], // Tikka Masala favorites
        [4, 3], [4, 5], // Avocado Toast favorites
        [5, 2], [5, 4] // Chocolate Cake favorites
    ];

    $stmt = $pdo->prepare("INSERT INTO Recipe_Favorites (recipe_id, user_id) VALUES (?, ?)");
    foreach ($favorites as $favorite) {
        $stmt->execute($favorite);
    }
    echo "✓ Recipe favorites inserted\n";

    $pdo->commit();
    echo "\n✅ All sample data inserted successfully!\n";
    echo "\nTest Users:\n";
    echo "- Admin: admin@foodfusion.com / admin123\n";
    echo "- John: john@example.com / password123\n";
    echo "- Maria: maria@example.com / password123\n";
    echo "- Tony: tony@example.com / password123\n";
    echo "- Sarah: sarah@example.com / password123\n";

} catch (Exception $e) {
    $pdo->rollback();
    echo "❌ Error inserting sample data: " . $e->getMessage() . "\n";
    exit(1);
}
?>