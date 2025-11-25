<?php
/**
 * Deployment Script for HR & Inventory Management System
 * Run this script to prepare the system for production deployment
 */

// Prevent running in production
if (isset($_SERVER['HTTP_HOST']) && !in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1'])) {
    die('Deployment script not allowed in production environment');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deployment Preparation</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { text-align: center; color: #333; margin-bottom: 30px; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007cba; background: #f9f9f9; }
        .pass { color: #28a745; font-weight: bold; }
        .fail { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; font-weight: bold; }
        .checklist { background: #e9ecef; padding: 15px; border-radius: 5px; margin: 10px 0; }
        ul { margin: 10px 0; padding-left: 20px; }
        li { margin: 5px 0; }
        .code { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Deployment Preparation</h1>
            <p>HR & Inventory Management System v2.0</p>
            <p><strong>Preparation Date:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>

        <?php
        echo '<div class="section">';
        echo '<h3>📋 Pre-Deployment Checklist</h3>';
        
        $checks = [
            'Database schema file exists' => file_exists('database_schema.sql'),
            'Setup file exists' => file_exists('setup.php'),
            'Configuration file exists' => file_exists('config/database.php'),
            'Security configuration exists' => file_exists('config/security.php'),
            'Uploads directory exists' => is_dir('uploads'),
            'Backups directory exists' => is_dir('backups'),
            '.htaccess file exists' => file_exists('.htaccess'),
            'README documentation exists' => file_exists('README.md'),
            'Installation guide exists' => file_exists('INSTALLATION.md'),
            'Deployment checklist exists' => file_exists('DEPLOYMENT_CHECKLIST.md')
        ];
        
        $passed = 0;
        $total = count($checks);
        
        echo '<ul>';
        foreach ($checks as $check => $result) {
            if ($result) {
                echo '<li class="pass">✓ ' . $check . '</li>';
                $passed++;
            } else {
                echo '<li class="fail">✗ ' . $check . '</li>';
            }
        }
        echo '</ul>';
        
        $percentage = round(($passed / $total) * 100);
        echo '<p><strong>Readiness Score: ' . $percentage . '%</strong></p>';
        echo '</div>';
        ?>

        <div class="section">
            <h3>🔧 Production Configuration Steps</h3>
            <div class="checklist">
                <h4>1. Database Configuration</h4>
                <div class="code">
// Update config/database.php for production:
define('DB_HOST', 'your_production_host');
define('DB_USER', 'your_production_user');
define('DB_PASS', 'your_secure_password');
define('DB_NAME', 'hr_inventory_system');
                </div>
                
                <h4>2. Security Configuration</h4>
                <div class="code">
// Update config.php for production:
define('ENVIRONMENT', 'production');
define('APP_URL', 'https://yourdomain.com');
define('SECURE_COOKIES', true);
                </div>
                
                <h4>3. Enable HTTPS Redirect</h4>
                <div class="code">
# Uncomment in .htaccess:
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
                </div>
            </div>
        </div>

        <div class="section">
            <h3>📁 Files to Upload to Production Server</h3>
            <div class="checklist">
                <h4>Required Files & Directories:</h4>
                <ul>
                    <li>All PHP files (*.php)</li>
                    <li>config/ directory</li>
                    <li>includes/ directory</li>
                    <li>assets/ directory (if any)</li>
                    <li>.htaccess file</li>
                    <li>database_schema.sql</li>
                    <li>setup.php (delete after setup)</li>
                </ul>
                
                <h4>Create These Directories on Server:</h4>
                <ul>
                    <li>uploads/ (chmod 755)</li>
                    <li>backups/ (chmod 755)</li>
                    <li>logs/ (chmod 755)</li>
                </ul>
                
                <h4>Do NOT Upload:</h4>
                <ul>
                    <li>security_audit.php</li>
                    <li>deploy.php (this file)</li>
                    <li>database_schema_clean.sql</li>
                    <li>Any backup files (*.bak)</li>
                    <li>Development files</li>
                </ul>
            </div>
        </div>

        <div class="section">
            <h3>🔐 Security Hardening</h3>
            <div class="checklist">
                <h4>Immediate Actions After Deployment:</h4>
                <ol>
                    <li><strong>Change all default passwords</strong></li>
                    <li><strong>Delete setup.php file</strong></li>
                    <li><strong>Enable HTTPS/SSL certificate</strong></li>
                    <li><strong>Set proper file permissions</strong></li>
                    <li><strong>Configure firewall rules</strong></li>
                    <li><strong>Test all functionality</strong></li>
                    <li><strong>Set up regular backups</strong></li>
                    <li><strong>Monitor system logs</strong></li>
                </ol>
            </div>
        </div>

        <div class="section">
            <h3>🌐 Hosting Provider Setup</h3>
            
            <h4>Shared Hosting (cPanel):</h4>
            <ol>
                <li>Upload files to public_html/</li>
                <li>Create MySQL database via cPanel</li>
                <li>Import database_schema.sql via phpMyAdmin</li>
                <li>Update config/database.php with new credentials</li>
                <li>Run setup.php via browser</li>
                <li>Delete setup.php after completion</li>
            </ol>
            
            <h4>VPS/Cloud Server:</h4>
            <ol>
                <li>Install LAMP/LEMP stack</li>
                <li>Configure virtual host</li>
                <li>Upload files and set permissions</li>
                <li>Create database and import schema</li>
                <li>Configure SSL certificate</li>
                <li>Run setup and secure system</li>
            </ol>
        </div>

        <div class="section">
            <h3>✅ Deployment Verification</h3>
            <div class="checklist">
                <h4>Test These After Deployment:</h4>
                <ul>
                    <li>[ ] Homepage loads correctly</li>
                    <li>[ ] Login system works</li>
                    <li>[ ] Dashboard displays data</li>
                    <li>[ ] Employee management functions</li>
                    <li>[ ] Asset management works</li>
                    <li>[ ] Attendance system operational</li>
                    <li>[ ] Stock management functional</li>
                    <li>[ ] Reports generate correctly</li>
                    <li>[ ] File uploads work</li>
                    <li>[ ] Print functions work</li>
                    <li>[ ] Mobile responsiveness</li>
                    <li>[ ] Security headers active</li>
                </ul>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px; padding: 20px; background: #d4edda; border-radius: 10px;">
            <h3>🎉 Ready for Deployment!</h3>
            <p>Your HR & Inventory Management System is prepared for production deployment.</p>
            <p><strong>Remember:</strong> Delete this file (deploy.php) after reviewing the checklist!</p>
        </div>
    </div>
</body>
</html>