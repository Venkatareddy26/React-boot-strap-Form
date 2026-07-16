import { Form, InputGroup } from 'react-bootstrap'
import { FaSearch } from 'react-icons/fa'

export default function SearchBar({ value, onChange, placeholder = 'Search users...' }) {
  return (
    <InputGroup className="search-bar">
      <InputGroup.Text>
        <FaSearch />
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
