var SITE_URL = 'http://localhost/ecommerce-5th/public/';
var ADMIN_URL = 'http://localhost/ecommerce-5th/public/admin/';

document.addEventListener('DOMContentLoaded', function() {
    // Image error fallback
    document.querySelectorAll('img[src*="uploads/"]').forEach(function(img) {
        img.onerror = function() {
            this.src = SITE_URL + 'assets/uploads/products/placeholder.svg';
        };
    });

    // Auto dismiss alerts after 5 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert:not(.alert-permanent)').forEach(function(el) {
            el.style.transition = 'opacity 0.3s';
            el.style.opacity = '0';
            setTimeout(function() { el.remove(); }, 300);
        });
    }, 5000);

    // Product card click protection - prevent navigation when clicking Add to Cart or Wishlist
    document.querySelectorAll('.product-card').forEach(function(card) {
        card.addEventListener('click', function(e) {
            if (e.target.closest('.add-to-cart-btn') || 
                e.target.closest('.wishlist-btn') ||
                e.target.closest('form') ||
                e.target.tagName === 'INPUT' ||
                e.target.tagName === 'BUTTON' ||
                e.target.tagName === 'SELECT') {
                e.stopPropagation();
            }
        });
    });

    // AJAX Add to Cart
    document.querySelectorAll('.add-to-cart-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var productId = this.getAttribute('data-product-id');
            var productName = this.getAttribute('data-product-name');
            var originalText = this.innerHTML;
            
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Adding...';
            
            var formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', 1);
            formData.append('action', 'ajax_add');
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            
            fetch(SITE_URL + 'cart.php', {
                method: 'POST',
                body: formData
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (data.success) {
                    updateCartBadge(data.cart_count);
                } else {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        showToast(data.message || 'Failed to add to cart', 'error');
                    }
                }
            })
            .catch(function() {
                showToast('Network error. Please try again.', 'error');
            })
            .finally(function() {
                this.disabled = false;
                this.innerHTML = originalText;
            }.bind(this));
        });
    });

    // Force logout polling (admin)
    if (document.body.classList.contains('admin-page')) {
        setInterval(function() {
            fetch(ADMIN_URL + 'check_session.php', {
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.active && data.redirect) {
                    window.location.href = data.redirect;
                }
            })
            .catch(function() {});
        }, 30000); // Poll every 30 seconds
    }

    // Force logout polling (frontend user)
    if (document.querySelector('meta[name="user-session-check"]')) {
        setInterval(function() {
            fetch(SITE_URL + 'check_session.php', {
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.active && data.redirect) {
                    window.location.href = data.redirect;
                }
            })
            .catch(function() {});
        }, 60000); // Poll every 60 seconds

        // Tab/window close → logout via beacon
        window.addEventListener('beforeunload', function() {
            navigator.sendBeacon(SITE_URL + 'end-session.php');
        });
    }
});

// Toast notification system
function showToast(message, type) {
    var container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:99999;display:flex;flex-direction:column;gap:8px;';
        document.body.appendChild(container);
    }
    
    var bgColor = type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6';
    var icon = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';
    
    var toast = document.createElement('div');
    toast.style.cssText = 'background:' + bgColor + ';color:#fff;padding:12px 20px;border-radius:8px;box-shadow:0 8px 30px rgba(0,0,0,0.15);font-size:14px;font-weight:500;display:flex;align-items:center;gap:10px;animation:slideIn 0.3s ease;min-width:280px;';
    toast.innerHTML = '<span style="font-size:16px;font-weight:700;">' + icon + '</span> ' + message;
    
    container.appendChild(toast);
    
    setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(function() { toast.remove(); }, 300);
    }, 3000);
}

function updateCartBadge(count) {
    var badge = document.getElementById('cartBadge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'inline' : 'none';
    }
}

// Add slideIn animation
var style = document.createElement('style');
style.textContent = '@keyframes slideIn{from{transform:translateX(100px);opacity:0}to{transform:translateX(0);opacity:1}}';
document.head.appendChild(style);
