# User Management System

Full-stack CRUD application with React frontend and PHP MySQL backend.

## 📋 Table of Contents
- [Quick Start](#quick-start)
- [Features](#features)
- [System Architecture](#system-architecture)
- [Technologies Used](#technologies-used)
- [Data Flow](#data-flow)
- [Component Structure](#component-structure)
- [API Endpoints](#api-endpoints)
- [Database Schema](#database-schema)
- [Security Features](#security-features)

## 🚀 Quick Start

### 1. Start XAMPP
- Start **Apache** and **MySQL** services in XAMPP Control Panel

### 2. Setup Database
- Open phpMyAdmin: http://localhost/phpmyadmin
- Import `backend/database/schema.sql`
- Or run `check-database.bat` to verify setup

### 3. Copy Backend to XAMPP
```bash
# Copy backend folder to XAMPP htdocs:
C:\xampp\htdocs\react-bootstrap-form-backend\
```

### 4. Start React App
```bash
npm install
npm run dev
```

Visit: **http://localhost:5173**

## ✨ Features

- ✅ **CRUD Operations**: Create, Read, Update, Delete users
- ✅ **Database Persistence**: MySQL backend with data persistence
- ✅ **Search**: Real-time search across name, mobile, and address
- ✅ **Sort**: Sort by name (alphabetical) or age (numerical)
- ✅ **Pagination**: 5 users per page with navigation
- ✅ **Form Validation**: Client & server-side validation
- ✅ **Responsive Design**: Mobile-friendly Bootstrap layout
- ✅ **Toast Notifications**: Success/error messages
- ✅ **Modal Dialogs**: View, Edit, Delete confirmations

## 🏗️ System Architecture

```
┌──────────────────────────────────────────────────────┐
│              USER BROWSER                             │
│          http://localhost:5173                        │
└──────────────────┬────────────────────────────────────┘
                   │
                   ↓
┌──────────────────────────────────────────────────────┐
│          FRONTEND (React + Vite)                      │
│  ┌───────────────────────────────────────────────┐  │
│  │  Components (JSX)                              │  │
│  │  • Home.jsx - State Management                │  │
│  │  • UserTable.jsx - Data Display               │  │
│  │  • UserForm.jsx - Add/Edit Modal              │  │
│  │  • UserRow.jsx - Table Rows                   │  │
│  └───────────────────────────────────────────────┘  │
│                   ↓                                   │
│  ┌───────────────────────────────────────────────┐  │
│  │  API Service (axios)                           │  │
│  │  • src/services/api.js                        │  │
│  │  • HTTP Client + Error Handling               │  │
│  └───────────────────────────────────────────────┘  │
└──────────────────┬────────────────────────────────────┘
                   │ HTTP Requests (JSON)
                   ↓
┌──────────────────────────────────────────────────────┐
│       BACKEND (PHP REST API + MySQL)                  │
│  ┌───────────────────────────────────────────────┐  │
│  │  REST API (backend/api/users.php)             │  │
│  │  • GET - Fetch all users                      │  │
│  │  • POST - Create user                         │  │
│  │  • PUT - Update user                          │  │
│  │  • DELETE - Remove user                       │  │
│  └───────────────────────────────────────────────┘  │
│                   ↓                                   │
│  ┌───────────────────────────────────────────────┐  │
│  │  Database Layer (PDO)                          │  │
│  │  • backend/config/database.php                │  │
│  │  • Prepared Statements                        │  │
│  └───────────────────────────────────────────────┘  │
│                   ↓                                   │
│  ┌───────────────────────────────────────────────┐  │
│  │  MySQL Database                                │  │
│  │  • react-bootstrap-form-backend               │  │
│  │  • users table                                │  │
│  └───────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────┘
```

## 🛠️ Technologies Used

### Frontend
| Technology | Purpose |
|------------|---------|
| **React 18** | UI library for component-based development |
| **React Bootstrap** | Pre-built UI components (buttons, modals, tables) |
| **Bootstrap 5** | CSS framework for responsive design |
| **React Icons** | SVG icon library (view, edit, delete icons) |
| **Vite** | Build tool & dev server (fast hot reload) |
| **Axios** | HTTP client for API requests |

### Backend
| Technology | Purpose |
|------------|---------|
| **PHP 8.x** | Server-side scripting language |
| **PDO** | Database abstraction layer |
| **MySQL** | Relational database |
| **Apache** | Web server |
| **CORS Headers** | Allow cross-origin requests |

### Development Tools
- **XAMPP** - Local dev environment (Apache + MySQL + PHP)
- **phpMyAdmin** - MySQL database management
- **Node.js & npm** - JavaScript runtime & package manager

## 🔄 Data Flow - CRUD Operations

### CREATE User
```
1. User fills form → UserForm validates
2. Home.jsx handleFormSubmit() called
3. api.js sends POST request with JSON data
4. PHP users.php validates → inserts into MySQL
5. Returns success + new user with ID
6. React updates state → UI refreshes automatically
```

### READ Users
```
1. Home.jsx useEffect() runs on mount
2. fetchUsers() → api.js sends GET request
3. PHP queries: SELECT * FROM users ORDER BY id DESC
4. Returns JSON array of all users
5. React stores in state → UserTable displays with pagination
```

### UPDATE User
```
1. User clicks edit icon → UserForm opens (pre-filled)
2. User edits → validates → handleFormSubmit()
3. api.js sends PUT request with user ID + updated data
4. PHP validates → UPDATE users SET ... WHERE id=?
5. Returns success + updated user
6. React updates that user in state → UI refreshes
```

### DELETE User
```
1. User clicks delete icon → DeleteModal confirms
2. User confirms → handleConfirmDelete()
3. api.js sends DELETE request with user ID
4. PHP executes: DELETE FROM users WHERE id=?
5. Returns success message
6. React filters out deleted user → UI refreshes
```

## 🎨 Component Structure

```
App.jsx (Root)
  └── Home.jsx (State Management)
      ├── AppNavbar (Navigation + Search + Add Button)
      ├── UserTable (Display + Pagination + Sort)
      │   └── UserRow (Each row with action buttons)
      │       └── React Icons: 👁️ ✏️ 🗑️
      ├── UserForm (Modal - Add/Edit)
      ├── ViewUserModal (Modal - View Details)
      ├── DeleteModal (Modal - Confirm Delete)
      └── Toast (Success/Error Messages)
```

## 🔌 API Endpoints

Base URL: `http://localhost/react-bootstrap-form-backend/api`

| Method | Endpoint | Purpose | Request Body | Response |
|--------|----------|---------|--------------|----------|
| **GET** | `/users.php` | Fetch all users | None | `{ success: true, data: [...] }` |
| **POST** | `/users.php` | Create user | `{ name, mobile, age, address }` | `{ success: true, message, data: {...} }` |
| **PUT** | `/users.php` | Update user | `{ id, name, mobile, age, address }` | `{ success: true, message, data: {...} }` |
| **DELETE** | `/users.php` | Delete user | `{ id }` | `{ success: true, message }` |

### Example Request/Response

**Create User:**
```javascript
// Request
POST /api/users.php
Content-Type: application/json
Body: {
  "name": "John Doe",
  "mobile": "+919876543210",
  "age": 25,
  "address": "123 Main St, Mumbai"
}

// Response
{
  "success": true,
  "message": "User created successfully",
  "data": {
    "id": 5,
    "name": "John Doe",
    "mobile": "+919876543210",
    "age": 25,
    "address": "123 Main St, Mumbai",
    "created_at": "2026-07-14 17:30:00",
    "updated_at": "2026-07-14 17:30:00"
  }
}
```

## 🗄️ Database Schema

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    age INT NOT NULL,
    address TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Validation Rules

| Field | Rules |
|-------|-------|
| **Name** | Required, 3-100 characters |
| **Mobile** | Required, international format with country code (e.g., +919876543210) |
| **Age** | Required, integer, 18-150 years |
| **Address** | Required, 10-500 characters |

## 🔐 Security Features

### Frontend
- ✅ Input validation (length, format, range)
- ✅ International phone format validation
- ✅ Age range validation (18-150)
- ✅ Error handling with user messages

### Backend
- ✅ **Prepared statements** - Prevent SQL injection
- ✅ **Server-side validation** - Never trust client input
- ✅ **CORS headers** - Control access origins
- ✅ **HTTP status codes** - Proper error responses (400, 500, etc.)
- ✅ **Data sanitization** - Clean input data

## 🎯 Key Features Implementation

### Search
- **Location**: `Home.jsx` - `getFilteredUsers()`
- **Method**: JavaScript `.filter()` on name, mobile, address
- **Type**: Client-side (real-time filtering)

### Sort
- **Location**: `Home.jsx` - `getSortedUsers()`
- **Method**: JavaScript `.sort()` with `localeCompare`
- **Columns**: Name (alphabetical), Age (numerical)
- **Icons**: ⬆️ ⬇️ ↕️ (React Icons)

### Pagination
- **Location**: `UserTable.jsx`
- **Method**: Array slicing based on page number
- **Settings**: 5 users per page
- **Controls**: First, Previous, Numbers, Next, Last

## 🎨 Icons - React Icons Library

### What We Use
**React Icons** - SVG-based icon library with beautiful, scalable icons

### Installation
```bash
npm install react-icons
```

### Usage Example
```jsx
import { FaEye, FaEdit, FaTrash } from 'react-icons/fa'

<Button variant="info" size="sm">
  <FaEye style={{ fontSize: '14px' }} />
</Button>
```

### Icons Used in Project

| Icon | Component | Where Used | Purpose |
|------|-----------|------------|---------|
| 👁️ `FaEye` | FontAwesome | UserRow.jsx | View user details |
| ✏️ `FaEdit` | FontAwesome | UserRow.jsx | Edit user |
| 🗑️ `FaTrash` | FontAwesome | UserRow.jsx | Delete user |
| 👥 `FaUsers` | FontAwesome | UserTable.jsx | User list header |
| ⬆️ `FaSortUp` | FontAwesome | UserTable.jsx | Sort ascending |
| ⬇️ `FaSortDown` | FontAwesome | UserTable.jsx | Sort descending |
| ↕️ `FaSort` | FontAwesome | UserTable.jsx | Sortable indicator |
| 🔍 `FaSearch` | FontAwesome | SearchBar.jsx | Search input |
| ⚠️ `FaExclamationTriangle` | FontAwesome | DeleteModal.jsx | Warning icon |

### Why React Icons?
- ✅ **SVG-based** - Crisp at any size
- ✅ **Tree-shakeable** - Only bundle icons you use
- ✅ **React components** - Use like `<FaEye />`
- ✅ **Multiple libraries** - FontAwesome, Material, Bootstrap, etc.
- ✅ **Customizable** - Easy to style with props
- ✅ **No CSS import** - Works out of the box

## 📱 Responsive Design

- **Framework**: Bootstrap 5 Grid System
- **Mobile-first**: Designed for small screens first
- **Breakpoints**: xs, sm, md, lg, xl
- **Table**: Horizontal scroll on mobile
- **Buttons**: Touch-friendly sizing

## 🧪 Testing & Verification

### Test Pages
1. **React App**: http://localhost:5173
2. **CRUD Test Page**: http://localhost/react-bootstrap-form-backend/test-crud.html
3. **Connection Test**: http://localhost/react-bootstrap-form-backend/test-connection.php

### Database Checker
Run `check-database.bat` to verify:
- ✅ All databases listed
- ✅ Users table structure
- ✅ Current user data
- ✅ Total user count

## 📦 Project Structure

```
react-bootstrap-form/
├── backend/
│   ├── api/
│   │   └── users.php          # REST API endpoints
│   ├── config/
│   │   └── database.php       # Database connection
│   └── database/
│       └── schema.sql          # Database schema + sample data
├── src/
│   ├── components/
│   │   ├── AppNavbar.jsx      # Navigation bar
│   │   ├── UserTable.jsx      # User table with pagination
│   │   ├── UserRow.jsx        # Individual user row
│   │   ├── UserForm.jsx       # Add/Edit modal
│   │   ├── ViewUserModal.jsx  # View user modal
│   │   ├── DeleteModal.jsx    # Delete confirmation
│   │   ├── SearchBar.jsx      # Search input
│   │   ├── Loader.jsx         # Loading spinner
│   │   └── EmptyState.jsx     # No data message
│   ├── pages/
│   │   └── Home.jsx           # Main page with state
│   ├── services/
│   │   └── api.js             # Axios HTTP client
│   ├── App.jsx                # Root component
│   ├── main.jsx               # Entry point
│   └── styles.css             # Custom styles
├── check-database.bat         # Database verification tool
├── test-crud.html             # Manual CRUD testing page
├── package.json               # Dependencies
├── vite.config.js             # Vite configuration
└── README.md                  # This file
```

## 🚀 Performance

- **Vite**: Fast hot module replacement (HMR)
- **React State**: Efficient re-rendering
- **Prepared Statements**: Cached SQL queries
- **Client-side Operations**: Search, sort, pagination in browser
- **Single Page App**: No full page reloads

## 🔧 Configuration

### Change Backend URL
Edit `src/services/api.js`:
```javascript
const API_BASE_URL = 'http://localhost/your-backend-folder/api'
```

### Change Database Credentials
Edit `backend/config/database.php`:
```php
private $host = "localhost";
private $db_name = "your_database_name";
private $username = "root";
private $password = "your_password";
```

### Change Users Per Page
Edit `src/pages/Home.jsx`:
```javascript
const usersPerPage = 10; // Default is 5
```

## 🐛 Troubleshooting

### "Network error - check connection"
- ✅ Verify XAMPP Apache is running
- ✅ Check backend folder exists in htdocs
- ✅ Test API directly: http://localhost/react-bootstrap-form-backend/api/users.php

### "Database connection failed"
- ✅ Verify XAMPP MySQL is running
- ✅ Check database credentials in `backend/config/database.php`
- ✅ Ensure database exists in phpMyAdmin

### Icons not displaying
- ✅ Run `npm install` to ensure react-icons is installed
- ✅ Check browser console for errors
- ✅ Verify imports in component files

### CORS errors
- ✅ Headers already configured in `database.php`
- ✅ Access React app from http://localhost:5173 (not 127.0.0.1)

## 📄 License

This project is open source and available for educational purposes.

## 🤝 Contributing

Feel free to fork, modify, and use this project for learning or production.

---

**Made with ❤️ using React, PHP, and MySQL**
