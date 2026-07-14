import { Spinner } from 'react-bootstrap'

export default function Loader({ message = 'Loading...' }) {
  return (
    <div className="text-center py-5">
      <Spinner animation="border" role="status" variant="primary">
        <span className="visually-hidden">Loading...</span>
      </Spinner>
      {message && <p className="mt-3 text-muted">{message}</p>}
    </div>
  )
}
