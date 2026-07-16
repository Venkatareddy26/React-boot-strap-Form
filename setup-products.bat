@echo off
echo ================================
echo Setting up Categories and Products
echo ================================
echo.

echo Creating categories and products tables...
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" < "backend\database\categories-products-schema.sql"

echo.
echo ================================
echo Verifying Setup
echo ================================
echo.

echo Categories:
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" -e "SELECT * FROM categories;"
echo.

echo Products:
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" -e "SELECT COUNT(*) as total_products FROM products;"
echo.

echo Setup complete!
echo.
pause
