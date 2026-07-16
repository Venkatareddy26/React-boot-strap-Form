import { FaCheck, FaChevronDown, FaFilter, FaStar, FaTimes } from 'react-icons/fa'

const Toggle = ({ checked, onChange, children }) => <label className="shop-toggle"><span>{children}</span><input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} /><i /></label>

export default function CatalogFilters({ filters, categories, brands, onChange, onClear, mobile = false, onClose }) {
  const active = Object.entries(filters).filter(([key, value]) => key !== 'page' && key !== 'limit' && value !== '' && value !== false).length
  return (
    <aside className={`shop-filters ${mobile ? 'shop-filters-mobile' : ''}`} aria-label="Catalog filters">
      <div className="shop-filter-heading"><div><FaFilter /><strong>Filters</strong>{active > 0 && <b>{active}</b>}</div>{mobile ? <button type="button" onClick={onClose} aria-label="Close filters"><FaTimes /></button> : <button type="button" onClick={onClear}>Reset</button>}</div>
      <FilterGroup title="Category">
        {categories.map((category) => <label className="shop-check" key={category.id}><input type="radio" name="category" checked={String(filters.category_id) === String(category.id)} onChange={() => onChange('category_id', String(category.id))} /><i>{String(filters.category_id) === String(category.id) && <FaCheck />}</i>{category.name}</label>)}
        {filters.category_id && <button type="button" className="shop-text-action" onClick={() => onChange('category_id', '')}>All categories</button>}
      </FilterGroup>
      <FilterGroup title="Price range">
        <div className="shop-price-inputs"><label>Min<input type="number" min="0" value={filters.min_price} onChange={(event) => onChange('min_price', event.target.value)} placeholder="₹0" /></label><span>—</span><label>Max<input type="number" min="0" value={filters.max_price} onChange={(event) => onChange('max_price', event.target.value)} placeholder="₹5,000" /></label></div>
      </FilterGroup>
      <FilterGroup title="Customer rating">
        {[4, 3, 2].map((rating) => <label className="shop-check" key={rating}><input type="radio" name="rating" checked={String(filters.min_rating) === String(rating)} onChange={() => onChange('min_rating', String(rating))} /><i>{String(filters.min_rating) === String(rating) && <FaCheck />}</i><span className="shop-star-line">{Array.from({ length: rating }, (_, index) => <FaStar key={index} />)} <small>& up</small></span></label>)}
      </FilterGroup>
      <FilterGroup title="Brands">
        {brands.slice(0, 6).map((brand) => <label className="shop-check" key={brand}><input type="radio" name="brand" checked={filters.brand === brand} onChange={() => onChange('brand', filters.brand === brand ? '' : brand)} /><i>{filters.brand === brand && <FaCheck />}</i>{brand}</label>)}
      </FilterGroup>
      <FilterGroup title="Availability"><Toggle checked={filters.in_stock} onChange={(value) => onChange('in_stock', value)}>In stock only</Toggle><Toggle checked={filters.is_new_arrival} onChange={(value) => onChange('is_new_arrival', value)}>New arrivals</Toggle><Toggle checked={filters.is_bestseller} onChange={(value) => onChange('is_bestseller', value)}>Best sellers</Toggle></FilterGroup>
      <FilterGroup title="Savings"><Toggle checked={filters.discount} onChange={(value) => onChange('discount', value)}>20% off or more</Toggle></FilterGroup>
      {mobile && <button type="button" className="shop-button shop-button-primary shop-mobile-apply" onClick={onClose}>Show results</button>}
    </aside>
  )
}

function FilterGroup({ title, children }) {
  return <section className="shop-filter-group"><h3>{title}<FaChevronDown /></h3>{children}</section>
}
