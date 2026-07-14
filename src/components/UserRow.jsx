import { Button } from 'react-bootstrap'

export default function UserRow({ user, index, onView, onEdit, onDelete }) {
  return (
    <tr className="user-row">
      <td>{index}</td>
      <td>{user.name}</td>
      <td>{user.mobile}</td>
      <td>{user.age}</td>
      <td>{user.address}</td>
      <td>
        <div className="action-buttons">
          <Button 
            variant="info" 
            size="sm" 
            onClick={() => onView(user)}
            className="me-2"
          >
            <i className="bi bi-eye"></i>
          </Button>
          <Button 
            variant="warning" 
            size="sm" 
            onClick={() => onEdit(user)}
            className="me-2"
          >
            <i className="bi bi-pencil"></i>
          </Button>
          <Button 
            variant="danger" 
            size="sm" 
            onClick={() => onDelete(user)}
          >
            <i className="bi bi-trash"></i>
          </Button>
        </div>
      </td>
    </tr>
  )
}
