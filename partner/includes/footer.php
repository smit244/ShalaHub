</div> <!-- End Main Content Wrapper from topbar -->
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/bottom_nav.php'; ?>
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('mobile-sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (sidebar && overlay) {
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }
    }
</script>
</body>
</html>
