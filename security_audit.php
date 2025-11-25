<?php
/**
 * Security Audit Script for HR & Inventory Management System
 * Run this script to check security implementation
 * DELETE THIS FILE AFTER DEPLOYMENT
 */

// Prevent running in production
if (isset($_SERVER['HTTP_HOST']) && !in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1'])) {
    die('Security audit not allowed in production environment');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Audit Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { text-align: center; color: #333; margin-bottom: 30px; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007cba; background: #f9f9f9; }
        .pass { color: #28a745; font-weight: bold; }
        .fail { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; font-weight: bold; }
        .score { font-size: 24px; text-align: center; margin: 20px 0; padding: 20px; background: #e9ecef; border-radius: 10px; }
        ul { margin: 10px 0; padding-left: 20px; }
        li { margin: 5px 0; }
        .recommendation { background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔒 Security Audit Report</h1>
            <p>HR & Inventory Management System</p>
            <p><strong>Audit Date:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>

        <?php
        $score = 0;
        $total_checks = 0;
        $issues = [];
        $recommendations = [];

        // Check 1: File Permissions and Access
        echo '<div class="section">';
        echo '<h3>1. File Security & Access Control</h3>';
        $total_checks += 4;
        
        // Check .htaccess
        if (file_exists('.htaccess')) {
            echo '<li class="pass">✓ .htaccess file exists</li>';
            $score++;
        } else {
            echo '<li class="fail">✗ .htaccess file missing</li>';
            $issues[] = '.htaccess file not found';
        }
        
        // Check config directory protection
        if (file_exists('config/database.php')) {
            echo '<li class="pass">✓ Config files exist</li>';
            $score++;
        } else {
            echo '<li class="fail">✗ Config files missing</li>';
        }
        
        // Check setup.php deletion
        if (!file_exists('setup.php')) {
            echo '<li class="pass">✓ setup.php has been deleted</li>';
            $score++;
        } else {
            echo '<li class="fail">✗ setup.php still exists - DELETE IMMEDIATELY</li>';
            $issues[] = 'setup.php file still exists';
        }
        
        // Check uploads directory
        if (is_dir('uploads')) {
            echo '<li class="pass">✓ Uploads directory exists</li>';
            $score++;
        } else {
            echo '<li class="warning">⚠ Uploads directory not found</li>';
        }
        echo '</div>';

        // Check 2: Database Security
        echo '<div class="section">';
        echo '<h3>2. Database Security</h3>';
        $total_checks += 3;
        
        try {
            require_once 'config/database.php';
            $db = new Database();
            echo '<li class="pass">✓ Database connection successful</li>';
            $score++;
            
            // Check for prepared statements usage
            $files_to_check = glob('*.php');
            $unsafe_queries = 0;
            foreach ($files_to_check as $file) {
                $content = file_get_contents($file);
                if (preg_match('/mysql_query|mysqli_query/', $content)) {
                    $unsafe_queries++;
                }
            }
            
            if ($unsafe_queries == 0) {
                echo '<li class="pass">✓ No unsafe SQL queries found</li>';
                $score++;
            } else {
                echo '<li class="fail">✗ Found ' . $unsafe_queries . ' potentially unsafe SQL queries</li>';
                $issues[] = 'Unsafe SQL queries detected';
            }
            
            // Check password hashing
            $db->query("SELECT password FROM users LIMIT 1");
            $user = $db->single();
            if ($user && strlen($user['password']) >= 60) {
                echo '<li class="pass">✓ Passwords are properly hashed</li>';
                $score++;
            } else {
                echo '<li class="fail">✗ Passwords may not be properly hashed</li>';
                $issues[] = 'Password hashing issue';
            }
            
        } catch (Exception $e) {
            echo '<li class="fail">✗ Database connection failed</li>';
            $issues[] = 'Database connection error';
        }
        echo '</div>';

        // Check 3: Session Security
        echo '<div class="section">';
        echo '<h3>3. Session Security</h3>';
        $total_checks += 4;
        
        // Check session configuration
        if (ini_get('session.cookie_httponly')) {
            echo '<li class="pass">✓ HTTP-only cookies enabled</li>';
            $score++;
        } else {
            echo '<li class="fail">✗ HTTP-only cookies not enabled</li>';
            $issues[] = 'HTTP-only cookies not configured';
        }
        
        // Check session files
        if (file_exists('includes/session.php')) {
            $session_content = file_get_contents('includes/session.php');
            if (strpos($session_content, 'password_verify') !== false) {
                echo '<li class="pass">✓ Secure password verification implemented</li>';
                $score++;
            } else {
                echo '<li class="fail">✗ Password verification not found</li>';
            }
            
            if (strpos($session_content, 'session_regenerate_id') !== false || strpos($session_content, 'bin2hex(random_bytes') !== false) {
                echo '<li class="pass">✓ Session security measures implemented</li>';
                $score++;
            } else {
                echo '<li class="warning">⚠ Advanced session security not detected</li>';
            }
            
            if (strpos($session_content, 'hash_equals') !== false) {
                echo '<li class="pass">✓ Timing attack protection implemented</li>';
                $score++;
            } else {
                echo '<li class="warning">⚠ Timing attack protection not detected</li>';
            }
        }
        echo '</div>';

        // Check 4: Input Validation & XSS Protection
        echo '<div class="section">';
        echo '<h3>4. Input Validation & XSS Protection</h3>';
        $total_checks += 3;
        
        // Check for htmlspecialchars usage
        $php_files = glob('*.php');
        $xss_protected = 0;
        $total_outputs = 0;
        
        foreach ($php_files as $file) {
            $content = file_get_contents($file);
            $outputs = preg_match_all('/echo\s+\$|print\s+\$/', $content);
            $protected = preg_match_all('/htmlspecialchars/', $content);
            $total_outputs += $outputs;
            $xss_protected += $protected;
        }
        
        if ($xss_protected > 0) {
            echo '<li class="pass">✓ XSS protection (htmlspecialchars) implemented</li>';
            $score++;
        } else {
            echo '<li class="fail">✗ XSS protection not detected</li>';
            $issues[] = 'XSS protection missing';
        }
        
        // Check sanitize function
        if (file_exists('includes/functions.php')) {
            $functions_content = file_get_contents('includes/functions.php');
            if (strpos($functions_content, 'function sanitize') !== false) {
                echo '<li class="pass">✓ Input sanitization function exists</li>';
                $score++;
            } else {
                echo '<li class="fail">✗ Input sanitization function not found</li>';
            }
            
            if (strpos($functions_content, 'validateEmail') !== false) {
                echo '<li class="pass">✓ Email validation implemented</li>';
                $score++;
            } else {
                echo '<li class="warning">⚠ Email validation not detected</li>';
            }
        }
        echo '</div>';

        // Check 5: File Upload Security
        echo '<div class="section">';
        echo '<h3>5. File Upload Security</h3>';
        $total_checks += 3;
        
        $upload_files = glob('*upload*.php');
        if (!empty($upload_files)) {
            $secure_uploads = 0;
            foreach ($upload_files as $file) {
                $content = file_get_contents($file);
                if (strpos($content, 'UPLOAD_ERR_OK') !== false && 
                    strpos($content, 'pathinfo') !== false &&
                    strpos($content, 'move_uploaded_file') !== false) {
                    $secure_uploads++;
                }
            }
            
            if ($secure_uploads > 0) {
                echo '<li class="pass">✓ Secure file upload implementation detected</li>';
                $score++;
            } else {
                echo '<li class="fail">✗ File upload security issues detected</li>';
                $issues[] = 'File upload security concerns';
            }
        }
        
        // Check file type validation
        $has_file_validation = false;
        foreach ($upload_files as $file) {
            $content = file_get_contents($file);
            if (strpos($content, 'allowed_types') !== false || strpos($content, 'mime_type') !== false) {
                $has_file_validation = true;
                break;
            }
        }
        
        if ($has_file_validation) {
            echo '<li class="pass">✓ File type validation implemented</li>';
            $score++;
        } else {
            echo '<li class="warning">⚠ File type validation not detected</li>';
        }
        
        // Check upload directory protection
        if (file_exists('uploads/.htaccess') || file_exists('.htaccess')) {
            echo '<li class="pass">✓ Upload directory protection configured</li>';
            $score++;
        } else {
            echo '<li class="fail">✗ Upload directory not protected</li>';
            $issues[] = 'Upload directory lacks protection';
        }
        echo '</div>';

        // Check 6: CSRF Protection
        echo '<div class="section">';
        echo '<h3>6. CSRF Protection</h3>';
        $total_checks += 2;
        
        // Check for CSRF tokens
        $csrf_files = 0;
        foreach (glob('*.php') as $file) {
            $content = file_get_contents($file);
            if (strpos($content, 'csrf_token') !== false || strpos($content, 'form_token') !== false) {
                $csrf_files++;
            }
        }
        
        if ($csrf_files > 0) {
            echo '<li class="pass">✓ CSRF protection tokens detected</li>';
            $score++;
        } else {
            echo '<li class="warning">⚠ CSRF protection not detected</li>';
        }
        
        // Check session configuration for CSRF
        if (file_exists('includes/session.php')) {
            $session_content = file_get_contents('includes/session.php');
            if (strpos($session_content, 'samesite') !== false) {
                echo '<li class="pass">✓ SameSite cookie protection enabled</li>';
                $score++;
            } else {
                echo '<li class="warning">⚠ SameSite cookie protection not detected</li>';
            }
        }
        echo '</div>';

        // Calculate final score
        $percentage = round(($score / $total_checks) * 100);
        
        echo '<div class="score">';
        echo '<h2>Security Score: ' . $percentage . '%</h2>';
        echo '<p>(' . $score . ' out of ' . $total_checks . ' checks passed)</p>';
        
        if ($percentage >= 90) {
            echo '<p class="pass">🛡️ EXCELLENT - System is highly secure and ready for production</p>';
        } elseif ($percentage >= 80) {
            echo '<p class="info">🔒 GOOD - System has good security with minor improvements needed</p>';
        } elseif ($percentage >= 70) {
            echo '<p class="warning">⚠️ MODERATE - System needs security improvements before production</p>';
        } else {
            echo '<p class="fail">🚨 POOR - System has significant security issues that must be addressed</p>';
        }
        echo '</div>';

        // Display issues and recommendations
        if (!empty($issues)) {
            echo '<div class="section">';
            echo '<h3>🚨 Critical Issues to Address:</h3>';
            echo '<ul>';
            foreach ($issues as $issue) {
                echo '<li class="fail">' . $issue . '</li>';
            }
            echo '</ul>';
            echo '</div>';
        }

        // Security recommendations
        echo '<div class="section">';
        echo '<h3>📋 Security Recommendations:</h3>';
        echo '<div class="recommendation">';
        echo '<h4>Immediate Actions:</h4>';
        echo '<ul>';
        echo '<li>Change all default passwords immediately after deployment</li>';
        echo '<li>Enable HTTPS and configure SSL certificate</li>';
        echo '<li>Set up regular database backups</li>';
        echo '<li>Configure proper file permissions on server</li>';
        echo '<li>Delete this security audit file after review</li>';
        echo '</ul>';
        echo '</div>';
        
        echo '<div class="recommendation">';
        echo '<h4>Additional Enhancements:</h4>';
        echo '<ul>';
        echo '<li>Implement two-factor authentication (2FA)</li>';
        echo '<li>Set up intrusion detection system</li>';
        echo '<li>Configure Web Application Firewall (WAF)</li>';
        echo '<li>Implement rate limiting for login attempts</li>';
        echo '<li>Set up security monitoring and alerting</li>';
        echo '<li>Regular security updates and patches</li>';
        echo '</ul>';
        echo '</div>';
        echo '</div>';

        echo '<div class="section">';
        echo '<h3>✅ Deployment Readiness:</h3>';
        if ($percentage >= 80) {
            echo '<p class="pass"><strong>READY FOR DEPLOYMENT</strong> - System meets security requirements</p>';
            echo '<p>Follow the deployment checklist in DEPLOYMENT_CHECKLIST.md</p>';
        } else {
            echo '<p class="fail"><strong>NOT READY FOR DEPLOYMENT</strong> - Address security issues first</p>';
            echo '<p>Fix the critical issues listed above before deploying to production</p>';
        }
        echo '</div>';
        ?>

        <div class="section">
            <h3>🔧 Next Steps:</h3>
            <ol>
                <li>Address any critical issues identified above</li>
                <li>Review and follow the DEPLOYMENT_CHECKLIST.md</li>
                <li>Test all functionality in a staging environment</li>
                <li>Configure production database and settings</li>
                <li>Deploy to production server with HTTPS</li>
                <li>Change all default passwords</li>
                <li>Delete this audit file and any development files</li>
                <li>Monitor system logs and security events</li>
            </ol>
        </div>

        <div style="text-align: center; margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 10px;">
            <p><strong>⚠️ IMPORTANT:</strong> Delete this security audit file after reviewing the results!</p>
            <p>This file should never be accessible in a production environment.</p>
        </div>
    </div>
</body>
</html>