import { useEffect, useState } from 'react'
import { FaHistory, FaLaptop, FaLock, FaShieldAlt, FaSignOutAlt } from 'react-icons/fa'
import { authAPI } from '../services/api'
import { useAuth } from '../auth/AuthContext'

const dateTime = (value) => value ? new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(`${value.replace(' ', 'T')}Z`)) : '—'

export default function Account({ onNavigate }) {
  const { user, logout } = useAuth()
  const [data, setData] = useState({ sessions: [], loginHistory: [], currentSessionId: '' })
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)

  const load = () => {
    setLoading(true)
    authAPI.sessions().then((response) => setData(response.data)).catch((cause) => setError(cause.message)).finally(() => setLoading(false))
  }
  useEffect(() => { load() }, [])
  const revoke = async (sessionId) => { try { await authAPI.revokeSession(sessionId); load() } catch (cause) { setError(cause.message) } }
  const signOut = async (scope) => { await logout(scope); onNavigate('/login', { notice: scope === 'all' ? 'You have been signed out on all devices.' : 'You have been signed out.' }) }

  return <main className="account-page"><header className="account-header"><button type="button" className="shop-wordmark" onClick={() => onNavigate('/')}><span>SM</span> ShopMart</button><button type="button" className="account-shop-link" onClick={() => onNavigate('/')}>Continue shopping</button></header><div className="account-content"><section className="account-hero"><div><p className="shop-eyebrow">Account security</p><h1>Hello, {user?.name?.split(' ')[0] || 'there'}.</h1><p>Review where you are signed in and remove any session you do not recognize.</p></div><div className="account-identity"><FaShieldAlt /><div><b>{user?.email}</b><small>{user?.roles?.join(' · ')}</small></div></div></section>{error && <p className="account-error" role="alert">{error}</p>}
    <section className="account-grid"><article className="account-card account-sessions"><div className="account-card-title"><div><FaLaptop /><span><b>Active sessions</b><small>Recognized devices with access to your account</small></span></div><button type="button" onClick={() => signOut('all')}><FaSignOutAlt /> Sign out everywhere</button></div>{loading ? <p className="account-empty">Loading secure session data…</p> : data.sessions.length ? <div className="account-list">{data.sessions.map((session) => <div className="account-row" key={session.id}><div><b>{session.device} · {session.browser}{session.id === data.currentSessionId && <em> This device</em>}</b><span>{session.ip_address} · Last active {dateTime(session.last_activity_at)}</span></div>{session.revoked_at ? <small className="account-muted">Signed out</small> : <button type="button" onClick={() => revoke(session.id)} disabled={session.id === data.currentSessionId}>Sign out</button>}</div>)}</div> : <p className="account-empty">No sessions found.</p>}</article>
      <article className="account-card"><div className="account-card-title"><div><FaHistory /><span><b>Recent sign-ins</b><small>Helps you spot unusual account activity</small></span></div></div>{loading ? <p className="account-empty">Loading history…</p> : data.loginHistory.length ? <div className="account-list">{data.loginHistory.map((entry, index) => <div className="account-row" key={`${entry.created_at}-${index}`}><div><b>{entry.successful ? 'Successful sign-in' : 'Blocked sign-in'} {!entry.successful && <em className="danger">{entry.failure_reason}</em>}</b><span>{entry.device} · {entry.browser} · {entry.ip_address}</span></div><small>{dateTime(entry.created_at)}</small></div>)}</div> : <p className="account-empty">No sign-in history yet.</p>}</article></section>
    <section className="account-card account-password"><div><FaLock /><span><b>Password &amp; recovery</b><small>Password changes end every active session for your protection.</small></span></div><button type="button" onClick={() => onNavigate('/forgot-password')}>Reset password</button></section>
  </div></main>
}
