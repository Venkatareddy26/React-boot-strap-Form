import { Button } from 'react-bootstrap'
import { FaEye, FaEdit, FaTrash } from 'react-icons/fa'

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
            style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', minWidth: '32px', padding: '0.375rem 0.5rem' }}
          >
            <FaEye style={{ fontSize: '14px' }} />
          </Button>
          <Button 
            variant="warning" 
            size="sm" 
            onClick={() => onEdit(user)}
            className="me-2"
            style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', minWidth: '32px', padding: '0.375rem 0.5rem' }}
          >
            <FaEdit style={{ fontSize: '14px' }} />
          </Button>
          <Button 
            variant="danger" 
            size="sm" 
            onClick={() => onDelete(user)}
            style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', minWidth: '32px', padding: '0.375rem 0.5rem' }}
          >
            <FaTrash style={{ fontSize: '14px' }} />
          </Button>
        </div>
      </td>
    </tr>
  )
}
