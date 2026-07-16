import { create } from 'zustand'
import { persist } from 'zustand/middleware'

const clampQuantity = (quantity, stock) => Math.max(1, Math.min(Number(quantity) || 1, Number(stock) || 1))

const useCommerceStore = create(
  persist(
    (set) => ({
      cart: [],
      wishlist: [],
      recentlyViewed: [],
      recentSearches: [],
      addToCart: (product, quantity = 1) => set((state) => {
        if (Number(product.stock) < 1) return state
        const existing = state.cart.find((item) => item.id === product.id)
        if (!existing) {
          return { cart: [...state.cart, { ...product, quantity: clampQuantity(quantity, product.stock) }] }
        }
        return {
          cart: state.cart.map((item) => item.id === product.id
            ? { ...item, quantity: clampQuantity(item.quantity + quantity, product.stock) }
            : item),
        }
      }),
      updateCartQuantity: (id, quantity) => set((state) => ({
        cart: state.cart.map((item) => item.id === id
          ? { ...item, quantity: clampQuantity(quantity, item.stock) }
          : item),
      })),
      removeFromCart: (id) => set((state) => ({ cart: state.cart.filter((item) => item.id !== id) })),
      toggleWishlist: (product) => set((state) => ({
        wishlist: state.wishlist.some((item) => item.id === product.id)
          ? state.wishlist.filter((item) => item.id !== product.id)
          : [{ ...product }, ...state.wishlist],
      })),
      addRecentlyViewed: (product) => set((state) => ({
        recentlyViewed: [product, ...state.recentlyViewed.filter((item) => item.id !== product.id)].slice(0, 8),
      })),
      addRecentSearch: (term) => set((state) => {
        const search = term.trim()
        if (!search) return state
        return { recentSearches: [search, ...state.recentSearches.filter((item) => item.toLowerCase() !== search.toLowerCase())].slice(0, 5) }
      }),
      clearCart: () => set({ cart: [] }),
    }),
    { name: 'shopmart-commerce-v1', partialize: (state) => ({ cart: state.cart, wishlist: state.wishlist, recentlyViewed: state.recentlyViewed, recentSearches: state.recentSearches }) },
  ),
)

export default useCommerceStore
