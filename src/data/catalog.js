export const demoProducts = [
  ['Smartphone 128GB', 'TechPro', 'Electronics', 599.99, 749.99, 50, 4.5, 823, 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=900&h=900&fit=crop'],
  ['Wireless Noise-Cancelling Headphones', 'SoundMax', 'Electronics', 149.99, 199.99, 3, 4.7, 1205, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=900&h=900&fit=crop'],
  ['Smart Watch Series 8', 'TechPro', 'Electronics', 299.99, 399.99, 0, 4.3, 634, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=900&h=900&fit=crop'],
  ['Organic Cotton Everyday Tee', 'UrbanWear', 'Clothing', 29.99, 49.99, 120, 4.2, 456, 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=900&h=900&fit=crop'],
  ['Classic Straight Denim', 'DenimCo', 'Clothing', 59.99, 89.99, 45, 4.0, 321, 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=900&h=900&fit=crop'],
  ['The Art of Modern Programming', 'TechBooks', 'Books', 24.99, 34.99, 200, 4.8, 1890, 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=900&h=900&fit=crop'],
  ['65-inch OLED Smart TV', 'VisionPro', 'Electronics', 1299.99, 1799.99, 8, 4.6, 567, 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=900&h=900&fit=crop'],
  ['Stainless Steel French Press', 'HomeChef', 'Home & Kitchen', 34.99, 44.99, 75, 4.4, 890, 'https://images.unsplash.com/photo-1572119865084-43c285814d63?w=900&h=900&fit=crop'],
  ['Portable Bluetooth Speaker', 'SoundMax', 'Electronics', 79.99, 99.99, 2, 4.1, 344, 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=900&h=900&fit=crop'],
  ['Design Patterns Reference', 'TechBooks', 'Books', 39.99, 54.99, 150, 4.9, 2340, 'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=900&h=900&fit=crop'],
  ['Waterproof Puffer Jacket', 'UrbanWear', 'Clothing', 89.99, 139.99, 30, 4.3, 278, 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=900&h=900&fit=crop'],
  ['Robot Vacuum with Mapping', 'SmartHome', 'Home & Kitchen', 249.99, 349.99, 15, 4.5, 912, 'https://images.unsplash.com/photo-1558618666-fcd25c85f82e?w=900&h=900&fit=crop'],
  ['Mechanical Gaming Keyboard', 'GameGear', 'Electronics', 109.99, 149.99, 22, 4.6, 445, 'https://images.unsplash.com/photo-1541140532154-b024d705b90a?w=900&h=900&fit=crop'],
  ['Precision Gaming Mouse', 'GameGear', 'Electronics', 69.99, 89.99, 60, 4.4, 567, 'https://images.unsplash.com/photo-1527814050087-3793815479db?w=900&h=900&fit=crop'],
  ['Leather Crossbody Bag', 'LeatherCraft', 'Clothing', 79.99, 119.99, 18, 4.7, 189, 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=900&h=900&fit=crop'],
  ['Digital Air Fryer XL', 'HomeChef', 'Home & Kitchen', 89.99, 129.99, 42, 4.5, 1345, 'https://images.unsplash.com/photo-1585515320310-259814833e62?w=900&h=900&fit=crop'],
].map(([name, brand, category_name, price, original_price, stock, rating, reviews_count, image_url], index) => ({
  id: index + 1,
  category_id: ['Electronics', 'Clothing', 'Books', 'Home & Kitchen'].indexOf(category_name) + 1,
  category_name, name, brand, price, original_price, stock, rating, reviews_count, image_url,
  sku: `SM-${String(index + 1).padStart(5, '0')}`,
  description: `A thoughtfully designed ${name.toLowerCase()} built for everyday use.`,
  short_description: `Premium ${category_name.toLowerCase()} essential.`,
  delivery_time: index % 3 === 0 ? 'Today' : index % 3 === 1 ? 'Tomorrow' : '2–3 days',
  is_featured: index % 3 === 0,
  is_bestseller: index % 4 === 0,
  is_new_arrival: index % 5 === 0,
  created_at: new Date(Date.now() - index * 86400000).toISOString(),
}))

export const fallbackCategories = ['Electronics', 'Clothing', 'Books', 'Home & Kitchen'].map((name, index) => ({ id: index + 1, name }))

export const money = (value) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(Number(value) || 0)
export const discountOf = (product) => Math.max(0, Math.round((1 - Number(product.price) / Number(product.original_price || product.price)) * 100))
export const isNew = (product) => Boolean(product.is_new_arrival) || (Date.now() - new Date(product.created_at || 0).getTime()) < 30 * 86400000
