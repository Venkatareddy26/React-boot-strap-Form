@echo off
echo ================================
echo Checking Database...
echo ================================
echo.

echo All databases:
C:\xampp\mysql\bin\mysql.exe -u root -e "SHOW DATABASES;"
echo.

echo Users table structure:
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" -e "DESCRIBE users;"
echo.

echo All users in database:
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" -e "SELECT * FROM users;"
echo.

echo Total user count:
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" -e "SELECT COUNT(*) as total_users FROM users;"
echo.

pause
