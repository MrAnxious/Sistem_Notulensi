</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Set user role for JavaScript
        const userRole = '<?= $_SESSION['role'] ?>';
        
        // Auto-hide alerts
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
        
        // Confirm delete actions
        $('.btn-delete').click(function(e) {
            if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                e.preventDefault();
            }
        });
    </script>
    
    <!-- Include notification system for non-admin users -->
    <?php if ($_SESSION['role'] != 'admin'): ?>
        <script src="../js/notifications.js"></script>
    <?php endif; ?>
</body>
</html>
