import { create } from 'zustand'
import { devtools, persist } from 'zustand/middleware'

// Main store combining all slices
const useStore = create(
  devtools(
    persist(
      (set, get) => ({
        // Users State
        users: [],
        usersLoading: false,
        setUsers: (users) => set({ users }),
        addUser: (user) => set((state) => ({ users: [user, ...state.users] })),
        updateUser: (id, updatedUser) =>
          set((state) => ({
            users: state.users.map((u) => (u.id === id ? { ...u, ...updatedUser } : u)),
          })),
        deleteUser: (id) => set((state) => ({ users: state.users.filter((u) => u.id !== id) })),
        setUsersLoading: (loading) => set({ usersLoading: loading }),

        // Categories State
        categories: [],
        categoriesLoading: false,
        selectedCategory: null,
        setCategories: (categories) => set({ categories }),
        addCategory: (category) => set((state) => ({ categories: [category, ...state.categories] })),
        updateCategory: (id, updatedCategory) =>
          set((state) => ({
            categories: state.categories.map((c) =>
              c.id === id ? { ...c, ...updatedCategory } : c
            ),
          })),
        deleteCategory: (id) => set((state) => ({ categories: state.categories.filter((c) => c.id !== id) })),
        setCategoriesLoading: (loading) => set({ categoriesLoading: loading }),
        setSelectedCategory: (category) => set({ selectedCategory: category }),

        // Products State
        products: [],
        productsLoading: false,
        filteredProducts: [],
        setProducts: (products) => set({ products, filteredProducts: products }),
        addProduct: (product) =>
          set((state) => ({
            products: [product, ...state.products],
            filteredProducts: [product, ...state.filteredProducts],
          })),
        updateProduct: (id, updatedProduct) =>
          set((state) => ({
            products: state.products.map((p) => (p.id === id ? { ...p, ...updatedProduct } : p)),
            filteredProducts: state.filteredProducts.map((p) =>
              p.id === id ? { ...p, ...updatedProduct } : p
            ),
          })),
        deleteProduct: (id) =>
          set((state) => ({
            products: state.products.filter((p) => p.id !== id),
            filteredProducts: state.filteredProducts.filter((p) => p.id !== id),
          })),
        setProductsLoading: (loading) => set({ productsLoading: loading }),
        filterProductsByCategory: (categoryId) =>
          set((state) => ({
            filteredProducts: categoryId
              ? state.products.filter((p) => p.category_id === parseInt(categoryId))
              : state.products,
            selectedCategory: categoryId,
          })),

        // UI State
        toast: { show: false, message: '', variant: 'success' },
        showToast: (message, variant = 'success') =>
          set({ toast: { show: true, message, variant } }),
        hideToast: () => set({ toast: { show: false, message: '', variant: 'success' } }),

        // Search & Filter State
        searchTerm: '',
        setSearchTerm: (term) => set({ searchTerm: term }),

        // Reset functions
        resetUsers: () => set({ users: [], usersLoading: false }),
        resetCategories: () => set({ categories: [], categoriesLoading: false, selectedCategory: null }),
        resetProducts: () => set({ products: [], productsLoading: false, filteredProducts: [] }),
        resetAll: () =>
          set({
            users: [],
            categories: [],
            products: [],
            filteredProducts: [],
            selectedCategory: null,
            searchTerm: '',
            usersLoading: false,
            categoriesLoading: false,
            productsLoading: false,
          }),
      }),
      {
        name: 'app-storage', // unique name for localStorage key
        partialize: (state) => ({
          // Only persist these fields
          users: state.users,
          categories: state.categories,
          products: state.products,
        }),
      }
    )
  )
)

export default useStore
