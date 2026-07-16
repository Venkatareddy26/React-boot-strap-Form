import { useEffect, useState } from 'react'
import { FaMoon, FaSun } from 'react-icons/fa'
import Home from './pages/Home'
import Storefront from './pages/Storefront'
import AuthScreen from './pages/AuthScreen'
import Account from './pages/Account'
import { AuthProvider, useAuth } from './auth/AuthContext'

const getRoute = () => ({ path: window.location.pathname, state: window.history.state })

function AppContent() {
  const [route, setRoute] = useState(getRoute)
  const [theme, setTheme] = useState(() => localStorage.getItem('shopmart-theme') || 'light')
  const auth = useAuth()

  useEffect(() => {
    const onPopState = () => setRoute(getRoute())
    window.addEventListener('popstate', onPopState)
    return () => window.removeEventListener('popstate', onPopState)
  }, [])

  useEffect(() => {
    document.documentElement.setAttribute('data-theme', theme)
    localStorage.setItem('shopmart-theme', theme)
  }, [theme])

  const navigate = (path, state = null) => {
    window.history.pushState(state, '', path)
    setRoute({ path, state })
  }
  const authMode = { '/login': 'login', '/signup': 'signup', '/forgot-password': 'forgot', '/reset-password': 'reset', '/verify-email': 'verify' }[route.path]
  const token = new URLSearchParams(window.location.search).get('token') || ''
  const navigateToLogin = () => navigate('/login', { returnTo: route.path })

  if (!auth.ready) return <div className="auth-loading" role="status"><span>SM</span><p>Securing your session…</p></div>
  if (authMode) return <AuthScreen mode={authMode} token={token} notice={route.state?.notice} onNavigate={navigate} />
  if (route.path === '/account') {
    if (!auth.isAuthenticated) return <AuthScreen mode="login" notice="Sign in to view your account security." onNavigate={navigate} />
    return <Account onNavigate={navigate} />
  }
  if (route.path === '/admin') {
    if (!auth.hasRole('Super Admin', 'Admin')) return <AccessDenied onLogin={navigateToLogin} onShop={() => navigate('/')} signedIn={auth.isAuthenticated} />
    return <><div className="shop-admin-bar"><button type="button" onClick={() => navigate('/')}>← Back to ShopMart</button><span>Customer management</span></div><Home /></>
  }

  const productMatch = route.path.match(/^\/product\/([^/]+)$/)
  return <>
    <button type="button" className="shop-theme-float" onClick={() => setTheme((value) => value === 'light' ? 'dark' : 'light')} aria-label="Toggle colour theme">{theme === 'light' ? <FaMoon /> : <FaSun />}</button>
    <Storefront productId={productMatch?.[1]} routeState={route.state} onNavigate={navigate} onAdmin={() => navigate('/admin')} auth={auth} onLogin={navigateToLogin} onAccount={() => navigate('/account')} onLogout={() => auth.logout().then(() => navigate('/login', { notice: 'You have been signed out.' }))} />
  </>
}

function AccessDenied({ onLogin, onShop, signedIn }) {
  return <main className="access-denied"><span>SM</span><h1>{signedIn ? 'This area is restricted.' : 'Sign in to access admin.'}</h1><p>{signedIn ? 'Your account does not have an administrator role.' : 'Administrator access is available only to authorised ShopMart staff.'}</p><div><button type="button" onClick={onShop}>Return to shop</button>{!signedIn && <button type="button" className="primary" onClick={onLogin}>Sign in</button>}</div></main>
}

export default function App() {
  return <AuthProvider><AppContent /></AuthProvider>
}
