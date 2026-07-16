-- Add categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Add products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('Electronics', 'Electronic devices and gadgets'),
('Clothing', 'Fashion and apparel'),
('Books', 'Books and publications'),
('Home & Kitchen', 'Home appliances and kitchen items');

-- Insert sample products
INSERT INTO products (category_id, name, description, price, stock, image_url) VALUES
(1, 'Smartphone X1', 'Latest smartphone with advanced features', 599.99, 50, 'https://via.placeholder.com/150'),
(1, 'Laptop Pro', 'High-performance laptop for professionals', 1299.99, 30, 'https://via.placeholder.com/150'),
(1, 'Wireless Headphones', 'Noise-cancelling wireless headphones', 199.99, 100, 'https://via.placeholder.com/150'),
(2, 'Cotton T-Shirt', 'Comfortable cotton t-shirt', 19.99, 200, 'https://via.placeholder.com/150'),
(2, 'Jeans', 'Classic blue jeans', 49.99, 150, 'https://via.placeholder.com/150'),
(2, 'Winter Jacket', 'Warm winter jacket', 89.99, 75, 'https://via.placeholder.com/150'),
(3, 'JavaScript Guide', 'Complete JavaScript programming guide', 39.99, 120, 'https://via.placeholder.com/150'),
(3, 'React Cookbook', 'Modern React development cookbook', 44.99, 90, 'https://via.placeholder.com/150'),
(4, 'Coffee Maker', 'Automatic coffee maker', 79.99, 60, 'https://via.placeholder.com/150'),
(4, 'Blender', 'High-speed blender', 59.99, 80, 'https://via.placeholder.com/150');
