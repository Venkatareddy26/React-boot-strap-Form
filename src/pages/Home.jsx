import { useState, useEffect } from 'react'
import { Container, Toast, ToastContainer } from 'react-bootstrap'
import AppNavbar from '../components/AppNavbar'
import UserTable from '../components/UserTable'
import UserForm from '../components/UserForm'
import ViewUserModal from '../components/ViewUserModal'
import DeleteModal from '../components/DeleteModal'
import { userAPI } from '../services/api'

export default function Home() {
  // State management
  const [users, setUsers] = useState([])
  const [showModal, setShowModal] = useState(false)
  const [showViewModal, setShowViewModal] = useState(false)
  const [showDeleteModal, setShowDeleteModal] = useState(false)
  const [currentUser, setCurrentUser] = useState(null)
  const [editMode, setEditMode] = useState(false)
  const [searchTerm, setSearchTerm] = useState('')
  const [sortBy, setSortBy] = useState(null)
  const [sortOrder, setSortOrder] = useState('asc')
  const [currentPage, setCurrentPage] = useState(1)
  const [isLoading, setIsLoading] = useState(false)
  const [toast, setToast] = useState({
    show: false,
    message: '',
    variant: 'success'
  })

  const usersPerPage = 5

  // Fetch users on component mount
  useEffect(() => {
    fetchUsers()
  }, [])

  // Fetch users from API
  const fetchUsers = async () => {
    setIsLoading(true)
    try {
      const response = await userAPI.getAll()
      if (response.success) {
        // Convert id to string for consistency with existing code
        const usersWithStringId = response.data.map(user => ({
          ...user,
          id: user.id.toString()
        }))
        setUsers(usersWithStringId)
      } else {
        showToast(response.message || 'Failed to fetch users', 'danger')
      }
    } catch (error) {
      showToast(error.message || 'Error connecting to server', 'danger')
      console.error('Error fetching users:', error)
    } finally {
      setIsLoading(false)
    }
  }

  // Toast helper
  const showToast = (message, variant = 'success') => {
    setToast({ show: true, message, variant })
    setTimeout(() => setToast({ show: false, message: '', variant: 'success' }), 3000)
  }

  // Add user handler
  const handleAddUser = () => {
    setShowModal(true)
    setEditMode(false)
    setCurrentUser(null)
  }

  // Edit user handler
  const handleEditUser = (user) => {
    setCurrentUser(user)
    setEditMode(true)
    setShowModal(true)
  }

  // View user handler
  const handleViewUser = (user) => {
    setCurrentUser(user)
    setShowViewModal(true)
  }

  // Delete user handler
  const handleDeleteUser = (user) => {
    setCurrentUser(user)
    setShowDeleteModal(true)
  }

  // Form submit handler
  const handleFormSubmit = async (userData) => {
    setIsLoading(true)
    try {
      if (editMode) {
        // Update existing user
        const response = await userAPI.update(currentUser.id, userData)
        if (response.success) {
          // Update local state with the updated user
          const updatedUsers = users.map(u =>
            u.id === currentUser.id ? { ...response.data, id: response.data.id.toString() } : u
          )
          setUsers(updatedUsers)
          showToast('User updated successfully!', 'success')
        } else {
          showToast(response.message || 'Failed to update user', 'danger')
        }
      } else {
        // Add new user
        const response = await userAPI.create(userData)
        if (response.success) {
          // Add new user to local state
          const newUser = { ...response.data, id: response.data.id.toString() }
          setUsers([newUser, ...users])
          showToast('User added successfully!', 'success')
        } else {
          showToast(response.message || 'Failed to add user', 'danger')
        }
      }

      setShowModal(false)
      setEditMode(false)
      setCurrentUser(null)
    } catch (error) {
      showToast(error.message || 'Error processing request', 'danger')
      console.error('Error submitting form:', error)
    } finally {
      setIsLoading(false)
    }
  }

  // Confirm delete handler
  const handleConfirmDelete = async () => {
    setIsLoading(true)
    try {
      const response = await userAPI.delete(currentUser.id)
      if (response.success) {
        const updatedUsers = users.filter(u => u.id !== currentUser.id)
        setUsers(updatedUsers)
        showToast('User deleted successfully!', 'danger')

        // Adjust pagination if current page becomes empty
        const totalPages = Math.ceil(updatedUsers.length / usersPerPage)
        if (currentPage > totalPages && totalPages > 0) {
          setCurrentPage(totalPages)
        }
      } else {
        showToast(response.message || 'Failed to delete user', 'danger')
      }
    } catch (error) {
      showToast(error.message || 'Error deleting user', 'danger')
      console.error('Error deleting user:', error)
    } finally {
      setIsLoading(false)
      setShowDeleteModal(false)
      setCurrentUser(null)
    }
  }

  // Search handler
  const handleSearch = (term) => {
    setSearchTerm(term)
    setCurrentPage(1) // Reset to first page
  }

  // Sort handler
  const handleSort = (field) => {
    if (sortBy === field) {
      // Toggle sort order
      setSortOrder(sortOrder === 'asc' ? 'desc' : 'asc')
    } else {
      // New field, default to ascending
      setSortBy(field)
      setSortOrder('asc')
    }
    setCurrentPage(1) // Reset to first page
  }

  // Filter users by search term
  const getFilteredUsers = () => {
    if (!searchTerm.trim()) return users

    const lowerSearch = searchTerm.toLowerCase()
    return users.filter(user =>
      user.name.toLowerCase().includes(lowerSearch) ||
      user.mobile.includes(lowerSearch) ||
      user.address.toLowerCase().includes(lowerSearch)
    )
  }

  // Sort users
  const getSortedUsers = (usersToSort) => {
    if (!sortBy) return usersToSort

    const sorted = [...usersToSort]
    
    if (sortBy === 'name') {
      sorted.sort((a, b) => {
        const comparison = a.name.localeCompare(b.name)
        return sortOrder === 'asc' ? comparison : -comparison
      })
    } else if (sortBy === 'age') {
      sorted.sort((a, b) => {
        const comparison = a.age - b.age
        return sortOrder === 'asc' ? comparison : -comparison
      })
    }

    return sorted
  }

  // Get final processed users (filtered and sorted)
  const processedUsers = getSortedUsers(getFilteredUsers())

  return (
    <>
      <AppNavbar
        onAddUser={handleAddUser}
        onSearch={handleSearch}
        searchTerm={searchTerm}
      />

      <Container fluid className="main-container">
        <div className="dashboard-card">
          <UserTable
            users={processedUsers}
            onView={handleViewUser}
            onEdit={handleEditUser}
            onDelete={handleDeleteUser}
            isLoading={isLoading}
            sortBy={sortBy}
            sortOrder={sortOrder}
            onSort={handleSort}
            currentPage={currentPage}
            usersPerPage={usersPerPage}
            onPageChange={setCurrentPage}
          />
        </div>
      </Container>

      <UserForm
        show={showModal}
        onHide={() => {
          setShowModal(false)
          setEditMode(false)
          setCurrentUser(null)
        }}
        onSubmit={handleFormSubmit}
        editMode={editMode}
        currentUser={currentUser}
      />

      <ViewUserModal
        show={showViewModal}
        onHide={() => {
          setShowViewModal(false)
          setCurrentUser(null)
        }}
        user={currentUser}
      />

      <DeleteModal
        show={showDeleteModal}
        onHide={() => {
          setShowDeleteModal(false)
          setCurrentUser(null)
        }}
        onConfirm={handleConfirmDelete}
        userName={currentUser?.name || ''}
      />

      <ToastContainer position="top-end" className="p-3">
        <Toast
          show={toast.show}
          onClose={() => setToast({ ...toast, show: false })}
          bg={toast.variant}
          autohide
          delay={3000}
        >
          <Toast.Header>
            <strong className="me-auto">
              {toast.variant === 'success' ? '✓ Success' : '⚠ Notice'}
            </strong>
          </Toast.Header>
          <Toast.Body className="text-white">{toast.message}</Toast.Body>
        </Toast>
      </ToastContainer>
    </>
  )
}
