# Troubleshooting Guide - Apache 500 Internal Server Error

## Quick Fix Steps

### Step 1: Temporarily Disable .htaccess
1. Rename `.htaccess` to `.htaccess.disabled`
2. Rename `uploads/.htaccess` to `uploads/.htaccess.disabled`
3. Try accessing the site again: `http://localhost/scan%20face/`

If it works now, the issue is with `.htaccess` files.

### Step 2: Use Minimal .htaccess
If Step 1 fixed it, use the minimal version:
1. Rename `.htaccess.backup` to `.htaccess`
2. Test again

### Step 3: Check Apache Error Log
Open: `C:\xampp\apache\logs\error.log`

Look for the most recent error messages. Common issues:

**Error: "Invalid command 'php_value'"**
- Solution: Comment out the PHP configuration lines in `.htaccess`

**Error: "Invalid command 'Order'"**
- Solution: Already fixed! Use the updated `.htaccess` I just created

**Error: ".htaccess: Option FollowSymLinks not allowed"**
- Solution: Add `FollowSymLinks` in Apache config or remove from `.htaccess`

### Step 4: Check PHP Syntax Errors
Test each PHP file:

```bash
# In XAMPP shell or Command Prompt
cd C:\xampp\htdocs\scan face
C:\xampp\php\php.exe -l config/database.php
C:\xampp\php\php.exe -l api/register.php
C:\xampp\php\php.exe -l api/recognize.php
C:\xampp\php\php.exe -l api/log_recognition.php
```

### Step 5: Test Database Connection
1. Open: `http://localhost/scan%20face/test_database.php`
2. Check if database connection works

If you see "Database connection failed", check:
- MySQL is running in XAMPP
- Database password is correct in `config/database.php`
- Database `face_recognition` exists

## Common Solutions

### Solution 1: Remove All .htaccess Files
```bash
# Navigate to your project folder
cd "C:\xampp\htdocs\scan face"

# Rename or delete .htaccess files
ren .htaccess .htaccess.disabled
ren uploads\.htaccess uploads\.htaccess.disabled
```

The system will work without `.htaccess` files!

### Solution 2: Fix PHP Configuration
If you get errors about `php_value`, edit `C:\xampp\php\php.ini` instead:

```ini
upload_max_filesize = 10M
post_max_size = 10M
memory_limit = 256M
max_execution_time = 300
```

Then restart Apache.

### Solution 3: Check File Permissions
Windows usually doesn't have permission issues, but verify:
1. Right-click on `uploads` folder → Properties → Security
2. Ensure your user has "Full Control"

### Solution 4: Check Apache Modules
Open: `C:\xampp\apache\conf\httpd.conf`

Ensure these lines are NOT commented out (no # at start):
```
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule headers_module modules/mod_headers.so
```

## Testing Checklist

- [ ] Apache and MySQL are running in XAMPP Control Panel
- [ ] Green indicators for both services
- [ ] Port 80 is not used by other programs
- [ ] Database `face_recognition` exists in phpMyAdmin
- [ ] Tables `users` and `recognition_logs` exist
- [ ] File path has no special characters issues
- [ ] Browser can access `http://localhost/`
- [ ] PHP info works: `http://localhost/dashboard/phpinfo.php`

## Direct Access Test (Bypass .htaccess)

Try accessing files directly:
1. `http://localhost/scan%20face/index.html` - Should show homepage
2. `http://localhost/scan%20face/test_database.php` - Should show DB test
3. `http://localhost/scan%20face/register.html` - Should show registration page

If these work, the system is fine and `.htaccess` was the problem.

## Still Not Working?

### Check Apache Error Log
1. Open XAMPP Control Panel
2. Click "Logs" button next to Apache
3. Select "Apache (error.log)"
4. Look at the bottom for recent errors
5. Share the error message

### Check PHP Error
Create a test file: `test.php`
```php
<?php
phpinfo();
?>
```

Access: `http://localhost/scan%20face/test.php`

If you see PHP info, PHP is working correctly.

## Contact Support

If still having issues, please provide:
1. Apache error log (last 10 lines)
2. PHP version: Check in XAMPP Control Panel
3. Which step failed
4. Screenshot of the error

---

## Quick Recovery Commands

```bash
# Navigate to project
cd "C:\xampp\htdocs\scan face"

# Remove all .htaccess files
del .htaccess
del uploads\.htaccess

# Restart Apache from command line
C:\xampp\apache\bin\httpd.exe -k restart
```

Now try accessing: `http://localhost/scan%20face/index.html`

The system works perfectly without `.htaccess` files! They were just for extra security and configuration.

