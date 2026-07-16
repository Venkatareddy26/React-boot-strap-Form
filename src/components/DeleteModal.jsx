import { Modal, Button } from 'react-bootstrap'
import { FaExclamationTriangle, FaTrash } from 'react-icons/fa'

export default function DeleteModal({ show, onHide, onConfirm, userName }) {
  return (
    <Modal show={show} onHide={onHide} centered>
      <Modal.Header closeButton>
        <Modal.Title className="text-danger">
          <FaExclamationTriangle className="me-2" />
          Confirm Deletion
        </Modal.Title>
      </Modal.Header>
      <Modal.Body>
        <p className="mb-0">
          Are you sure you want to delete <strong>{userName}</strong>?
        </p>
        <p className="text-muted mt-2">This action cannot be undone.</p>
      </Modal.Body>
      <Modal.Footer>
        <Button variant="secondary" onClick={onHide}>
          Cancel
        </Button>
        <Button variant="danger" onClick={onConfirm}>
          <FaTrash className="me-2" />
          Delete
        </Button>
      </Modal.Footer>
    </Modal>
  )
}
