import { FaUserFriends } from 'react-icons/fa'

export default function EmptyState({ message = 'No users found' }) {
  return (
    <div className="text-center py-5">
      <FaUserFriends className="empty-icon" style={{ fontSize: '4rem', color: '#dee2e6' }} />
      <h4 className="mt-3 text-muted">{message}</h4>
      <p className="text-muted">Get started by adding your first user!</p>
    </div>
  )
}
