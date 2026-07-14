export default function EmptyState({ message = 'No users found', icon = 'people' }) {
  return (
    <div className="text-center py-5">
      <i className={`bi bi-${icon} empty-icon`}></i>
      <h4 className="mt-3 text-muted">{message}</h4>
      <p className="text-muted">Get started by adding your first user!</p>
    </div>
  )
}
