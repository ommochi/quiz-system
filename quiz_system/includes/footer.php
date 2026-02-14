<?php
// footer.php - Add this file to your includes folder
?>
</main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-brain"></i> <?php echo defined('SITE_NAME') ? SITE_NAME : 'Quiz Master Pro'; ?></h3>
                    <p>The ultimate online quiz platform for testing and improving your knowledge.</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>user/login.php">Login</a></li>
                        <li><a href="<?php echo SITE_URL; ?>user/register.php">Register</a></li>
                        <li><a href="<?php echo SITE_URL; ?>">Home</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact</h4>
                    <ul>
                        <li><i class="fas fa-envelope"></i> support@quizsystem.com</li>
                        <li><i class="fas fa-phone"></i> +91 98765 43210</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo defined('SITE_NAME') ? SITE_NAME : 'Quiz Master Pro'; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="<?php echo SITE_URL; ?>assets/js/main.js"></script>
    
    <style>
    .footer {
        background: #2d3748;
        color: white;
        padding: 60px 0 30px;
        margin-top: 50px;
    }
    
    .footer .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }
    
    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 40px;
        margin-bottom: 40px;
    }
    
    .footer-section h3 {
        font-size: 1.5rem;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .footer-section h4 {
        font-size: 1.2rem;
        margin-bottom: 20px;
    }
    
    .footer-section ul {
        list-style: none;
        padding: 0;
    }
    
    .footer-section ul li {
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .footer-section a {
        color: #cbd5e0;
        text-decoration: none;
        transition: color 0.3s;
    }
    
    .footer-section a:hover {
        color: white;
    }
    
    .footer-bottom {
        text-align: center;
        padding-top: 30px;
        border-top: 1px solid #4a5568;
        color: #a0aec0;
    }
    
    @media (max-width: 768px) {
        .footer-content {
            grid-template-columns: 1fr;
            text-align: center;
        }
        
        .footer-section h3 {
            justify-content: center;
        }
        
        .footer-section ul li {
            justify-content: center;
        }
    }
    </style>
</body>
</html>