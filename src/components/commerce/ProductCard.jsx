import { FaBalanceScale, FaBolt, FaHeart, FaRegHeart, FaShareAlt, FaShoppingBag, FaShoppingCart, FaStar } from 'react-icons/fa'
import { discountOf, isNew, money } from '../../data/catalog'

const highlight = (text, query) => {
  if (!query?.trim()) return text
  const parts = String(text).split(new RegExp(`(${query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'ig'))
  return parts.map((part, index) => part.toLowerCase() === query.toLowerCase() ? <mark key={index}>{part}</mark> : part)
}

export default function ProductCard({ product, search, isWishlisted, onOpen, onAdd, onBuyNow, onWishlist, onCompare, onShare }) {
  const discount = discountOf(product)
  const stock = Number(product.stock) || 0
  const lowStock = stock > 0 && stock <= 3

  return (
    <article className="shop-product-card">
      <button className="shop-card-image" type="button" onClick={() => onOpen(product)} aria-label={`View ${product.name}`}>
        <img src={product.image_url} alt={product.name} loading="lazy" onError={(event) => { event.currentTarget.src = 'https://placehold.co/900x900/f2f0ff/3d2ca3?text=ShopMart' }} />
        <span className="shop-image-shade" />
        <span className="shop-badges">
          {discount > 0 && <span className="shop-badge shop-badge-sale">-{discount}%</span>}
          {isNew(product) && <span className="shop-badge shop-badge-new"><FaBolt /> New</span>}
          {Boolean(product.is_bestseller) && <span className="shop-badge shop-badge-dark">Bestseller</span>}
        </span>
      </button>

      <div className="shop-card-actions" aria-label="Product actions">
        <button type="button" className={isWishlisted ? 'is-active' : ''} onClick={() => onWishlist(product)} aria-label={isWishlisted ? 'Remove from wishlist' : 'Add to wishlist'}>
          {isWishlisted ? <FaHeart /> : <FaRegHeart />}
        </button>
        <button type="button" onClick={() => onCompare(product)} aria-label="Compare product"><FaBalanceScale /></button>
        <button type="button" onClick={() => onShare(product)} aria-label="Share product"><FaShareAlt /></button>
      </div>

      <div className="shop-card-copy">
        <div className="shop-card-meta"><span>{product.category_name || 'Curated edit'}</span><span>{product.brand || 'ShopMart'}</span></div>
        <button type="button" className="shop-product-name" onClick={() => onOpen(product)}>{highlight(product.name, search)}</button>
        <p>{product.short_description || product.description || 'Designed with performance and everyday comfort in mind.'}</p>
        <div className="shop-rating" aria-label={`${product.rating || 0} out of 5 stars, ${product.reviews_count || 0} reviews`}><FaStar /> <strong>{Number(product.rating || 0).toFixed(1)}</strong><span>({Number(product.reviews_count || 0).toLocaleString()})</span></div>
        <div className="shop-price-row"><strong>{money(product.price)}</strong>{discount > 0 && <><s>{money(product.original_price)}</s><span>{discount}% off</span></>}</div>
        <div className="shop-variants" aria-label="Available colors"><i /><i /><i /></div>
        <div className="shop-stock-row"><span className={stock === 0 ? 'out' : lowStock ? 'low' : ''}>{stock === 0 ? 'Out of stock' : lowStock ? `Only ${stock} left` : 'In stock'}</span><small>{product.sku || `SKU-${product.id}`}</small></div>
        <div className="shop-card-buttons">
          <button type="button" className="shop-button shop-button-primary" disabled={!stock} onClick={() => onAdd(product)}><FaShoppingCart /> {stock ? 'Add to cart' : 'Unavailable'}</button>
          <button type="button" className="shop-button shop-button-quiet" disabled={!stock} onClick={() => onBuyNow(product)} title="Buy now"><FaShoppingBag /></button>
        </div>
        <button type="button" className="shop-quick-view" onClick={() => onOpen(product)}>Quick view <span>→</span></button>
      </div>
    </article>
  )
}
