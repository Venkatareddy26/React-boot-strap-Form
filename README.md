# Entro Labs User Management

A React user-management dashboard built for the Entro Labs assessment. It lets users create, search, sort, view, edit, and delete contact records through a React Bootstrap interface.

## Technology

| Layer | Technology |
| --- | --- |
| Frontend framework | React 19 with Vite |
| Component library | React Bootstrap and Bootstrap 5 |
| Icons | Bootstrap Icons |
| Styling | Bootstrap utilities plus `src/styles.css` |
| Current data store | React component state (`useState`) |
| Backend | Not included in this repository |

## Run the project

```powershell
npm install
npm run dev
```

Open the URL printed by Vite, normally `http://localhost:5173`.

Create a production build with:

```powershell
npm run build
```

## Frontend

### Application structure

| File | Responsibility |
| --- | --- |
| `src/main.jsx` | Mounts React and loads Bootstrap, Bootstrap Icons, and custom CSS. |
| `src/App.jsx` | Renders the application page. |
| `src/pages/Home.jsx` | Holds user data and controls all CRUD actions, modals, search, sorting, pagination, and toasts. |
| `src/components/AppNavbar.jsx` | Displays the product header, search input, and Add User button. |
| `src/components/SearchBar.jsx` | Controlled search input passed data and callbacks through props. |
| `src/components/UserForm.jsx` | Add/Edit React Bootstrap modal and field validation. |
| `src/components/UserTable.jsx` | Responsive user table, sortable headers, pagination, loader, and empty state. |
| `src/components/UserRow.jsx` | A single table row with View, Edit, and Delete actions. |
| `src/components/ViewUserModal.jsx` | Read-only details modal. |
| `src/components/DeleteModal.jsx` | Delete-confirmation modal. |
| `src/styles.css` | Custom dashboard layout and visual styling. |

### React state and props

`Home.jsx` owns the app state. It stores the user list, the selected user, edit mode, modal visibility, search term, sorting state, pagination state, loading state, and toast message.

Data flows down through props. For example, `Home` provides `onAddUser` to the navbar, `onSubmit` to the form, and `onView`, `onEdit`, and `onDelete` to the user table. Child components call these callbacks, and `Home` updates state immutably before React re-renders the table.

### User fields and validation

| Field | Validation |
| --- | --- |
| Name | Required; 3 to 100 characters. |
| Phone number | Required; must include a country code in international format, such as `+91 9876543210`. Spaces, brackets, and hyphens are accepted while typing and removed when saving. |
| Age | Required whole number from 18 to 150. |
| Address | Required; 10 to 500 characters. |

Field-level validation messages use React Bootstrap's invalid-feedback components. The same form is used for both Add User and Edit User; edit mode pre-fills it with the selected record.

### Features

- Add a user from the navbar.
- View a record in a details modal.
- Edit a record with pre-filled values.
- Confirm before deleting a record.
- Search by name, phone number, or address.
- Sort by name or age.
- Paginate records in groups of five.
- Show success or deletion feedback with toast messages.

## Backend

There is currently no backend service, database, authentication, or API in this project. User records are kept only in React state, so refreshing the browser clears them. This keeps the assessment focused on React state management and component communication.

### Recommended backend design

For production, add a REST API and persist user records in a database. A Node.js and Express backend with PostgreSQL or MongoDB would work well.

#### User model

```json
{
  "id": "uuid",
  "name": "Priya Sharma",
  "mobile": "+919876543210",
  "age": 28,
  "address": "123 Main Street, Bengaluru, Karnataka 560001",
  "createdAt": "2026-07-14T10:30:00.000Z",
  "updatedAt": "2026-07-14T10:30:00.000Z"
}
```

#### Suggested API

| Method | Endpoint | Purpose |
| --- | --- | --- |
| `GET` | `/api/users` | Get users, with optional search, sort, and pagination query parameters. |
| `POST` | `/api/users` | Create a user after server-side validation. |
| `GET` | `/api/users/:id` | Get one user. |
| `PUT` | `/api/users/:id` | Update one user after server-side validation. |
| `DELETE` | `/api/users/:id` | Delete one user. |

The backend must repeat all frontend validation rules. It should use a database constraint for unique IDs and, if required by the business, a unique phone-number constraint. It should also return clear validation errors using status `400`, return `404` for an unknown user, and protect user data with authentication and authorization before deployment.

### Connecting the frontend to a backend

Replace the local `useState` CRUD operations in `src/pages/Home.jsx` with API calls. Load users with `GET /api/users`, create with `POST`, update with `PUT`, and delete with `DELETE`. Keep the existing React state for UI controls and update it after a successful API response. Store the API base URL in a Vite environment variable such as `VITE_API_URL`.
