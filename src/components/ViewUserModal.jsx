import { Modal, Button } from 'react-bootstrap'

export default function ViewUserModal({ show, onHide, user }) {
  if (!user) return null

  return (
    <Modal show={show} onHide={onHide} centered>
      <Modal.Header closeButton>
        <Modal.Title>User Details</Modal.Title>
      </Modal.Header>
      <Modal.Body>
        <div className="user-details">
          <div className="detail-row">
            <strong>Name:</strong>
            <span>{user.name}</span>
          </div>
          <div className="detail-row">
            <strong>Mobile:</strong>
            <span>{user.mobile}</span>
          </div>
          <div className="detail-row">
            <strong>Age:</strong>
            <span>{user.age} years</span>
          </div>
          <div className="detail-row">
            <strong>Address:</strong>
            <span>{user.address}</span>
          </div>
        </div>
      </Modal.Body>
      <Modal.Footer>
        <Button variant="secondary" onClick={onHide}>
          Close
        </Button>
      </Modal.Footer>
    </Modal>
  )
}
