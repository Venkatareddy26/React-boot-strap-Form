import { Modal, Button } from 'react-bootstrap'

export default function DeleteModal({ show, onHide, onConfirm, userName }) {
  return (
    <Modal show={show} onHide={onHide} centered>
      <Modal.Header closeButton>
        <Modal.Title className="text-danger">
          <i className="bi bi-exclamation-triangle me-2"></i>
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
          <i className="bi bi-trash me-2"></i>
          Delete
        </Button>
      </Modal.Footer>
    </Modal>
  )
}
