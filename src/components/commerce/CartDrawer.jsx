import { FaArrowRight, FaMinus, FaPlus, FaShieldAlt, FaShoppingBag, FaTimes, FaTrash } from 'react-icons/fa'
import { money } from '../../data/catalog'

export default function CartDrawer({ open, onClose, cart, onUpdate, onRemove, onCheckout }) {
  const subtotal = cart.reduce((sum, item) => sum + Number(item.price) * item.quantity, 0)
  const shipping = subtotal >= 999 || subtotal === 0 ? 0 : 99
  const tax = Math.round(subtotal * 0.18)
  const total = subtotal + shipping + tax
  return <><div className={`shop-drawer-scrim ${open ? 'is-open' : ''}`} onClick={onClose} /><aside className={`shop-cart-drawer ${open ? 'is-open' : ''}`} aria-hidden={!open} aria-label="Shopping cart">
    <header><div><span>Your bag</span><strong>{cart.length} {cart.length === 1 ? 'item' : 'items'}</strong></div><button type="button" onClick={onClose} aria-label="Close cart"><FaTimes /></button></header>
    <div className="shop-cart-items">{cart.length === 0 ? <div className="shop-cart-empty"><FaShoppingBag /><h2>Your bag is empty</h2><p>Find something thoughtfully made for you.</p><button type="button" className="shop-button shop-button-primary" onClick={onClose}>Continue shopping</button></div> : cart.map((item) => <article className="shop-cart-item" key={item.id}><img src={item.image_url} alt="" /><div><strong>{item.name}</strong><span>{money(item.price)}</span><div className="shop-quantity"><button type="button" onClick={() => onUpdate(item.id, item.quantity - 1)} disabled={item.quantity <= 1}><FaMinus /></button><b>{item.quantity}</b><button type="button" onClick={() => onUpdate(item.id, item.quantity + 1)} disabled={item.quantity >= Number(item.stock)}><FaPlus /></button></div></div><button type="button" onClick={() => onRemove(item.id)} aria-label={`Remove ${item.name}`}><FaTrash /></button></article>)}</div>
    {cart.length > 0 && <footer><label className="shop-coupon"><span>SHOP10</span><input placeholder="Promo code" aria-label="Promo code" /><button type="button">Apply</button></label><div className="shop-totals"><span>Subtotal <b>{money(subtotal)}</b></span><span>Shipping <b>{shipping ? money(shipping) : 'Free'}</b></span><span>Tax <b>{money(tax)}</b></span><strong>Total <b>{money(total)}</b></strong></div><p><FaShieldAlt /> Secure checkout · estimated delivery in 2–3 days</p><button type="button" className="shop-button shop-button-primary shop-checkout" onClick={() => onCheckout(total)}>Checkout <FaArrowRight /></button></footer>}
  </aside></>
}
