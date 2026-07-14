import { useState, useEffect } from 'react'
import { Modal, Button, Form } from 'react-bootstrap'

export default function UserForm({ show, onHide, onSubmit, editMode, currentUser }) {
  const [formData, setFormData] = useState({
    name: '',
    mobile: '',
    age: '',
    address: ''
  })
  
  const [errors, setErrors] = useState({})

  // Pre-fill form in edit mode
  useEffect(() => {
    if (editMode && currentUser) {
      setFormData({
        name: currentUser.name,
        mobile: currentUser.mobile,
        age: currentUser.age.toString(),
        address: currentUser.address
      })
    } else {
      setFormData({ name: '', mobile: '', age: '', address: '' })
    }
    setErrors({})
  }, [editMode, currentUser, show])

  const validateForm = () => {
    const newErrors = {}

    // Name validation
    if (!formData.name.trim()) {
      newErrors.name = 'Name is required'
    } else if (formData.name.trim().length < 3) {
      newErrors.name = 'Name must be at least 3 characters'
    } else if (formData.name.trim().length > 100) {
      newErrors.name = 'Name must not exceed 100 characters'
    }

    // Phone validation - require an international number with country code.
    const normalizedMobile = formData.mobile.replace(/[\s()-]/g, '')
    const internationalPhonePattern = /^\+[1-9]\d{7,14}$/
    if (!formData.mobile.trim()) {
      newErrors.mobile = 'Phone number is required'
    } else if (!internationalPhonePattern.test(normalizedMobile)) {
      newErrors.mobile = 'Enter a valid phone number with country code (for example, +91 9876543210)'
    }

    // Age validation
    const ageNum = Number(formData.age)
    if (!formData.age) {
      newErrors.age = 'Age is required'
    } else if (!Number.isInteger(ageNum) || ageNum < 18 || ageNum > 150) {
      newErrors.age = 'Age must be between 18 and 150'
    }

    // Address validation
    if (!formData.address.trim()) {
      newErrors.address = 'Address is required'
    } else if (formData.address.trim().length < 10) {
      newErrors.address = 'Address must be at least 10 characters'
    } else if (formData.address.trim().length > 500) {
      newErrors.address = 'Address must not exceed 500 characters'
    }

    setErrors(newErrors)
    return Object.keys(newErrors).length === 0
  }

  const handleSubmit = (e) => {
    e.preventDefault()
    
    if (validateForm()) {
      onSubmit({
        name: formData.name.trim(),
        mobile: formData.mobile.replace(/[\s()-]/g, ''),
        age: Number(formData.age),
        address: formData.address.trim()
      })
    }
  }

  const handleChange = (field, value) => {
    setFormData(prev => ({ ...prev, [field]: value }))
    // Clear error for this field when user starts typing
    if (errors[field]) {
      setErrors(prev => ({ ...prev, [field]: '' }))
    }
  }

  return (
    <Modal show={show} onHide={onHide} centered size="lg">
      <Modal.Header closeButton>
        <Modal.Title>{editMode ? 'Edit User' : 'Add New User'}</Modal.Title>
      </Modal.Header>
      <Modal.Body>
        <Form noValidate onSubmit={handleSubmit}>
          <Form.Group className="mb-3">
            <Form.Label>Name *</Form.Label>
            <Form.Control
              type="text"
              placeholder="Enter full name"
              value={formData.name}
              onChange={(e) => handleChange('name', e.target.value)}
              isInvalid={!!errors.name}
              required
              minLength={3}
              maxLength={100}
            />
            <Form.Control.Feedback type="invalid">
              {errors.name}
            </Form.Control.Feedback>
          </Form.Group>

          <Form.Group className="mb-3">
            <Form.Label>Phone Number *</Form.Label>
            <Form.Control
              type="tel"
              inputMode="tel"
              placeholder="e.g. +91 9876543210"
              value={formData.mobile}
              onChange={(e) => handleChange('mobile', e.target.value)}
              isInvalid={!!errors.mobile}
              required
              maxLength={20}
            />
            <Form.Control.Feedback type="invalid">
              {errors.mobile}
            </Form.Control.Feedback>
          </Form.Group>

          <Form.Group className="mb-3">
            <Form.Label>Age *</Form.Label>
            <Form.Control
              type="number"
              min="18"
              max="150"
              placeholder="Enter age (18 or older)"
              value={formData.age}
              onChange={(e) => handleChange('age', e.target.value)}
              isInvalid={!!errors.age}
              required
              step="1"
            />
            <Form.Control.Feedback type="invalid">
              {errors.age}
            </Form.Control.Feedback>
          </Form.Group>

          <Form.Group className="mb-3">
            <Form.Label>Address *</Form.Label>
            <Form.Control
              as="textarea"
              rows={3}
              placeholder="Enter complete address"
              value={formData.address}
              onChange={(e) => handleChange('address', e.target.value)}
              isInvalid={!!errors.address}
              required
              minLength={10}
              maxLength={500}
            />
            <Form.Control.Feedback type="invalid">
              {errors.address}
            </Form.Control.Feedback>
          </Form.Group>
        </Form>
      </Modal.Body>
      <Modal.Footer>
        <Button variant="secondary" onClick={onHide}>
          Cancel
        </Button>
        <Button variant="primary" onClick={handleSubmit} className="gradient-btn">
          {editMode ? 'Update User' : 'Add User'}
        </Button>
      </Modal.Footer>
    </Modal>
  )
}
