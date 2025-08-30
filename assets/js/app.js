// Main Application JavaScript
class ScholarApp {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.initializeComponents();
    }

    setupEventListeners() {
        // Mobile menu toggle
        const mobileToggle = document.querySelector('.mobile-toggle');
        const navMenu = document.querySelector('.nav-menu');
        
        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                navMenu.classList.toggle('active');
            });
        }

        // Form validation
        const forms = document.querySelectorAll('.needs-validation');
        forms.forEach(form => {
            form.addEventListener('submit', this.validateForm.bind(this));
        });

        // File upload handlers
        const fileInputs = document.querySelectorAll('input[type="file"]');
        fileInputs.forEach(input => {
            input.addEventListener('change', this.handleFileUpload.bind(this));
        });

        // Filter functionality
        const filterForm = document.querySelector('.filter-form');
        if (filterForm) {
            const inputs = filterForm.querySelectorAll('input, select');
            inputs.forEach(input => {
                input.addEventListener('change', this.applyFilters.bind(this));
            });
        }

        // Search functionality
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce(this.handleSearch.bind(this), 300));
        }
    }

    initializeComponents() {
        this.initializeModals();
        this.initializeTooltips();
        this.initializeDatePickers();
    }

    // Form Validation
    validateForm(event) {
        const form = event.target;
        const isValid = form.checkValidity();
        
        if (!isValid) {
            event.preventDefault();
            event.stopPropagation();
            this.showValidationErrors(form);
        }
        
        form.classList.add('was-validated');
        return isValid;
    }

    showValidationErrors(form) {
        const invalidFields = form.querySelectorAll(':invalid');
        invalidFields.forEach(field => {
            const errorMessage = this.getValidationMessage(field);
            this.showFieldError(field, errorMessage);
        });
    }

    getValidationMessage(field) {
        if (field.validity.valueMissing) {
            return `${this.getFieldLabel(field)} is required.`;
        }
        if (field.validity.typeMismatch) {
            return `Please enter a valid ${field.type}.`;
        }
        if (field.validity.patternMismatch) {
            return `${this.getFieldLabel(field)} format is invalid.`;
        }
        if (field.validity.tooShort) {
            return `${this.getFieldLabel(field)} must be at least ${field.minLength} characters.`;
        }
        if (field.validity.tooLong) {
            return `${this.getFieldLabel(field)} must be no more than ${field.maxLength} characters.`;
        }
        return 'This field is invalid.';
    }

    getFieldLabel(field) {
        const label = document.querySelector(`label[for="${field.id}"]`);
        return label ? label.textContent.replace('*', '').trim() : field.name;
    }

    showFieldError(field, message) {
        let errorElement = field.parentNode.querySelector('.error-message');
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'error-message';
            field.parentNode.appendChild(errorElement);
        }
        errorElement.textContent = message;
        field.classList.add('error');
    }

    // File Upload Handler
    handleFileUpload(event) {
        const input = event.target;
        const file = input.files[0];
        const maxSize = 5 * 1024 * 1024; // 5MB
        const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];

        if (file) {
            if (file.size > maxSize) {
                this.showAlert('File size must be less than 5MB', 'danger');
                input.value = '';
                return;
            }

            if (!allowedTypes.includes(file.type)) {
                this.showAlert('Only JPEG, PNG, and PDF files are allowed', 'danger');
                input.value = '';
                return;
            }

            this.updateFileLabel(input, file.name);
        }
    }

    updateFileLabel(input, fileName) {
        const label = input.parentNode.querySelector('.file-upload-label');
        if (label) {
            label.textContent = fileName;
            label.classList.add('file-selected');
        }
    }

    // Filter Functionality
    applyFilters() {
        const filterData = this.getFilterData();
        this.filterResults(filterData);
    }

    getFilterData() {
        const filterForm = document.querySelector('.filter-form');
        const formData = new FormData(filterForm);
        const filters = {};
        
        for (let [key, value] of formData.entries()) {
            if (value) filters[key] = value;
        }
        
        return filters;
    }

    filterResults(filters) {
        const items = document.querySelectorAll('.filterable-item');
        
        items.forEach(item => {
            const shouldShow = this.itemMatchesFilters(item, filters);
            item.style.display = shouldShow ? 'block' : 'none';
        });

        this.updateResultCount();
    }

    itemMatchesFilters(item, filters) {
        for (let [key, value] of Object.entries(filters)) {
            const itemValue = item.dataset[key];
            if (itemValue && !itemValue.toLowerCase().includes(value.toLowerCase())) {
                return false;
            }
        }
        return true;
    }

    updateResultCount() {
        const visibleItems = document.querySelectorAll('.filterable-item:not([style*="display: none"])');
        const countElement = document.querySelector('.result-count');
        if (countElement) {
            countElement.textContent = `${visibleItems.length} results found`;
        }
    }

    // Search Functionality
    handleSearch(event) {
        const query = event.target.value.toLowerCase();
        const searchableItems = document.querySelectorAll('.searchable-item');
        
        searchableItems.forEach(item => {
            const text = item.textContent.toLowerCase();
            const shouldShow = text.includes(query);
            item.style.display = shouldShow ? 'block' : 'none';
        });
    }

    // Modal Management
    initializeModals() {
        const modalTriggers = document.querySelectorAll('[data-modal-target]');
        modalTriggers.forEach(trigger => {
            trigger.addEventListener('click', this.openModal.bind(this));
        });

        const modalCloses = document.querySelectorAll('.modal-close');
        modalCloses.forEach(close => {
            close.addEventListener('click', this.closeModal.bind(this));
        });
    }

    openModal(event) {
        event.preventDefault();
        const modalId = event.target.dataset.modalTarget;
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'block';
            document.body.classList.add('modal-open');
        }
    }

    closeModal(event) {
        const modal = event.target.closest('.modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.classList.remove('modal-open');
        }
    }

    // Tooltip Management
    initializeTooltips() {
        const tooltipTriggers = document.querySelectorAll('[data-tooltip]');
        tooltipTriggers.forEach(trigger => {
            trigger.addEventListener('mouseenter', this.showTooltip.bind(this));
            trigger.addEventListener('mouseleave', this.hideTooltip.bind(this));
        });
    }

    showTooltip(event) {
        const trigger = event.target;
        const text = trigger.dataset.tooltip;
        
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        document.body.appendChild(tooltip);
        
        const rect = trigger.getBoundingClientRect();
        tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
        tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
    }

    hideTooltip() {
        const tooltip = document.querySelector('.tooltip');
        if (tooltip) {
            tooltip.remove();
        }
    }

    // Date Picker Initialization
    initializeDatePickers() {
        const dateInputs = document.querySelectorAll('input[type="date"]');
        dateInputs.forEach(input => {
            if (!input.value) {
                input.value = this.getCurrentDate();
            }
        });
    }

    getCurrentDate() {
        return new Date().toISOString().split('T')[0];
    }

    // Alert System
    showAlert(message, type = 'info', duration = 5000) {
        const alertContainer = this.getAlertContainer();
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = `
            <span>${message}</span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        `;
        
        alertContainer.appendChild(alert);
        
        if (duration > 0) {
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, duration);
        }
    }

    getAlertContainer() {
        let container = document.querySelector('.alert-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'alert-container';
            container.style.position = 'fixed';
            container.style.top = '90px';
            container.style.right = '20px';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        return container;
    }

    // Utility Functions
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    formatDate(date) {
        return new Date(date).toLocaleDateString();
    }

    formatCurrency(amount) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD'
        }).format(amount);
    }

    // AJAX Helper
    async makeRequest(url, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        };

        const config = { ...defaultOptions, ...options };
        
        try {
            const response = await fetch(url, config);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return await response.json();
        } catch (error) {
            console.error('Request failed:', error);
            this.showAlert('Request failed. Please try again.', 'danger');
            throw error;
        }
    }

    // Application Status Management
    updateApplicationStatus(applicationId, status) {
        const statusElement = document.querySelector(`[data-application-id="${applicationId}"] .status`);
        if (statusElement) {
            statusElement.className = `badge badge-${this.getStatusClass(status)}`;
            statusElement.textContent = status;
        }
    }

    getStatusClass(status) {
        const statusMap = {
            'submitted': 'info',
            'under_review': 'warning',
            'approved': 'success',
            'rejected': 'danger'
        };
        return statusMap[status.toLowerCase()] || 'info';
    }
}

// Initialize application when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new ScholarApp();
});

// Additional utility functions for specific features
const ScholarUtils = {
    // GPA calculation helper
    calculateGPA(grades) {
        if (!grades || grades.length === 0) return 0;
        const sum = grades.reduce((total, grade) => total + grade, 0);
        return (sum / grades.length).toFixed(2);
    },

    // Deadline checker
    isDeadlineSoon(deadline, daysThreshold = 7) {
        const deadlineDate = new Date(deadline);
        const today = new Date();
        const diffTime = deadlineDate - today;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        return diffDays <= daysThreshold && diffDays > 0;
    },

    // File size formatter
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },

    // Form data serializer
    serializeForm(form) {
        const formData = new FormData(form);
        const data = {};
        for (let [key, value] of formData.entries()) {
            data[key] = value;
        }
        return data;
    }
};