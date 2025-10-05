<?php
require_once 'includes/session.php';
require_once 'includes/db_connect.php';

$pdo = getDB();
$user = getCurrentUser();
$user_logged_in = isLoggedIn();

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Handle delete (admin/mod only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    if (!$user_logged_in || !in_array($user['role'] ?? '', ['admin','moderator'])) {
        $_SESSION['error'] = 'You do not have permission to delete events.';
        header('Location: event-details.php');
        exit;
    }
    if (!checkCSRFToken()) {
        $_SESSION['error'] = 'Invalid request token.';
        header('Location: event-details.php');
        exit;
    }
    $event_id = (int)($_POST['event_id'] ?? 0);
    if ($event_id > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM Events WHERE event_id = ?');
            $stmt->execute([$event_id]);
            $_SESSION['success'] = 'Event deleted successfully.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Failed to delete event.';
        }
    }
    header('Location: event-details.php');
    exit;
}

// Fetch all upcoming events
try {
    $stmt = $pdo->prepare("
        SELECT e.event_id, e.title, e.slug, e.description, e.full_description, 
            e.event_date, e.start_time, e.end_time, e.location, 
            e.max_participants, e.current_participants, e.price, e.image_url,
            u.first_name, u.last_name
        FROM Events e
        LEFT JOIN Users u ON e.user_id = u.user_id
        WHERE e.event_date >= CURDATE() AND e.is_active = TRUE
        ORDER BY e.event_date ASC, e.start_time ASC
    ");
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $events = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - FoodFusion</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <style>
        :root {
            --primary: #1C1C1C;
            --secondary: #2d2d2d;
            --light: #f5f6fa;
            --dark: #1a1d29;
            --gray: #6b7280;
            --accent: #6C5CE7;
            --accent-light: #A29BFE;
            --card-radius: 15px;
            --transition: all 0.3s ease;
            --success-color: #55da5c;
            --error-color: #e74c3c;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: var(--light); 
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .page-hero {
            padding: 140px 0 60px;
            text-align: center;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.1) 0%, rgba(162, 155, 254, 0.1) 100%);
            position: relative;
            overflow: hidden;
        }
        
        .page-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), 
                url('https://images.unsplash.com/photo-1543353071-087092ec393a?q=80&w=2070&auto=format&fit=crop') no-repeat center center;
            background-size: cover;
            z-index: -1;
        }
        
        .page-hero h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }
        
        .page-hero p {
            font-size: 1.2rem;
            color: rgba(255, 255, 255, 0.8);
            max-width: 600px;
            margin: 0 auto 2rem;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }
        
        .btn {
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            font-size: 1rem;
        }
        
        .btn-primary {
            background-color: rgba(108, 92, 231, 0.8);
            backdrop-filter: blur(1px);
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .btn-primary:hover {
            background-color: rgba(108, 92, 231, 0.9);
            backdrop-filter: blur(10px);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--light);
            border: 2px solid var(--light);
            padding: 10px 20px;
        }
        
        .btn-outline:hover {
            background-color: var(--light);
            color: var(--dark);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: transparent;
            color: var(--error-color);
            border: 2px solid var(--error-color);
            padding: 10px 20px;
        }
        
        .btn-danger:hover {
            background-color: var(--error-color);
            color: var(--light);
            transform: translateY(-2px);
        }
        
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 2rem;
            padding: 3rem 0;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            border: 2px dashed rgba(255, 255, 255, 0.2);
            margin: 2rem 0;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: rgba(255, 255, 255, 0.3);
            margin-bottom: 1rem;
        }
        
        .empty-state h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2rem;
        }
        
        /* Event Cards - Dark Theme */
        .event-card {
            background: rgba(255, 255, 255, 0.08);
            padding: 1rem;
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            overflow: hidden;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .event-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }
        
        .card-visual {
            height: 200px;
            position: relative;
            overflow: hidden;
        }
        
        .event-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .event-card:hover .event-image {
            transform: scale(1.05);
        }
        
        .date-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            background: rgba(28, 28, 28, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 10px;
            text-align: center;
            min-width: 60px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        
        .month {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .day {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--light);
            line-height: 1;
        }
        
        .event-category-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: var(--accent);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .card-content {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .event-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 10px;
            line-height: 1.3;
        }
        
        .event-description {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 20px;
            flex-grow: 1;
        }
        
        .event-meta {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 16px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }
        
        .meta-row {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }
        
        .meta-row i {
            color: var(--accent);
            width: 16px;
            text-align: center;
        }
        
        .card-footer {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .view-details-btn {
            padding: 10px 20px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
        }
        
        .view-details-btn:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }
        
        /* Admin action buttons */
        .admin-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .admin-actions form {
            margin: 0;
        }
        
        /* Alert messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin: 1rem 0;
            background: rgba(255, 255, 255, 0.1);
            border-left: 4px solid var(--accent);
        }
        
        .alert-success {
            border-left-color: var(--success-color);
            background: rgba(85, 218, 92, 0.1);
        }
        
        .alert-error {
            border-left-color: var(--error-color);
            background: rgba(231, 76, 60, 0.1);
        }
        
        /* Modal styles */
        .event-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            padding: 20px;
        }
        
        .modal-content {
            background: rgba(28, 28, 28, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--card-radius);
            max-width: 800px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        
        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: rgba(255, 255, 255, 0.7);
            z-index: 1;
            transition: var(--transition);
        }
        
        .modal-close:hover {
            color: var(--accent);
        }
        
        @media (max-width: 768px) {
            .page-hero {
                padding: 120px 0 40px;
            }
            
            .page-hero h1 {
                font-size: 2rem;
            }
            
            .events-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .card-footer {
                flex-direction: column;
            }
            
            .admin-actions {
                justify-content: center;
            }
        }
        
        @media (max-width: 992px) {
            .events-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    
    <section class="page-hero">
        <div class="container">
            <h1>Upcoming Events</h1>
            <p>Join our culinary workshops, cooking classes, and food experiences</p>
            
            <?php if ($user_logged_in && in_array($user['role'] ?? '', ['admin','moderator'])): ?>
                <a href="events/create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create New Event
                </a>
            <?php endif; ?>
        </div>
    </section>
    
    <section class="container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo h($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo h($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($events)): ?>
            <div class="empty-state">
                <i class="far fa-calendar-times"></i>
                <h2>No Upcoming Events</h2>
                <p>Check back soon for exciting culinary experiences!</p>
                <?php if ($user_logged_in && in_array($user['role'] ?? '', ['admin','moderator'])): ?>
                    <a href="events/create.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create First Event
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="events-grid">
                <?php foreach ($events as $index => $e): 
                    $dateObj = DateTime::createFromFormat('Y-m-d', $e['event_date']);
                    $day = $dateObj ? $dateObj->format('d') : '';
                    $month = $dateObj ? $dateObj->format('M') : '';
                    $time = !empty($e['start_time']) ? date('g:i A', strtotime($e['start_time'])) : '';
                    
                    $gradients = [
                        'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                        'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                        'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                        'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                        'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
                        'linear-gradient(135deg, #30cfd0 0%, #330867 100%)'
                    ];
                    $defaultGradient = $gradients[$index % count($gradients)];
                ?>
                <article class="event-card">
                    <div class="card-visual">
                        <?php if (!empty($e['image_url'])): ?>
                            <img src="<?php echo h($e['image_url']); ?>" 
                                 alt="<?php echo h($e['title']); ?>" 
                                 class="event-image">
                        <?php else: ?>
                            <div style="width:100%; height:100%; background: <?php echo $defaultGradient; ?>; display:flex; align-items:center; justify-content:center;">
                                <i class="fas fa-utensils" style="font-size: 3rem; color: rgba(255,255,255,0.9);"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="date-badge">
                            <div class="month"><?php echo h($month); ?></div>
                            <div class="day"><?php echo h($day); ?></div>
                        </div>
                        
                        <div class="event-category-badge">Workshop</div>
                    </div>
                    
                    <div class="card-content">
                        <h3 class="event-title"><?php echo h($e['title']); ?></h3>
                        <p class="event-description"><?php echo h($e['description']); ?></p>
                        
                        <div class="event-meta">
                            <?php if ($time): ?>
                            <div class="meta-row">
                                <i class="far fa-clock"></i>
                                <span><?php echo h($time); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($e['location'])): ?>
                            <div class="meta-row">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo h($e['location']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($e['price'] > 0): ?>
                            <div class="meta-row">
                                <i class="fas fa-ticket-alt"></i>
                                <span>$<?php echo number_format($e['price'], 2); ?></span>
                            </div>
                            <?php else: ?>
                            <div class="meta-row" style="color: var(--success-color); font-weight: 600;">
                                <i class="fas fa-check-circle"></i>
                                <span>Free Event</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-footer">
                        <button class="view-details-btn" 
                                onclick='openEventModal(<?php echo json_encode($e, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                            View Details
                            <i class="fas fa-arrow-right"></i>
                        </button>
                        
                        <?php if ($user_logged_in && in_array($user['role'] ?? '', ['admin','moderator'])): ?>
                        <div class="admin-actions">
                            <a class="btn btn-outline" href="events/edit.php?id=<?php echo (int)$e['event_id']; ?>">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <form method="POST" action="event-details.php" onsubmit="return confirm('Are you sure you want to delete this event? This action cannot be undone.');">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="event_id" value="<?php echo (int)$e['event_id']; ?>">
                                <button class="btn btn-danger" name="delete_event" value="1" type="submit">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    
    <!-- Event Modal -->
    <div class="event-modal" id="event-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeEventModal()">&times;</button>
            <div id="event-modal-content"></div>
        </div>
    </div>
    
    <script>
    function openEventModal(eventData) {
        const modal = document.getElementById('event-modal');
        const content = document.getElementById('event-modal-content');
        
        // Format date and time
        const dateObj = new Date(eventData.event_date + 'T00:00:00');
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const formattedDate = dateObj.toLocaleDateString('en-US', options);
        
        const startTime = eventData.start_time ? new Date('1970-01-01T' + eventData.start_time).toLocaleTimeString('en-US', { 
            hour: 'numeric', 
            minute: '2-digit',
            hour12: true 
        }) : '';
        
        const endTime = eventData.end_time ? new Date('1970-01-01T' + eventData.end_time).toLocaleTimeString('en-US', { 
            hour: 'numeric', 
            minute: '2-digit',
            hour12: true 
        }) : '';
        
        const timeDisplay = startTime && endTime ? `${startTime} - ${endTime}` : startTime;
        
        // Build modal content
        content.innerHTML = `
            <div style="padding: 2rem;">
                ${eventData.image_url ? `
                    <img src="${eventData.image_url}" alt="${eventData.title}" style="width:100%; height:250px; object-fit:cover; border-radius:12px; margin-bottom:1.5rem;">
                ` : ''}
                
                <div style="margin-bottom: 1.5rem;">
                    <h2 style="font-family: 'Poppins', sans-serif; font-size:1.8rem; font-weight:600; color:var(--light); margin-bottom:0.5rem;">${eventData.title}</h2>
                    ${eventData.first_name ? `
                        <p style="color: rgba(255, 255, 255, 0.7);">Hosted by ${eventData.first_name} ${eventData.last_name}</p>
                    ` : ''}
                </div>
                
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem; margin-bottom:1.5rem; padding:1.5rem; background:rgba(255,255,255,0.05); border-radius:12px;">
                    <div style="display:flex; align-items:center; gap:0.5rem; color:var(--light);">
                        <i class="far fa-calendar" style="color:var(--accent);"></i>
                        <span>${formattedDate}</span>
                    </div>
                    ${timeDisplay ? `
                        <div style="display:flex; align-items:center; gap:0.5rem; color:var(--light);">
                            <i class="far fa-clock" style="color:var(--accent);"></i>
                            <span>${timeDisplay}</span>
                        </div>
                    ` : ''}
                    ${eventData.location ? `
                        <div style="display:flex; align-items:center; gap:0.5rem; color:var(--light);">
                            <i class="fas fa-map-marker-alt" style="color:var(--accent);"></i>
                            <span>${eventData.location}</span>
                        </div>
                    ` : ''}
                    ${eventData.price > 0 ? `
                        <div style="display:flex; align-items:center; gap:0.5rem; color:var(--light);">
                            <i class="fas fa-tag" style="color:var(--accent);"></i>
                            <span>$${parseFloat(eventData.price).toFixed(2)}</span>
                        </div>
                    ` : ''}
                </div>
                
                <div style="line-height:1.6; color:rgba(255,255,255,0.9); margin-bottom:1.5rem;">
                    ${eventData.full_description ? eventData.full_description : eventData.description}
                </div>
                
                <div style="display:flex; gap:1rem; justify-content:flex-end; margin-top:2rem;">
                    <button class="btn btn-outline" onclick="closeEventModal()">Close</button>
                    ${eventData.price > 0 ? `
                        <button class="btn btn-primary" onclick="location.href='event.php?id=${eventData.event_id}'">
                            Register Now
                        </button>
                    ` : `
                        <button class="btn btn-primary" onclick="location.href='event.php?id=${eventData.event_id}'">
                            Learn More
                        </button>
                    `}
                </div>
            </div>
        `;
        
        modal.style.display = 'flex';
    }

    function closeEventModal() {
        document.getElementById('event-modal').style.display = 'none';
    }

    // Close modal when clicking outside
    document.getElementById('event-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeEventModal();
        }
    });

    // Open modal from URL parameter
    document.addEventListener('DOMContentLoaded', function() {
        const params = new URLSearchParams(window.location.search);
        const openId = parseInt(params.get('open') || '0', 10);
        if (openId > 0 && window.location.hash === '#open') {
            try {
                const eventsData = <?php echo json_encode($events, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                const eventData = eventsData.find(e => parseInt(e.event_id, 10) === openId);
                if (eventData) {
                    openEventModal(eventData);
                }
            } catch (e) {
                console.error('Failed to open event modal from URL:', e);
            }
        }
    });
    </script>
</body>
</html>