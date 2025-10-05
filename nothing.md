
<?php
// Add this section right after the posts-section opening div and alerts

// Replace the existing create post card section with this:
?>

<?php if ($user_logged_in): ?>
    <!-- Create Post Button -->
    <div style="margin-bottom: 2rem; text-align: center;">
        <button onclick="openCreatePostModal()" class="btn btn-primary" style="font-size: 1.1rem; padding: 1rem 2.5rem; display: inline-flex; align-items: center; gap: 0.75rem;">
            <i class="fas fa-plus-circle"></i> Create New Post
        </button>
    </div>

    <!-- Create Post Modal -->
    <div id="createPostModal" class="modal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div class="create-post-avatar">
                        <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h3 style="margin: 0;">Share with the Community</h3>
                        <p style="color: rgba(245, 246, 250, 0.7); font-size: 0.9rem; margin: 0;">What's cooking, <?php echo htmlspecialchars($user['first_name']); ?>?</p>
                    </div>
                </div>
                <button class="close-modal" onclick="closeCreatePostModal()">&times;</button>
            </div>

            <form method="POST" action="" enctype="multipart/form-data" id="createPostForm">
                <div class="form-group">
                    <label for="post_title">Post Title *</label>
                    <input type="text" id="post_title" name="post_title" class="form-input" 
                           placeholder="What's your culinary story about?" required maxlength="150">
                </div>

                <div class="form-group">
                    <label for="post_content">Share Your Story *</label>
                    <textarea id="post_content" name="post_content" class="form-input form-textarea" 
                              placeholder="Share your recipe tips, cooking experiences, questions, or culinary discoveries..." 
                              required style="min-height: 150px;"></textarea>
                </div>

                <?php if (!empty($user_recipes)): ?>
                <div class="form-group">
                    <label for="linked_recipe">Link a Recipe (Optional)</label>
                    <select id="linked_recipe" name="linked_recipe" class="form-input">
                        <option value="">-- No recipe link --</option>
                        <?php foreach ($user_recipes as $recipe): ?>
                            <option value="<?php echo $recipe['recipe_id']; ?>">
                                <?php echo htmlspecialchars($recipe['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Add Image (Optional)</label>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <button type="button" onclick="document.getElementById('post_image').click()" class="btn btn-outline" style="padding: 0.75rem 1.5rem;">
                            <i class="fas fa-image"></i> Choose Image
                        </button>
                        <span id="fileNameDisplay" style="color: rgba(245, 246, 250, 0.7); font-size: 0.9rem;">No file chosen</span>
                    </div>
                    <input type="file" id="post_image" name="post_image" accept="image/*" style="display: none;">
                    <p style="color: rgba(245, 246, 250, 0.5); font-size: 0.85rem; margin-top: 0.5rem; margin-bottom: 0;">
JPG, PNG, GIF, WebP (Max 5MB)
                    </p>
                    
                    <div class="image-preview-wrapper" id="imagePreview" style="margin-top: 1rem;">
                        <button type="button" class="remove-image-btn" onclick="removeImage()">
                            <i class="fas fa-times"></i>
                        </button>
                        <img src="" alt="Preview" class="image-preview" id="previewImg">
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                    <button type="button" onclick="closeCreatePostModal()" class="btn btn-outline">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" name="create_post" class="btn btn-primary">
                        <i class="fas fa-share"></i> Share Post
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- Login Prompt (keep as is) -->
<?php endif; ?>

<style>
/* Additional styles for the improved upload UI */
.create-post-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1.2rem;
    box-shadow: 0 4px 15px rgba(108, 92, 231, 0.4);
    flex-shrink: 0;
}

#fileNameDisplay {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 300px;
}

.image-preview-wrapper {
    position: relative;
    display: none;
    border-radius: 12px;
    overflow: hidden;
}

.image-preview-wrapper.show {
    display: block;
}

.image-preview {
    max-width: 100%;
    max-height: 300px;
    border-radius: 12px;
    display: block;
    width: 100%;
    object-fit: contain;
    background: rgba(255, 255, 255, 0.05);
}

.remove-image-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(255, 59, 48, 0.9);
    color: white;
    border: none;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    cursor: pointer;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    z-index: 10;
}

.remove-image-btn:hover {
    background: #FF3B30;
    transform: scale(1.1);
}

/* Modal improvements */
.modal-content {
    max-height: 90vh;
    overflow-y: auto;
}

/* Scrollbar styling for modal */
.modal-content::-webkit-scrollbar {
    width: 8px;
}

.modal-content::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 4px;
}

.modal-content::-webkit-scrollbar-thumb {
    background: rgba(108, 92, 231, 0.5);
    border-radius: 4px;
}

.modal-content::-webkit-scrollbar-thumb:hover {
    background: rgba(108, 92, 231, 0.7);
}
</style>

<script>
// Create Post Modal Functions
function openCreatePostModal() {
    document.getElementById('createPostModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeCreatePostModal() {
    document.getElementById('createPostModal').classList.remove('show');
    document.body.style.overflow = 'auto';
    
    // Reset form
    document.getElementById('createPostForm').reset();
    document.getElementById('fileNameDisplay').textContent = 'No file chosen';
    removeImage();
}

// Image Upload Handling
const fileInput = document.getElementById('post_image');
const imagePreview = document.getElementById('imagePreview');
const previewImg = document.getElementById('previewImg');
const fileNameDisplay = document.getElementById('fileNameDisplay');


if (fileInput) {
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Validate file
            const maxSize = 5 * 1024 * 1024; // 5MB
            if (file.size > maxSize) {
                showToast('File size must be less than 5MB', 'error');
                this.value = '';
                fileNameDisplay.textContent = 'No file chosen';
                return;
            }
            
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showToast('Only JPG, PNG, GIF, and WebP images are allowed', 'error');
                this.value = '';
                fileNameDisplay.textContent = 'No file chosen';
                return;
            }
            
            // Update file name display
            fileNameDisplay.textContent = file.name;
            
            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                imagePreview.classList.add('show');
            };
            reader.readAsDataURL(file);
        }
    });
}

function removeImage() {
    if (fileInput) {
        fileInput.value = '';
    }
    if (imagePreview) {
        imagePreview.classList.remove('show');
    }
    if (previewImg) {
        previewImg.src = '';
    }
    if (fileNameDisplay) {
        fileNameDisplay.textContent = 'No file chosen';
    }
}

// Close modal on outside click
document.getElementById('createPostModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeCreatePostModal();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const createModal = document.getElementById('createPostModal');
        if (createModal && createModal.classList.contains('show')) {
            closeCreatePostModal();
        }
    }
});

// Form validation and submission
const createPostForm = document.getElementById('createPostForm');
if (createPostForm) {
    createPostForm.addEventListener('submit', function(e) {
        const title = document.getElementById('post_title').value.trim();
        const content = document.getElementById('post_content').value.trim();
        
        if (title.length < 5) {
            e.preventDefault();
            showToast('Post title must be at least 5 characters long.', 'error');
            return false;
        }
        
        if (content.length < 10) {
            e.preventDefault();
            showToast('Post content must be at least 10 characters long.', 'error');
            return false;
        }

        // Show loading state
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Posting...';
    });
}

// Character counter for post content
const postContentTextarea = document.getElementById('post_content');
if (postContentTextarea) {
    const maxLength = 2000;
    const counterDiv = document.createElement('div');
    counterDiv.style.cssText = 'text-align: right; font-size: 0.85rem; color: rgba(245, 246, 250, 0.6); margin-top: 0.5rem;';
    postContentTextarea.parentNode.appendChild(counterDiv);
    
    function updateCounter() {
        const remaining = maxLength - postContentTextarea.value.length;
        counterDiv.textContent = remaining + ' characters remaining';
        counterDiv.style.color = remaining < 50 ? '#FF3B30' : 'rgba(245, 246, 250, 0.6)';
    }
    
    postContentTextarea.addEventListener('input', updateCounter);
    postContentTextarea.setAttribute('maxlength', maxLength);
    updateCounter();
}
</script>