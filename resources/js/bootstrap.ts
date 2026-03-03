import axios from 'axios'

// Configure axios to include CSRF token and withCredentials
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'
axios.defaults.withCredentials = true
axios.defaults.withXSRFToken = true

// Ensure we use the same base URL as the current page
axios.defaults.baseURL = window.location.origin

export default axios
