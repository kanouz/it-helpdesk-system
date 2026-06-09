    </div><!-- /main-content -->
</div><!-- /wrapper -->

<!-- Common JS Dependencies -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Common Sidebar Toggle Logic
    document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
        document.getElementById('sidebar')?.classList.toggle('hidden');
        document.getElementById('content')?.classList.toggle('expanded');
    });
</script>

<!-- Page Specific JS -->
<?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>