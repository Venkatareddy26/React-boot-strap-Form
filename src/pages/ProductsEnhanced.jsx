import Storefront from './Storefront'

// Compatibility entry point for code that previously imported this page.
export default function ProductsEnhanced() {
  return <Storefront onNavigate={(path) => window.history.pushState(null, '', path)} onAdmin={() => {}} />
}
