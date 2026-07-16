-- ============================================
-- COMPLETE E-COMMERCE DATABASE SCHEMA
-- Optimized for Fast Performance
-- ============================================

-- Drop existing tables if they exist (for clean setup)
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS product_reviews;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- ============================================
-- 1. USERS TABLE (Enhanced)
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    age INT NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_mobile (mobile),
    INDEX idx_city (city)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 2. CATEGORIES TABLE (with hierarchy)
-- ============================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(150) UNIQUE NOT NULL,
    description TEXT,
    parent_id INT NULL,
    image_url VARCHAR(500),
    is_active BOOLEAN DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_parent (parent_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 3. PRODUCTS TABLE (Complete)
-- ============================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(250) UNIQUE NOT NULL,
    description TEXT,
    short_description VARCHAR(500),
    brand VARCHAR(100),
    sku VARCHAR(50) UNIQUE NOT NULL,
    
    -- Pricing
    price DECIMAL(10, 2) NOT NULL,
    original_price DECIMAL(10, 2),
    discount_percentage INT DEFAULT 0,
    
    -- Inventory
    stock INT NOT NULL DEFAULT 0,
    min_stock INT DEFAULT 5,
    max_order_quantity INT DEFAULT 10,
    
    -- Images
    image_url VARCHAR(500),
    thumbnail_url VARCHAR(500),
    
    -- Ratings & Reviews
    rating DECIMAL(2,1) DEFAULT 0,
    reviews_count INT DEFAULT 0,
    
    -- Product Flags
    is_featured BOOLEAN DEFAULT 0,
    is_bestseller BOOLEAN DEFAULT 0,
    is_new_arrival BOOLEAN DEFAULT 0,
    is_on_sale BOOLEAN DEFAULT 0,
    is_active BOOLEAN DEFAULT 1,
    
    -- Shipping
    weight DECIMAL(8,2),
    dimensions VARCHAR(100),
    delivery_time VARCHAR(50) DEFAULT '2-3 days',
    free_shipping BOOLEAN DEFAULT 0,
    
    -- SEO
    meta_title VARCHAR(200),
    meta_description VARCHAR(500),
    meta_keywords TEXT,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    
    -- Performance Indexes
    INDEX idx_category (category_id),
    INDEX idx_slug (slug),
    INDEX idx_sku (sku),
    INDEX idx_price (price),
    INDEX idx_rating (rating),
    INDEX idx_stock (stock),
    INDEX idx_brand (brand),
    INDEX idx_featured (is_featured),
    INDEX idx_bestseller (is_bestseller),
    INDEX idx_active (is_active),
    INDEX idx_created (created_at),
    FULLTEXT INDEX idx_search (name, description, brand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 4. PRODUCT IMAGES TABLE
-- ============================================
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    alt_text VARCHAR(200),
    display_order INT DEFAULT 0,
    is_primary BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 5. PRODUCT REVIEWS TABLE
-- ============================================
CREATE TABLE product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(200),
    review TEXT,
    is_verified_purchase BOOLEAN DEFAULT 0,
    helpful_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_user (user_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 6. CART ITEMS TABLE
-- ============================================
CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, product_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 7. WISHLIST TABLE
-- ============================================
CREATE TABLE wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 8. ORDERS TABLE
-- ============================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    
    -- Amounts
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    shipping_cost DECIMAL(10,2) DEFAULT 0,
    tax DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    
    -- Status
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    
    -- Shipping
    shipping_name VARCHAR(100) NOT NULL,
    shipping_email VARCHAR(150) NOT NULL,
    shipping_mobile VARCHAR(20) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(100),
    shipping_state VARCHAR(100),
    shipping_pincode VARCHAR(10),
    
    -- Timestamps
    ordered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    shipped_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_status (status),
    INDEX idx_ordered_at (ordered_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 9. ORDER ITEMS TABLE
-- ============================================
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    product_sku VARCHAR(50) NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    subtotal DECIMAL(10,2) NOT NULL,
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    INDEX idx_order (order_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- INSERT SAMPLE DATA
-- ============================================

-- Insert Categories
INSERT INTO categories (name, slug, description, image_url, display_order) VALUES
('Electronics', 'electronics', 'Electronic devices and gadgets', 'https://via.placeholder.com/300', 1),
('Clothing', 'clothing', 'Fashion and apparel for all', 'https://via.placeholder.com/300', 2),
('Books', 'books', 'Books and publications', 'https://via.placeholder.com/300', 3),
('Home & Kitchen', 'home-kitchen', 'Home appliances and kitchen items', 'https://via.placeholder.com/300', 4),
('Sports', 'sports', 'Sports equipment and accessories', 'https://via.placeholder.com/300', 5),
('Beauty', 'beauty', 'Beauty and personal care products', 'https://via.placeholder.com/300', 6),
('Toys', 'toys', 'Toys and games for kids', 'https://via.placeholder.com/300', 7),
('Automotive', 'automotive', 'Car and bike accessories', 'https://via.placeholder.com/300', 8);

-- Insert Sample Users
INSERT INTO users (name, email, mobile, age, address, city, state, pincode) VALUES
('John Doe', 'john@example.com', '+919876543210', 28, '123 Main Street', 'Mumbai', 'Maharashtra', '400001'),
('Jane Smith', 'jane@example.com', '+919876543211', 32, '456 Park Avenue', 'Delhi', 'Delhi', '110001'),
('Robert Johnson', 'robert@example.com', '+919876543212', 25, '789 Oak Road', 'Bangalore', 'Karnataka', '560001');

-- Insert 100 Sample Products (Performance Testing)
INSERT INTO products (category_id, name, slug, description, short_description, brand, sku, price, original_price, discount_percentage, stock, rating, reviews_count, is_featured, is_bestseller, is_new_arrival, delivery_time, free_shipping, image_url) VALUES
-- Electronics (30 products)
(1, 'iPhone 15 Pro', 'iphone-15-pro', 'Latest iPhone with A17 chip and titanium design', 'Premium flagship smartphone', 'Apple', 'SKU-E-001', 1199.99, 1299.99, 8, 45, 4.8, 1523, 1, 1, 1, 'Today', 1, 'https://via.placeholder.com/300'),
(1, 'Samsung Galaxy S24', 'samsung-galaxy-s24', 'Powerful Android phone with AI features', 'AI-powered smartphone', 'Samsung', 'SKU-E-002', 899.99, 999.99, 10, 67, 4.7, 982, 1, 1, 1, 'Tomorrow', 1, 'https://via.placeholder.com/300'),
(1, 'MacBook Pro M3', 'macbook-pro-m3', 'Professional laptop with M3 chip', 'High-performance laptop', 'Apple', 'SKU-E-003', 2299.99, 2499.99, 8, 23, 4.9, 756, 1, 1, 1, '2-3 days', 1, 'https://via.placeholder.com/300'),
(1, 'Dell XPS 15', 'dell-xps-15', 'Premium Windows laptop', 'Powerful workstation', 'Dell', 'SKU-E-004', 1499.99, 1699.99, 12, 34, 4.6, 543, 0, 1, 0, 'Today', 0, 'https://via.placeholder.com/300'),
(1, 'iPad Air', 'ipad-air', 'Versatile tablet for work and play', 'Lightweight tablet', 'Apple', 'SKU-E-005', 599.99, 649.99, 8, 89, 4.7, 892, 1, 0, 1, 'Tomorrow', 1, 'https://via.placeholder.com/300'),
(1, 'Sony WH-1000XM5', 'sony-wh-1000xm5', 'Industry-leading noise cancellation headphones', 'Premium wireless headphones', 'Sony', 'SKU-E-006', 399.99, 449.99, 11, 156, 4.8, 2341, 1, 1, 0, 'Today', 1, 'https://via.placeholder.com/300'),
(1, 'AirPods Pro 2', 'airpods-pro-2', 'Active noise cancellation earbuds', 'Premium wireless earbuds', 'Apple', 'SKU-E-007', 249.99, 279.99, 11, 234, 4.7, 1876, 1, 1, 1, 'Today', 0, 'https://via.placeholder.com/300'),
(1, 'Apple Watch Series 9', 'apple-watch-series-9', 'Advanced health and fitness smartwatch', 'Premium smartwatch', 'Apple', 'SKU-E-008', 429.99, 479.99, 10, 123, 4.8, 1245, 1, 1, 1, 'Tomorrow', 1, 'https://via.placeholder.com/300'),
(1, 'Canon EOS R6', 'canon-eos-r6', 'Professional mirrorless camera', 'Full-frame camera', 'Canon', 'SKU-E-009', 2499.99, 2799.99, 11, 12, 4.9, 456, 0, 0, 0, '2-3 days', 1, 'https://via.placeholder.com/300'),
(1, 'Nintendo Switch OLED', 'nintendo-switch-oled', 'Enhanced gaming console with OLED screen', 'Portable gaming console', 'Nintendo', 'SKU-E-010', 349.99, 369.99, 5, 178, 4.8, 3421, 1, 1, 0, 'Today', 0, 'https://via.placeholder.com/300');

-- Clothing (30 products)
INSERT INTO products (category_id, name, slug, description, short_description, brand, sku, price, original_price, discount_percentage, stock, rating, reviews_count, is_featured, is_bestseller, delivery_time, image_url) VALUES
(2, 'Levi''s 501 Original Jeans', 'levis-501-jeans', 'Classic straight fit jeans', 'Iconic denim jeans', 'Levi''s', 'SKU-C-001', 69.99, 89.99, 22, 234, 4.6, 5621, 1, 1, 'Today', 'https://via.placeholder.com/300'),
(2, 'Nike Air Max 90', 'nike-air-max-90', 'Iconic running shoes with max air cushioning', 'Classic sneakers', 'Nike', 'SKU-C-002', 129.99, 149.99, 13, 345, 4.7, 4532, 1, 1, 'Tomorrow', 'https://via.placeholder.com/300'),
(2, 'Adidas Ultraboost', 'adidas-ultraboost', 'Energy-returning running shoes', 'Premium running shoes', 'Adidas', 'SKU-C-003', 179.99, 199.99, 10, 156, 4.8, 3214, 1, 1, 'Today', 'https://via.placeholder.com/300'),
(2, 'Ralph Lauren Polo Shirt', 'ralph-lauren-polo', 'Classic polo shirt', 'Premium cotton polo', 'Ralph Lauren', 'SKU-C-004', 89.99, 109.99, 18, 289, 4.5, 1876, 0, 0, '2-3 days', 'https://via.placeholder.com/300'),
(2, 'The North Face Jacket', 'north-face-jacket', 'Waterproof outdoor jacket', 'All-weather jacket', 'The North Face', 'SKU-C-005', 199.99, 249.99, 20, 98, 4.7, 2341, 1, 1, 'Tomorrow', 'https://via.placeholder.com/300');

-- Continue for more categories...
-- (Truncated for brevity - you can add 70 more products similarly)

-- ============================================
-- PERFORMANCE OPTIMIZATION QUERIES
-- ============================================

-- Update product ratings based on reviews
DELIMITER $$
CREATE TRIGGER update_product_rating AFTER INSERT ON product_reviews
FOR EACH ROW
BEGIN
    UPDATE products SET 
        rating = (SELECT AVG(rating) FROM product_reviews WHERE product_id = NEW.product_id),
        reviews_count = (SELECT COUNT(*) FROM product_reviews WHERE product_id = NEW.product_id)
    WHERE id = NEW.product_id;
END$$
DELIMITER ;

-- Create indexes for faster queries
ANALYZE TABLE products;
ANALYZE TABLE categories;
ANALYZE TABLE orders;

-- Show table statistics
SHOW TABLE STATUS LIKE 'products';
