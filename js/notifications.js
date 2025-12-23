// Real-time notification system
class NotificationSystem {
    constructor() {
        this.checkInterval = 30000; // Check every 30 seconds
        this.init();
    }
    
    init() {
        this.updateNotificationCounts();
        setInterval(() => {
            this.updateNotificationCounts();
        }, this.checkInterval);
    }
    
    async updateNotificationCounts() {
        try {
            const response = await fetch('../api/get_notification_count.php');
            const data = await response.json();
            
            if (data.success) {
                this.updateBadges(data.counts);
            }
        } catch (error) {
            console.error('Error fetching notification counts:', error);
        }
    }
    
    updateBadges(counts) {
        // Update notification badge in sidebar
        const notifLink = document.querySelector('a[href*="notifikasi"] .notification-badge');
        if (notifLink) {
            if (counts.total > 0) {
                notifLink.textContent = counts.total;
                notifLink.style.display = 'flex';
            } else {
                notifLink.style.display = 'none';
            }
        }
        
        // Update pengumuman badge in sidebar
        const pengumumanLink = document.querySelector('a[href*="pengumuman/view_user"] .notification-badge');
        if (pengumumanLink) {
            if (counts.pengumuman > 0) {
                pengumumanLink.textContent = counts.pengumuman;
                pengumumanLink.style.display = 'flex';
            } else {
                pengumumanLink.style.display = 'none';
            }
        }
        
        // Update user dropdown badge
        const userDropdown = document.querySelector('.navbar .badge');
        if (userDropdown) {
            if (counts.total > 0) {
                userDropdown.textContent = counts.total;
                userDropdown.style.display = 'inline';
            } else {
                userDropdown.style.display = 'none';
            }
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    if (typeof userRole !== 'undefined' && userRole !== 'admin') {
        new NotificationSystem();
    }
});
