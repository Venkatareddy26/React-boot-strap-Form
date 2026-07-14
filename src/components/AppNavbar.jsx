import { Navbar, Container, Button } from 'react-bootstrap'
import SearchBar from './SearchBar'

export default function AppNavbar({ onAddUser, onSearch, searchTerm }) {
  return (
    <Navbar className="app-navbar" expand="lg">
      <Container fluid>
        <Navbar.Brand href="#" className="d-flex align-items-center">
          <i className="bi bi-person-badge-fill me-2 brand-icon"></i>
          <span className="brand-text">React-bootstrap Form</span>
        </Navbar.Brand>
        
        <div className="d-flex align-items-center gap-3 flex-grow-1 justify-content-end">
          <div className="search-wrapper">
            <SearchBar 
              value={searchTerm} 
              onChange={onSearch} 
              placeholder="Search by name, mobile, or address..." 
            />
          </div>
          <Button 
            variant="primary" 
            onClick={onAddUser}
            className="add-user-btn"
          >
            <i className="bi bi-plus-circle me-2"></i>
            Add User
          </Button>
        </div>
      </Container>
    </Navbar>
  )
}
