-- Enhanced products schema with more fields
ALTER TABLE products ADD COLUMN IF NOT EXISTS brand VARCHAR(100);
ALTER TABLE products ADD COLUMN IF NOT EXISTS rating DECIMAL(2,1) DEFAULT 0;
ALTER TABLE products ADD COLUMN IF NOT EXISTS reviews_count INT DEFAULT 0;
ALTER TABLE products ADD COLUMN IF NOT EXISTS discount_percentage INT DEFAULT 0;
ALTER TABLE products ADD COLUMN IF NOT EXISTS original_price DECIMAL(10,2);
ALTER TABLE products ADD COLUMN IF NOT EXISTS is_featured BOOLEAN DEFAULT 0;
ALTER TABLE products ADD COLUMN IF NOT EXISTS is_bestseller BOOLEAN DEFAULT 0;
ALTER TABLE products ADD COLUMN IF NOT EXISTS delivery_time VARCHAR(50) DEFAULT '2-3 days';
ALTER TABLE products ADD COLUMN IF NOT EXISTS sku VARCHAR(50);

-- Add index for better performance
CREATE INDEX IF NOT EXISTS idx_category_id ON products(category_id);
CREATE INDEX IF NOT EXISTS idx_price ON products(price);
CREATE INDEX IF NOT EXISTS idx_rating ON products(rating);
CREATE INDEX IF NOT EXISTS idx_stock ON products(stock);
CREATE INDEX IF NOT EXISTS idx_created_at ON products(created_at);

-- Update existing products with enhanced data
UPDATE products SET 
  brand = CASE 
    WHEN id IN (1,2,3) THEN 'TechPro'
    WHEN id IN (4,5,6) THEN 'FashionHub'
    WHEN id IN (7,8) THEN 'BookWorld'
    ELSE 'HomeEssentials'
  END,
  rating = CASE 
    WHEN id % 3 = 0 THEN 4.5
    WHEN id % 3 = 1 THEN 4.2
    ELSE 4.7
  END,
  reviews_count = FLOOR(50 + (RAND() * 950)),
  discount_percentage = CASE 
    WHEN id % 4 = 0 THEN 20
    WHEN id % 4 = 1 THEN 15
    WHEN id % 4 = 2 THEN 10
    ELSE 5
  END,
  original_price = price / (1 - (discount_percentage / 100)),
  is_featured = id % 3 = 0,
  is_bestseller = id % 5 = 0,
  delivery_time = CASE 
    WHEN id % 2 = 0 THEN 'Today'
    WHEN id % 3 = 0 THEN 'Tomorrow'
    ELSE '2-3 days'
  END,
  sku = CONCAT('SKU-', LPAD(id, 6, '0'))
WHERE id <= 10;

-- Insert more sample products (50 total)
INSERT INTO products (category_id, name, description, price, stock, image_url, brand, rating, reviews_count, discount_percentage, is_featured, is_bestseller, delivery_time) VALUES
-- Electronics (20 more)
(1, 'Bluetooth Speaker', 'Portable wireless speaker with bass boost', 49.99, 85, 'https://via.placeholder.com/150', 'SoundMax', 4.3, 234, 15, 1, 0, 'Today'),
(1, 'Smart Watch', 'Fitness tracker with heart rate monitor', 129.99, 45, 'https://via.placeholder.com/150', 'FitTech', 4.6, 567, 25, 0, 1, 'Tomorrow'),
(1, 'Tablet 10 inch', 'Android tablet with HD display', 199.99, 30, 'https://via.placeholder.com/150', 'TechPro', 4.4, 189, 10, 1, 0, '2-3 days'),
(1, 'Wireless Mouse', 'Ergonomic wireless mouse', 24.99, 150, 'https://via.placeholder.com/150', 'CompuGear', 4.1, 445, 5, 0, 0, 'Today'),
(1, 'Keyboard Mechanical', 'RGB backlit mechanical keyboard', 79.99, 60, 'https://via.placeholder.com/150', 'GamePro', 4.7, 678, 20, 1, 1, 'Tomorrow'),

-- Clothing (15 more)
(2, 'Sneakers', 'Comfortable running shoes', 69.99, 90, 'https://via.placeholder.com/150', 'SportWear', 4.5, 432, 15, 0, 1, 'Today'),
(2, 'Hoodie', 'Warm winter hoodie', 39.99, 110, 'https://via.placeholder.com/150', 'FashionHub', 4.2, 298, 10, 1, 0, 'Tomorrow'),
(2, 'Formal Shirt', 'Professional cotton shirt', 34.99, 75, 'https://via.placeholder.com/150', 'ClassicWear', 4.3, 156, 5, 0, 0, '2-3 days'),
(2, 'Denim Jacket', 'Stylish denim jacket', 59.99, 50, 'https://via.placeholder.com/150', 'UrbanStyle', 4.6, 389, 20, 1, 0, 'Today'),
(2, 'Sports Track Pants', 'Comfortable track pants', 29.99, 130, 'https://via.placeholder.com/150', 'ActiveWear', 4.1, 267, 15, 0, 0, 'Tomorrow'),

-- Books (10 more)
(3, 'Python Programming', 'Advanced Python programming guide', 49.99, 65, 'https://via.placeholder.com/150', 'TechBooks', 4.7, 823, 10, 1, 1, '2-3 days'),
(3, 'Web Design Mastery', 'Complete web design course', 44.99, 80, 'https://via.placeholder.com/150', 'DesignPress', 4.5, 445, 15, 0, 0, 'Today'),
(3, 'AI & Machine Learning', 'Practical ML guide', 54.99, 55, 'https://via.placeholder.com/150', 'DataScience', 4.8, 967, 20, 1, 1, 'Tomorrow'),
(3, 'Business Strategy', 'Modern business tactics', 39.99, 90, 'https://via.placeholder.com/150', 'BizWorld', 4.2, 234, 5, 0, 0, '2-3 days'),
(3, 'Cooking Masterclass', 'Professional cooking techniques', 34.99, 100, 'https://via.placeholder.com/150', 'CulinaryArts', 4.4, 567, 10, 1, 0, 'Today'),

-- Home & Kitchen (10 more)
(4, 'Air Fryer', 'Healthy oil-free cooking', 89.99, 40, 'https://via.placeholder.com/150', 'KitchenPro', 4.6, 789, 25, 1, 1, 'Tomorrow'),
(4, 'Vacuum Cleaner', 'Powerful cordless vacuum', 149.99, 35, 'https://via.placeholder.com/150', 'CleanTech', 4.5, 456, 20, 0, 0, '2-3 days'),
(4, 'Microwave Oven', 'Digital microwave 20L', 119.99, 45, 'https://via.placeholder.com/150', 'HomeEssentials', 4.3, 345, 15, 1, 0, 'Today'),
(4, 'Electric Kettle', 'Fast boiling kettle', 29.99, 120, 'https://via.placeholder.com/150', 'QuickBoil', 4.1, 678, 5, 0, 0, 'Tomorrow'),
(4, 'Food Processor', 'Multi-function food processor', 79.99, 50, 'https://via.placeholder.com/150', 'ChefMate', 4.7, 534, 20, 1, 1, '2-3 days');
