    </main>
    <footer style="background: #2c3e50; color: white; padding: 20px 0; margin-top: 50px;">
        <div class="container text-center">
            <p>&copy; <?php echo date('Y'); ?> Scholar Management System. All rights reserved.</p>
        </div>
    </footer>
    <script src="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../assets/js/app.js' : 'assets/js/app.js'; ?>"></script>
</body>
</html>