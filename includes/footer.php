    <?php if(isset($_SESSION['user_id'])): ?>
            </main>
        </div>
    </div>
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>
</html>
<?php
// Jangan tambahkan ob_end_flush() di sini karena sudah dilakukan di file utama
?>