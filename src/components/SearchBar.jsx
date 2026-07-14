import { Form, InputGroup } from 'react-bootstrap'

export default function SearchBar({ value, onChange, placeholder = 'Search users...' }) {
  return (
    <InputGroup className="search-bar">
      <InputGroup.Text>
        <i className="bi bi-search"></i>
      </InputGroup.Text>
      <Form.Control
        type="text"
        placeholder={placeholder}
        value={value}
        onChange={(e) => onChange(e.target.value)}
      />
    </InputGroup>
  )
}
