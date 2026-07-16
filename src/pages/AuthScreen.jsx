import { useEffect, useState } from 'react'
import { FaArrowLeft, FaCheckCircle, FaEye, FaEyeSlash, FaLock, FaShieldAlt, FaUserCircle } from 'react-icons/fa'
import { authAPI } from '../services/api'
import { useAuth } from '../auth/AuthContext'

const passwordHint = 'At least 12 characters with uppercase, lowercase, a number, and a symbol.'

function PasswordInput({ value, onChange, name = 'password', label = 'Password', autoComplete = 'current-password' }) {
  const [visible, setVisible] = useState(false)
  return <label className="auth-field"><span>{label}</span><div className="auth-password"><input name={name} type={visible ? 'text' : 'password'} value={value} onChange={(event) => onChange(event.target.value)} autoComplete={autoComplete} required /><button type="button" onClick={() => setVisible((current) => !current)} aria-label={visible ? 'Hide password' : 'Show password'}>{visible ? <FaEyeSlash /> : <FaEye />}</button></div></label>
}

export default function AuthScreen({ mode, token, notice, onNavigate }) {
  const { login } = useAuth()
  const [form, setForm] = useState({ name: '', username: '', email: '', mobile: '', identity: '', password: '', passwordConfirmation: '', rememberMe: false })
  const [status, setStatus] = useState({ type: notice ? 'success' : '', message: notice || '' })
  const [busy, setBusy] = useState(false)

  useEffect(() => { setStatus({ type: notice ? 'success' : '', message: notice || '' }) }, [notice, mode])
  const update = (key, value) => setForm((current) => ({ ...current, [key]: value }))
  const fail = (error) => setStatus({ type: 'error', message: error.message || 'Something went wrong. Please try again.' })

  const submit = async (event) => {
    event.preventDefault()
    setBusy(true)
    setStatus({ type: '', message: '' })
    try {
      if (mode === 'login') {
        await login({ identity: form.identity, password: form.password, rememberMe: form.rememberMe })
        onNavigate('/')
      } else if (mode === 'signup') {
        const result = await authAPI.register(form)
        setStatus({ type: 'success', message: result.message })
      } else if (mode === 'forgot') {
        const result = await authAPI.forgotPassword(form.identity)
        setStatus({ type: 'success', message: result.message })
      } else if (mode === 'reset') {
        const result = await authAPI.resetPassword({ token, password: form.password, passwordConfirmation: form.passwordConfirmation })
        onNavigate('/login', { notice: result.message })
      } else if (mode === 'verify') {
        const result = await authAPI.verifyEmail(token)
        onNavigate('/login', { notice: result.message })
      }
    } catch (error) { fail(error) } finally { setBusy(false) }
  }

  const labels = {
    login: ['Welcome back', 'Sign in to continue to your ShopMart account.'],
    signup: ['Create your account', 'Join ShopMart for considered shopping, on every device.'],
    forgot: ['Reset your password', 'Enter your account email, username, or mobile number.'],
    reset: ['Choose a new password', 'Use a strong password you do not reuse elsewhere.'],
    verify: ['Verify your email', 'Activate your new ShopMart account securely.'],
  }
  const [title, subtitle] = labels[mode] || labels.login

  return <main className="auth-page">
    <section className="auth-aside"><button type="button" className="auth-brand" onClick={() => onNavigate('/')}><b>SM</b> ShopMart</button><div><span className="auth-kicker">Secure shopping, simply</span><h1>Your account,<br /><em>protected by design.</em></h1><p>Short-lived sign-in tokens, verified devices, and controls that keep your account in your hands.</p></div><div className="auth-points"><span><FaShieldAlt /> Secure session controls</span><span><FaCheckCircle /> Device &amp; sign-in history</span></div></section>
    <section className="auth-panel"><div className="auth-card"><button type="button" className="auth-back" onClick={() => onNavigate('/')}><FaArrowLeft /> Back to shop</button><div className="auth-card-heading"><span className="auth-mobile-mark">SM</span><h2>{title}</h2><p>{subtitle}</p></div>{status.message && <div className={`auth-alert ${status.type}`} role="status">{status.type === 'success' && <FaCheckCircle />}{status.message}</div>}
      <form onSubmit={submit} className="auth-form">
        {mode === 'signup' && <><label className="auth-field"><span>Full name</span><input value={form.name} onChange={(event) => update('name', event.target.value)} autoComplete="name" minLength="2" maxLength="100" required /></label><label className="auth-field"><span>Username</span><input value={form.username} onChange={(event) => update('username', event.target.value)} autoComplete="username" pattern="[A-Za-z0-9._-]{3,50}" title="3–50 letters, numbers, dots, underscores, or hyphens" required /></label><label className="auth-field"><span>Email address</span><input type="email" value={form.email} onChange={(event) => update('email', event.target.value)} autoComplete="email" required /></label><label className="auth-field"><span>Mobile number <small>Optional</small></span><input type="tel" value={form.mobile} onChange={(event) => update('mobile', event.target.value)} autoComplete="tel" placeholder="+91 9876543210" /></label></>}
        {(mode === 'login' || mode === 'forgot') && <label className="auth-field"><span>{mode === 'login' ? 'Email, username, or mobile number' : 'Account email, username, or mobile'}</span><input value={form.identity} onChange={(event) => update('identity', event.target.value)} autoComplete="username" required /></label>}
        {(mode === 'login' || mode === 'signup' || mode === 'reset') && <PasswordInput value={form.password} onChange={(value) => update('password', value)} autoComplete={mode === 'login' ? 'current-password' : 'new-password'} />}
        {(mode === 'signup' || mode === 'reset') && <><PasswordInput label="Confirm password" name="passwordConfirmation" value={form.passwordConfirmation} onChange={(value) => update('passwordConfirmation', value)} autoComplete="new-password" /><small className="auth-hint">{passwordHint}</small></>}
        {mode === 'login' && <div className="auth-options"><label><input type="checkbox" checked={form.rememberMe} onChange={(event) => update('rememberMe', event.target.checked)} /> Remember me for 30 days</label><button type="button" onClick={() => onNavigate('/forgot-password')}>Forgot password?</button></div>}
        {mode !== 'verify' ? <button className="auth-submit" type="submit" disabled={busy}>{busy ? 'Please wait…' : mode === 'login' ? 'Sign in securely' : mode === 'signup' ? 'Create account' : mode === 'forgot' ? 'Send reset link' : 'Reset password'} <FaLock /></button> : <button className="auth-submit" type="submit" disabled={busy || !token}>{busy ? 'Verifying…' : 'Verify email'} <FaCheckCircle /></button>}
      </form>
      {mode === 'login' && <p className="auth-switch">New to ShopMart? <button type="button" onClick={() => onNavigate('/signup')}>Create an account</button></p>}
      {mode === 'signup' && <p className="auth-switch">Already have an account? <button type="button" onClick={() => onNavigate('/login')}>Sign in</button></p>}
      {mode === 'forgot' && <p className="auth-switch"><button type="button" onClick={() => onNavigate('/login')}>Return to sign in</button></p>}
      {mode === 'verify' && !token && <p className="auth-switch">This verification link is incomplete. Request a new link from support.</p>}
      <div className="auth-security-note"><FaUserCircle /> We never store your sign-in token in browser storage.</div>
    </div></section>
  </main>
}
