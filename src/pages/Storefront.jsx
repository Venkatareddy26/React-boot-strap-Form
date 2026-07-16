import { useCallback, useEffect, useMemo, useState } from 'react'
import { FaArrowRight, FaBalanceScale, FaBars, FaChevronLeft, FaChevronRight, FaHeart, FaRegHeart, FaSearch, FaShoppingBag, FaSlidersH, FaTimes, FaSignOutAlt, FaUserCircle } from 'react-icons/fa'
import ProductCard from '../components/commerce/ProductCard'
import CatalogFilters from '../components/commerce/CatalogFilters'
import CartDrawer from '../components/commerce/CartDrawer'
import ProductDetail from '../components/commerce/ProductDetail'
import { demoProducts, fallbackCategories } from '../data/catalog'
import { categoryAPI, productAPI } from '../services/api'
import useCommerceStore from '../store/useCommerceStore'

const initialFilters = { category_id: '', brand: '', min_price: '', max_price: '', min_rating: '', in_stock: false, is_bestseller: false, is_new_arrival: false, discount: false, search: '', sort: 'featured', page: 1, limit: 12 }

const pageWindow = (page, total) => Array.from({ length: Math.min(5, total) }, (_, index) => Math.max(1, Math.min(page - 2, total - 4)) + index).filter((value) => value <= total)
const discount = (item) => Number(item.original_price) > Number(item.price) ? (1 - Number(item.price) / Number(item.original_price)) * 100 : 0

function filterLocally(products, filters) {
  const query = filters.search.trim().toLowerCase()
  let output = products.filter((product) => {
    const searchable = `${product.name} ${product.brand} ${product.category_name} ${product.description}`.toLowerCase()
    return (!query || searchable.includes(query))
      && (!filters.category_id || String(product.category_id) === String(filters.category_id))
      && (!filters.brand || product.brand === filters.brand)
      && (!filters.min_price || Number(product.price) >= Number(filters.min_price))
      && (!filters.max_price || Number(product.price) <= Number(filters.max_price))
      && (!filters.min_rating || Number(product.rating) >= Number(filters.min_rating))
      && (!filters.in_stock || Number(product.stock) > 0)
      && (!filters.is_bestseller || Boolean(product.is_bestseller))
      && (!filters.is_new_arrival || Boolean(product.is_new_arrival))
      && (!filters.discount || discount(product) >= 20)
  })
  const sorters = {
    featured: (a, b) => Number(b.is_featured) - Number(a.is_featured) || Number(b.rating) - Number(a.rating),
    popular: (a, b) => Number(b.reviews_count) - Number(a.reviews_count),
    latest: (a, b) => new Date(b.created_at) - new Date(a.created_at),
    oldest: (a, b) => new Date(a.created_at) - new Date(b.created_at),
    price_asc: (a, b) => Number(a.price) - Number(b.price),
    price_desc: (a, b) => Number(b.price) - Number(a.price),
    rating: (a, b) => Number(b.rating) - Number(a.rating),
    best_selling: (a, b) => Number(b.reviews_count) - Number(a.reviews_count),
    discount: (a, b) => discount(b) - discount(a),
    name: (a, b) => a.name.localeCompare(b.name),
  }
  output = [...output].sort(sorters[filters.sort] || sorters.featured)
  return output
}

const serverSort = (sort) => ({
  featured: { sort_by: 'is_featured', sort_order: 'DESC' }, popular: { sort_by: 'reviews_count', sort_order: 'DESC' }, latest: { sort_by: 'created_at', sort_order: 'DESC' }, oldest: { sort_by: 'created_at', sort_order: 'ASC' }, price_asc: { sort_by: 'price', sort_order: 'ASC' }, price_desc: { sort_by: 'price', sort_order: 'DESC' }, rating: { sort_by: 'rating', sort_order: 'DESC' }, best_selling: { sort_by: 'reviews_count', sort_order: 'DESC' }, discount: { sort_by: 'discount_percentage', sort_order: 'DESC' }, name: { sort_by: 'name', sort_order: 'ASC' } }[sort] || {})

export default function Storefront({ productId, routeState, onNavigate, onAdmin, auth, onLogin, onAccount, onLogout }) {
  const commerce = useCommerceStore()
  const [filters, setFilters] = useState(initialFilters)
  const [searchDraft, setSearchDraft] = useState('')
  const [products, setProducts] = useState([])
  const [catalog, setCatalog] = useState(demoProducts)
  const [categories, setCategories] = useState(fallbackCategories)
  const [pagination, setPagination] = useState({ current_page: 1, total_pages: 1, total_items: demoProducts.length, has_next: false, has_prev: false })
  const [loading, setLoading] = useState(true)
  const [usingFallback, setUsingFallback] = useState(false)
  const [mobileFilters, setMobileFilters] = useState(false)
  const [cartOpen, setCartOpen] = useState(false)
  const [toast, setToast] = useState('')
  const [compare, setCompare] = useState([])
  const [showCompare, setShowCompare] = useState(false)

  const notify = useCallback((message) => { setToast(message); window.setTimeout(() => setToast(''), 3000) }, [])
  const changeFilter = useCallback((key, value) => setFilters((current) => ({ ...current, [key]: value, page: key === 'page' ? value : 1 })), [])
  const clearFilters = useCallback(() => { setSearchDraft(''); setFilters(initialFilters) }, [])

  useEffect(() => {
    const timer = window.setTimeout(() => setFilters((current) => current.search === searchDraft ? current : { ...current, search: searchDraft, page: 1 }), 300)
    return () => window.clearTimeout(timer)
  }, [searchDraft])

  useEffect(() => {
    let current = true
    categoryAPI.getAll().then((response) => {
      if (current && response.success && response.data.length) setCategories(response.data)
    }).catch(() => {})
    return () => { current = false }
  }, [])

  useEffect(() => {
    if (productId) return undefined
    let current = true
    setLoading(true)
    const params = { ...serverSort(filters.sort), page: filters.page, limit: filters.limit }
    ;['category_id', 'brand', 'min_price', 'max_price', 'min_rating', 'in_stock', 'is_bestseller', 'is_new_arrival'].forEach((key) => { if (filters[key] !== '' && filters[key] !== false) params[key] = filters[key] })
    if (filters.search.trim()) params.search = filters.search.trim()
    if (filters.discount) params.min_discount = 20
    productAPI.getAll(params).then((response) => {
      if (!current || !response.success) throw new Error('Product service is unavailable')
      setProducts(response.data)
      setCatalog(response.data)
      setPagination(response.pagination || { current_page: filters.page, total_pages: 1, total_items: response.data.length, has_next: false, has_prev: false })
      setUsingFallback(false)
    }).catch(() => {
      if (!current) return
      const result = filterLocally(demoProducts, filters)
      const totalPages = Math.max(1, Math.ceil(result.length / filters.limit))
      const safePage = Math.min(filters.page, totalPages)
      if (safePage !== filters.page) setFilters((value) => ({ ...value, page: safePage }))
      setProducts(result.slice((safePage - 1) * filters.limit, safePage * filters.limit))
      setCatalog(demoProducts)
      setPagination({ current_page: safePage, total_pages: totalPages, total_items: result.length, has_next: safePage < totalPages, has_prev: safePage > 1 })
      setUsingFallback(true)
    }).finally(() => { if (current) setLoading(false) })
    return () => { current = false }
  }, [filters, productId])

  const brands = useMemo(() => [...new Set(catalog.map((item) => item.brand).filter(Boolean))].sort(), [catalog])
  const suggestions = useMemo(() => {
    const search = searchDraft.trim().toLowerCase()
    return search ? catalog.filter((item) => `${item.name} ${item.brand}`.toLowerCase().includes(search)).slice(0, 5) : []
  }, [catalog, searchDraft])
  const wishlistIds = useMemo(() => new Set(commerce.wishlist.map((item) => item.id)), [commerce.wishlist])
  const cartCount = commerce.cart.reduce((sum, item) => sum + item.quantity, 0)

  const openProduct = (product) => { commerce.addRecentlyViewed(product); onNavigate(`/product/${product.id}`, { product }) }
  const addToCart = (product, quantity = 1) => { commerce.addToCart(product, quantity); notify(`${product.name} added to your bag`) }
  const buyNow = (product, quantity = 1) => { commerce.addToCart(product, quantity); setCartOpen(true) }
  const toggleWishlist = (product) => { const saved = wishlistIds.has(product.id); commerce.toggleWishlist(product); notify(saved ? 'Removed from your wishlist' : 'Saved to your wishlist') }
  const addToCompare = (product) => setCompare((items) => { if (items.some((item) => item.id === product.id)) return items; if (items.length === 3) { notify('You can compare up to three products'); return items }; notify(`${product.name} added for comparison`); return [...items, product] })
  const shareProduct = async (product) => { const url = `${window.location.origin}/product/${product.id}`; try { if (navigator.share) await navigator.share({ title: product.name, url }); else if (navigator.clipboard) await navigator.clipboard.writeText(url); notify('Product link copied') } catch { /* sharing was cancelled */ } }

  if (productId) return <div className="shop-shell">
    <header className="shop-header shop-detail-header"><button type="button" className="shop-wordmark" onClick={() => onNavigate('/')}><span>SM</span> ShopMart</button><button type="button" className="shop-detail-shop-link" onClick={() => onNavigate('/')}>Continue shopping</button><button type="button" className="shop-bag-button" onClick={() => setCartOpen(true)}><FaShoppingBag /> <span>Bag</span>{cartCount > 0 && <b>{cartCount}</b>}</button></header>
    <DetailRoute productId={productId} initialProduct={routeState?.product} catalog={catalog} onBack={() => onNavigate('/')} onOpen={openProduct} onAdd={addToCart} onBuyNow={buyNow} isWishlisted={wishlistIds} onWishlist={toggleWishlist} onCompare={addToCompare} onShare={shareProduct} />
    <CartDrawer open={cartOpen} onClose={() => setCartOpen(false)} cart={commerce.cart} onUpdate={commerce.updateCartQuantity} onRemove={commerce.removeFromCart} onCheckout={(total) => { notify(`Checkout total ${new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(total)} — connect a payment provider to complete.`); setCartOpen(false) }} />
    {toast && <div className="shop-toast" role="status">{toast}</div>}
  </div>

  return <div className="shop-shell"><StoreHeader search={searchDraft} onSearch={setSearchDraft} suggestions={suggestions} recentSearches={commerce.recentSearches} onSuggestion={(value) => { setSearchDraft(value); commerce.addRecentSearch(value) }} onNavigate={onNavigate} onAdmin={onAdmin} wishlistCount={commerce.wishlist.length} cartCount={cartCount} onCart={() => setCartOpen(true)} auth={auth} onLogin={onLogin} onAccount={onAccount} onLogout={onLogout} />
    <main className="shop-catalog" id="catalog"><section className="shop-catalog-hero"><div><p className="shop-eyebrow">The new everyday edit</p><h1>Beautifully useful,<br /><em>considered for life.</em></h1><p>Curated essentials with thoughtful design, transparent pricing, and easy returns.</p><button type="button" className="shop-button shop-button-inverse" onClick={() => document.getElementById('shop-products')?.scrollIntoView({ behavior: 'smooth' })}>Explore the collection <FaArrowRight /></button></div><div className="shop-hero-stat"><span>Free delivery <b>over ₹999</b></span><span>Simple returns <b>within 30 days</b></span></div></section>
      <section className="shop-category-rail" aria-label="Featured categories"><button type="button" className={!filters.category_id ? 'is-active' : ''} onClick={() => changeFilter('category_id', '')}>All products</button>{categories.map((category) => <button type="button" key={category.id} className={String(filters.category_id) === String(category.id) ? 'is-active' : ''} onClick={() => changeFilter('category_id', String(category.id))}>{category.name}</button>)}</section>
      <div className="shop-catalog-toolbar"><div><p className="shop-eyebrow">Curated for you</p><h2 id="shop-products">{loading ? 'Finding products…' : `${pagination.total_items} considered finds`}</h2>{usingFallback && <small>Showing the offline catalog while the local API is unavailable.</small>}</div><div><button type="button" className="shop-mobile-filter" onClick={() => setMobileFilters(true)}><FaSlidersH /> Filters</button><label>Sort<select value={filters.sort} onChange={(event) => changeFilter('sort', event.target.value)}><option value="featured">Featured</option><option value="popular">Popular</option><option value="latest">Latest</option><option value="oldest">Oldest</option><option value="price_asc">Price: low to high</option><option value="price_desc">Price: high to low</option><option value="rating">Top rated</option><option value="best_selling">Best selling</option><option value="discount">Highest discount</option><option value="name">Alphabetical</option></select></label></div></div>
      <div className="shop-catalog-layout"><CatalogFilters filters={filters} categories={categories} brands={brands} onChange={changeFilter} onClear={clearFilters} /><div className="shop-product-area">{loading ? <ProductSkeleton /> : products.length ? <div className="shop-product-grid">{products.map((product) => <ProductCard key={product.id} product={product} search={filters.search} isWishlisted={wishlistIds.has(product.id)} onOpen={openProduct} onAdd={addToCart} onBuyNow={buyNow} onWishlist={toggleWishlist} onCompare={addToCompare} onShare={shareProduct} />)}</div> : <div className="shop-no-results"><FaSearch /><h3>Nothing matched that search</h3><p>Try a broader term or reset the filters to explore everything.</p><button type="button" className="shop-button shop-button-primary" onClick={clearFilters}>Reset filters</button></div>}{!loading && pagination.total_pages > 1 && <nav className="shop-pagination" aria-label="Pagination"><button type="button" disabled={!pagination.has_prev} onClick={() => changeFilter('page', 1)}>First</button><button type="button" disabled={!pagination.has_prev} onClick={() => changeFilter('page', pagination.current_page - 1)} aria-label="Previous page"><FaChevronLeft /></button>{pageWindow(pagination.current_page, pagination.total_pages).map((page) => <button type="button" className={page === pagination.current_page ? 'is-active' : ''} key={page} onClick={() => changeFilter('page', page)}>{page}</button>)}<button type="button" disabled={!pagination.has_next} onClick={() => changeFilter('page', pagination.current_page + 1)} aria-label="Next page"><FaChevronRight /></button><button type="button" disabled={!pagination.has_next} onClick={() => changeFilter('page', pagination.total_pages)}>Last</button><label><span>Per page</span><select value={filters.limit} onChange={(event) => changeFilter('limit', Number(event.target.value))}><option value="12">12</option><option value="24">24</option><option value="36">36</option></select></label></nav>}</div></div></main>
    {mobileFilters && <><div className="shop-filter-scrim" onClick={() => setMobileFilters(false)} /><CatalogFilters mobile filters={filters} categories={categories} brands={brands} onChange={changeFilter} onClear={clearFilters} onClose={() => setMobileFilters(false)} /></>}
    {compare.length > 0 && <div className="shop-compare-bar"><FaBalanceScale /><span>{compare.length} product{compare.length > 1 ? 's' : ''} selected</span><button type="button" onClick={() => setShowCompare(true)}>Compare</button><button type="button" onClick={() => setCompare([])} aria-label="Clear comparison"><FaTimes /></button></div>}
    {showCompare && <CompareDialog products={compare} onClose={() => setShowCompare(false)} />}
    <CartDrawer open={cartOpen} onClose={() => setCartOpen(false)} cart={commerce.cart} onUpdate={commerce.updateCartQuantity} onRemove={commerce.removeFromCart} onCheckout={(total) => { notify(`Checkout total ${new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(total)} — connect a payment provider to complete.`); setCartOpen(false) }} />
    {toast && <div className="shop-toast" role="status">{toast}</div>}
  </div>
}

function StoreHeader({ search, onSearch, suggestions, recentSearches, onSuggestion, onNavigate, onAdmin, wishlistCount, cartCount, onCart, auth, onLogin, onAccount, onLogout }) {
  const [searchOpen, setSearchOpen] = useState(false)
  const selectSearch = (value) => { onSuggestion(value); setSearchOpen(false) }
  return <header className="shop-header"><button type="button" className="shop-wordmark" onClick={() => onNavigate('/')}><span>SM</span> ShopMart</button><nav><button type="button" onClick={() => onNavigate('/')}>Shop</button><button type="button" onClick={() => document.getElementById('shop-products')?.scrollIntoView({ behavior: 'smooth' })}>New arrivals</button>{auth?.hasRole('Super Admin', 'Admin') && <button type="button" onClick={onAdmin}>Admin</button>}</nav><div className="shop-header-actions"><div className={`shop-search ${searchOpen ? 'is-open' : ''}`}><FaSearch /><input value={search} onFocus={() => setSearchOpen(true)} onChange={(event) => onSearch(event.target.value)} onKeyDown={(event) => event.key === 'Enter' && selectSearch(search)} placeholder="Search the collection" aria-label="Search products" />{searchOpen && <div className="shop-search-menu">{suggestions.length > 0 ? suggestions.map((item) => <button type="button" key={item.id} onClick={() => selectSearch(item.name)}><img src={item.image_url} alt="" /><span>{item.name}<small>{item.brand}</small></span></button>) : recentSearches.length > 0 ? <><p>Recent searches</p>{recentSearches.map((item) => <button type="button" key={item} onClick={() => selectSearch(item)}><FaSearch /><span>{item}</span></button>)}</> : <p>Start typing to search by product, brand, or category.</p>}</div>}</div><button type="button" className="shop-header-icon" onClick={() => onNavigate('/')} aria-label="Wishlist"><FaRegHeart />{wishlistCount > 0 && <b>{wishlistCount}</b>}</button>{auth?.isAuthenticated ? <><button type="button" className="shop-account-button" onClick={onAccount}><FaUserCircle /><span>{auth.user?.name?.split(' ')[0] || 'Account'}</span></button><button type="button" className="shop-header-icon shop-logout" onClick={onLogout} aria-label="Sign out"><FaSignOutAlt /></button></> : <button type="button" className="shop-signin-button" onClick={onLogin}>Sign in</button>}<button type="button" className="shop-bag-button" onClick={onCart}><FaShoppingBag /> <span>Bag</span>{cartCount > 0 && <b>{cartCount}</b>}</button></div></header>
}

function ProductSkeleton() { return <div className="shop-product-grid">{Array.from({ length: 8 }, (_, index) => <div className="shop-skeleton" key={index}><i /><b /><b /><span /></div>)}</div> }

function DetailRoute({ productId, initialProduct, catalog, ...props }) {
  const [product, setProduct] = useState(initialProduct || catalog.find((item) => String(item.id) === String(productId)) || demoProducts.find((item) => String(item.id) === String(productId)))
  useEffect(() => {
    let current = true
    const local = initialProduct || catalog.find((item) => String(item.id) === String(productId)) || demoProducts.find((item) => String(item.id) === String(productId))
    setProduct(local)
    productAPI.getById(productId).then((response) => {
      if (current && response.success) setProduct(response.data)
    }).catch(() => {})
    return () => { current = false }
  }, [productId, initialProduct, catalog])
  if (!product) return <main className="shop-detail-page"><div className="shop-no-results"><h1>Product not found</h1><button type="button" className="shop-button shop-button-primary" onClick={props.onBack}>Return to shop</button></div></main>
  const related = catalog.filter((item) => item.id !== product.id && (item.category_id === product.category_id || item.category_name === product.category_name))
  return <ProductDetail product={product} relatedProducts={related} isWishlisted={props.isWishlisted.has(product.id)} {...props} />
}

function CompareDialog({ products, onClose }) { return <div className="shop-compare-modal" role="dialog" aria-modal="true" aria-label="Product comparison"><div><button type="button" onClick={onClose} aria-label="Close comparison"><FaTimes /></button><p className="shop-eyebrow">Compare choices</p><h2>Find your perfect fit</h2><div className="shop-compare-table"><div><span>Product</span><span>Price</span><span>Rating</span><span>Availability</span></div>{products.map((product) => <div key={product.id}><img src={product.image_url} alt="" /><strong>{product.name}</strong><span>₹{Number(product.price).toLocaleString('en-IN')}</span><span>{product.rating} / 5</span><span>{product.stock > 0 ? 'In stock' : 'Out of stock'}</span></div>)}</div></div></div> }
