/**
 * Event Modal Controller
 * Handles event detail modal display and interactions
 */

function openEventModal(eventData) {
    const modal = document.getElementById('event-modal');
    if (!modal) {
        console.error('Event modal element not found');
        return;
    }
    
    // Format date
    const dateObj = new Date(eventData.event_date + 'T00:00:00');
    const dayName = dateObj.toLocaleDateString('en-US', { weekday: 'long' });
    const monthName = dateObj.toLocaleDateString('en-US', { month: 'long' });
    const day = dateObj.getDate();
    const year = dateObj.getFullYear();
    const fullDate = `${dayName}, ${monthName} ${day}, ${year}`;
    
    // Format times
    const formatTime = (timeStr) => {
        if (!timeStr) return '';
        const [hours, minutes] = timeStr.split(':');
        const hour = parseInt(hours);
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 || 12;
        return `${displayHour}:${minutes} ${ampm}`;
    };
    
    const startTime = eventData.start_time ? formatTime(eventData.start_time) : '';
    const endTime = eventData.end_time ? formatTime(eventData.end_time) : '';
    const timeDisplay = startTime && endTime ? `${startTime} - ${endTime}` : startTime;
    
    // Get host info
    const hostInitial = eventData.first_name ? eventData.first_name.charAt(0).toUpperCase() : 'F';
    const hostName = eventData.first_name && eventData.last_name 
        ? `${eventData.first_name} ${eventData.last_name}` 
        : 'FoodFusion Team';
    
    // Price display
    const price = parseFloat(eventData.price || 0);
    const isFree = price === 0;
    const priceDisplay = isFree ? 'Free Event' : `$${price.toFixed(2)}`;
    
    // Generate gradient if no image
    const gradients = [
        'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
        'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
        'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
        'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
        'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
        'linear-gradient(135deg, #30cfd0 0%, #330867 100%)'
    ];
    const randomGradient = gradients[Math.floor(Math.random() * gradients.length)];
    
    // Build modal HTML
    modal.innerHTML = `
        <div class="event-modal-content">
            <button class="modal-close" onclick="closeEventModal()" aria-label="Close modal">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="modal-image-section">
                ${eventData.image_url ? `
                    <img src="${escapeHtml(eventData.image_url)}" 
                         alt="${escapeHtml(eventData.title)}"
                         onerror="this.parentElement.innerHTML='<div class=\\'modal-image-gradient\\'><i class=\\'fas fa-utensils\\'></i></div>'">
                ` : `
                    <div class="modal-image-gradient" style="background: ${randomGradient};">
                        <i class="fas fa-utensils"></i>
                    </div>
                `}
            </div>
            
            <div class="modal-body">
                <div class="modal-header">
                    <h2 class="modal-title" id="event-modal-title">${escapeHtml(eventData.title)}</h2>
                    
                    <div class="modal-host">
                        <div class="host-avatar">${hostInitial}</div>
                        <div class="host-info">
                            <div class="label">Hosted by</div>
                            <div class="name">${escapeHtml(hostName)}</div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-meta-grid">
                    <div class="modal-meta-item">
                        <i class="far fa-calendar"></i>
                        <div class="content">
                            <div class="label">Date</div>
                            <div class="value">${escapeHtml(fullDate)}</div>
                        </div>
                    </div>
                    
                    ${timeDisplay ? `
                        <div class="modal-meta-item">
                            <i class="far fa-clock"></i>
                            <div class="content">
                                <div class="label">Time</div>
                                <div class="value">${escapeHtml(timeDisplay)}</div>
                            </div>
                        </div>
                    ` : ''}
                    
                    ${eventData.location ? `
                        <div class="modal-meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div class="content">
                                <div class="label">Location</div>
                                <div class="value">${escapeHtml(eventData.location)}</div>
                            </div>
                        </div>
                    ` : ''}
                    
                    ${eventData.max_participants ? `
                        <div class="modal-meta-item">
                            <i class="fas fa-users"></i>
                            <div class="content">
                                <div class="label">Capacity</div>
                                <div class="value">${eventData.max_participants} participants</div>
                            </div>
                        </div>
                    ` : ''}
                </div>
                
                ${price > 0 ? `
                    <div class="price-badge paid">
                        <i class="fas fa-ticket-alt"></i>
                        <span>${priceDisplay}</span>
                    </div>
                ` : `
                    <div class="price-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>${priceDisplay}</span>
                    </div>
                `}
                
                <div class="modal-description">
                    <h3>About This Event</h3>
                    ${eventData.full_description ? 
                        formatDescription(eventData.full_description) : 
                        `<p>${escapeHtml(eventData.description)}</p>`
                    }
                </div>
                
                <div class="modal-actions">
                    <button class="modal-btn modal-btn-secondary" onclick="closeEventModal()">
                        <i class="fas fa-times"></i>
                        <span>Close</span>
                    </button>
                    <button class="modal-btn modal-btn-primary" onclick="registerForEvent(${eventData.event_id})">
                        <i class="fas fa-arrow-right"></i>
                        <span>${isFree ? 'Register Now' : 'Get Tickets'}</span>
                    </button>
                </div>
            </div>
        </div>
    `;
    
    // Show modal
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Focus management for accessibility
    setTimeout(() => {
        const closeBtn = modal.querySelector('.modal-close');
        if (closeBtn) closeBtn.focus();
    }, 100);
}

function closeEventModal() {
    const modal = document.getElementById('event-modal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function registerForEvent(eventId) {
    // Redirect to event detail/registration page
    window.location.href = `event.php?id=${eventId}`;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDescription(text) {
    if (!text) return '';
    
    // Split into paragraphs
    const paragraphs = text.split('\n\n').filter(p => p.trim());
    
    return paragraphs.map(p => {
        const trimmed = p.trim();
        
        // Check if it's a list item
        if (trimmed.startsWith('- ') || trimmed.startsWith('* ')) {
            const items = trimmed.split('\n').filter(item => item.trim());
            const listItems = items.map(item => {
                const cleaned = item.replace(/^[-*]\s+/, '');
                return `<li>${escapeHtml(cleaned)}</li>`;
            }).join('');
            return `<ul>${listItems}</ul>`;
        }
        
        // Regular paragraph
        return `<p>${escapeHtml(trimmed)}</p>`;
    }).join('');
}

// Event Listeners
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('event-modal');
    
    if (modal) {
        // Close on background click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeEventModal();
            }
        });
        
        // Close on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeEventModal();
            }
        });
    }
});

// Prevent body scroll when modal is open
const preventScroll = (e) => {
    const modal = document.getElementById('event-modal');
    if (modal && modal.style.display === 'flex') {
        const modalContent = modal.querySelector('.event-modal-content');
        if (modalContent && !modalContent.contains(e.target)) {
            e.preventDefault();
        }
    }
};

// Export functions for global use
window.openEventModal = openEventModal;
window.closeEventModal = closeEventModal;
window.registerForEvent = registerForEvent;