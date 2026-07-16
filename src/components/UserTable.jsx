import { Table, Pagination } from 'react-bootstrap'
import { FaUsers, FaSortUp, FaSortDown, FaSort } from 'react-icons/fa'
import UserRow from './UserRow'
import Loader from './Loader'
import EmptyState from './EmptyState'

export default function UserTable({
  users,
  onView,
  onEdit,
  onDelete,
  isLoading,
  sortBy,
  sortOrder,
  onSort,
  currentPage,
  usersPerPage,
  onPageChange
}) {
  if (isLoading) {
    return <Loader />
  }

  if (users.length === 0) {
    return <EmptyState />
  }

  // Calculate pagination
  const totalPages = Math.ceil(users.length / usersPerPage)
  const startIndex = (currentPage - 1) * usersPerPage
  const endIndex = Math.min(startIndex + usersPerPage, users.length)
  const currentUsers = users.slice(startIndex, endIndex)

  // Pagination items
  const paginationItems = []
  for (let number = 1; number <= totalPages; number++) {
    paginationItems.push(
      <Pagination.Item
        key={number}
        active={number === currentPage}
        onClick={() => onPageChange(number)}
      >
        {number}
      </Pagination.Item>
    )
  }

  const getSortIcon = (field) => {
    if (sortBy !== field) return <FaSort className="ms-1" />
    return sortOrder === 'asc' ? 
      <FaSortUp className="ms-1" /> :
      <FaSortDown className="ms-1" />
  }

  return (
    <div className="table-container">
      <div className="table-header">
        <h5 className="mb-0">
          <FaUsers className="me-2" />
          User List
        </h5>
        <div className="record-counter">
          Showing {startIndex + 1}-{endIndex} of {users.length} users
        </div>
      </div>

      <div className="table-responsive">
        <Table hover className="user-table">
          <thead>
            <tr>
              <th>Sl. No.</th>
              <th 
                onClick={() => onSort('name')} 
                className="sortable"
              >
                Name {getSortIcon('name')}
              </th>
              <th>Mobile</th>
              <th 
                onClick={() => onSort('age')} 
                className="sortable"
              >
                Age {getSortIcon('age')}
              </th>
              <th>Address</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            {currentUsers.map((user, index) => (
              <UserRow
                key={user.id}
                user={user}
                index={startIndex + index + 1}
                onView={onView}
                onEdit={onEdit}
                onDelete={onDelete}
              />
            ))}
          </tbody>
        </Table>
      </div>

      {totalPages > 1 && (
        <div className="pagination-wrapper">
          <Pagination>
            <Pagination.First 
              onClick={() => onPageChange(1)} 
              disabled={currentPage === 1}
            />
            <Pagination.Prev 
              onClick={() => onPageChange(currentPage - 1)} 
              disabled={currentPage === 1}
            />
            {paginationItems}
            <Pagination.Next 
              onClick={() => onPageChange(currentPage + 1)} 
              disabled={currentPage === totalPages}
            />
            <Pagination.Last 
              onClick={() => onPageChange(totalPages)} 
              disabled={currentPage === totalPages}
            />
          </Pagination>
        </div>
      )}
    </div>
  )
}
