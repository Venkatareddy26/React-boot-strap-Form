@echo off
echo ================================
echo Setting up Enhanced Products
echo ================================
echo.

echo Creating enhanced schema...
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" < "backend\database\enhanced-products-schema.sql"

echo.
echo Setup complete!
echo.

echo Verifying data...
C:\xampp\mysql\bin\mysql.exe -u root -D "react-bootstrap-form-backend" -e "SELECT COUNT(*) as total_products FROM products;"
echo.

pause
