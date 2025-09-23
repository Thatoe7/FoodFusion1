# FoodFusion Project Roadmap

## Phase 1: Database Setup (10 marks)

### 1.1 Database Design
- Create MySQL database named `foodfusion_db`
- Design tables with proper relationships:
  - `users` (id, first_name, last_name, email, password, created_at, failed_attempts, locked_until)
  - `recipes` (id, title, description, cuisine_type, difficulty, ingredients, instructions, user_id, created_at)
  - `community_posts` (id, title, content, user_id, created_at)
  - `contact_messages` (id, name, email, message, created_at)

### 1.2 Implementation
```sql
-- Example users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    failed_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL
);
```

## Phase 2: Authentication System (10 marks)

### 2.1 Registration System (5 marks)
- Create `register.php` with form validation
- Hash passwords using `password_hash()`
- Store user data securely in database

### 2.2 Login System with Lockout (5 marks)
- Create `login.php` with client-side lockout functionality
- JavaScript-based attempt tracking (as per your preference)
- 3-minute lockout after 3 failed attempts
- Reset mechanism

**Client-side lockout implementation:**
```javascript
// Store failed attempts in localStorage
function handleFailedLogin() {
    let attempts = parseInt(localStorage.getItem('loginAttempts') || '0');
    attempts++;
    localStorage.setItem('loginAttempts', attempts);
    
    if (attempts >= 3) {
        const lockoutTime = new Date().getTime() + (3 * 60 * 1000); // 3 minutes
        localStorage.setItem('lockoutUntil', lockoutTime);
        showLockoutMessage();
    }
}
```

## Phase 3: Web Pages Development (40 marks)

### 3.1 Homepage (8 marks)
- **Header**: Responsive navigation bar
- **Hero Section**: Mission statement and visual appeal
- **Featured Content**: Recipe showcase, news feed
- **Events Carousel**: Upcoming cooking events
- **Footer**: Social media links, privacy policy

### 3.2 About Us (5 marks)
- Company philosophy and values
- Team information
- Mission statement
- Clean, professional layout

### 3.3 Recipe Collection (5 marks)
- **Categories**: Cuisine type, dietary preferences, difficulty
- **Search/Filter**: JavaScript-based filtering
- **Recipe Cards**: Image, title, brief description
- **Responsive Grid**: Mobile-friendly layout

### 3.4 Community Cookbook (8 marks)
- **Recipe Submission Form**: Title, ingredients, instructions
- **Display Area**: Community-submitted recipes
- **User Interaction**: Comments or ratings (if time allows)
- **Database Integration**: Store and retrieve community content

### 3.5 Contact Us (6 marks)
- **Contact Form**: Name, email, message fields
- **Form Validation**: Client and server-side
- **Database Storage**: Store messages for admin review
- **Success/Error Feedback**: User confirmation

### 3.6 Culinary Resources (4 marks)
- **Download Section**: Recipe cards, cooking tutorials
- **Resource Categories**: Techniques, kitchen hacks
- **File Management**: PDF downloads, video links

### 3.7 Educational Resources (4 marks)
- **Learning Materials**: Infographics, videos
- **Resource Organization**: Category-based layout
- **Download Functionality**: Educational PDFs

## Phase 4: Additional Features (12 marks)

### 4.1 "Sign Up Now" Pop-up (3 marks)
```javascript
// Modal popup implementation
function showSignupModal() {
    document.getElementById('signup-modal').style.display = 'block';
}
```

### 4.2 Privacy & Cookie Links (3 marks)
- Create `privacy.php` and `cookies.php` pages
- Add footer links
- Basic legal content

### 4.3 Cookie Acceptance (3 marks)
```javascript
// Cookie banner functionality
function acceptCookies() {
    localStorage.setItem('cookiesAccepted', 'true');
    document.getElementById('cookie-banner').style.display = 'none';
}
```

### 4.4 Social Media Integration (3 marks)
- Add social media icons with links
- Share buttons for recipes (optional)
- Follow buttons for platforms

## Phase 5: Testing & Documentation (28 marks)

### 5.1 Testing Implementation
Create comprehensive test cases:

| Test Area | Test Case | Expected Outcome |
|-----------|-----------|------------------|
| Homepage | Navigation responsiveness | Works on all devices |
| Registration | Form validation | Validates and submits correctly |
| Recipe Collection | Category filtering | Displays correct recipes |
| Community | Recipe submission | Successfully stores and displays |
| Contact | Form submission | Data stored, confirmation shown |
| Security | Login lockout | Locks after 3 attempts for 3 minutes |

### 5.2 Documentation Structure
- **Screenshots**: All implemented pages
- **ERD Diagram**: Database relationships
- **Security Controls**: Password hashing, input validation
- **Learning Outcomes**: Technical skills gained
- **Challenges & Solutions**: Problems encountered and resolved
- **Version Control Discussion**: Git benefits and CI/CD advantages

## Implementation Timeline

### Week 1: Foundation
- Database setup and design
- Basic authentication system
- Homepage structure

### Week 2: Core Pages
- Recipe Collection
- Community Cookbook
- Contact Us page

### Week 3: Additional Features
- Pop-ups and modals
- Cookie functionality
- Social media integration

### Week 4: Testing & Documentation
- Comprehensive testing
- Screenshot collection
- 1000-word reflection writing

## Key Technical Stack
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap (optional)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Security**: Password hashing, input sanitization
- **Responsive**: Mobile-first design approach

## Critical Success Factors
1. **Database Design**: Proper relationships and data types
2. **Security**: Password encryption and input validation
3. **User Experience**: Responsive, accessible design
4. **Functionality**: All forms working and storing data
5. **Testing**: Comprehensive test coverage
6. **Documentation**: Clear, detailed reflection with evidence

## Quick Start Checklist
- [ ] Set up local development environment (XAMPP/WAMP)
- [ ] Create database and tables
- [ ] Implement basic authentication
- [ ] Build homepage with navigation
- [ ] Create remaining pages systematically
- [ ] Test all functionality thoroughly
- [ ] Document everything with screenshots
- [ ] Write comprehensive reflection

This roadmap provides a clear path to achieving all 100 marks while maintaining focus on the key requirements and deliverables.