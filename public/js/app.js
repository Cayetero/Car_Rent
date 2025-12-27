// API Base URL
const API_BASE = 'api';

// Check if user is authenticated
async function checkAuth() {
    try {
        // First check if we have user data in localStorage
        const storedUserId = localStorage.getItem('user_id');
        const storedUsername = localStorage.getItem('username');
        const storedUserRole = localStorage.getItem('user_role');

        // Try to verify session with server
        const response = await fetch(`${API_BASE}/auth.php?action=verify`);
        const data = await response.json();

        if (data.success) {
            // Update localStorage with fresh data
            localStorage.setItem('user_id', data.data.id);
            localStorage.setItem('username', data.data.username);
            localStorage.setItem('user_role', data.data.role);

            // Update user info in navbar
            const userInfo = document.getElementById('userInfo');
            if (userInfo) {
                userInfo.textContent = `${data.data.username} (${data.data.role})`;
            }

            return data.data;
        } else {
            // Session verification failed, check localStorage as fallback
            if (storedUserId && storedUsername && storedUserRole) {
                console.warn('Session expired but localStorage found, using cached data');

                const userInfo = document.getElementById('userInfo');
                if (userInfo) {
                    userInfo.textContent = `${storedUsername} (${storedUserRole})`;
                }

                return {
                    id: storedUserId,
                    username: storedUsername,
                    role: storedUserRole
                };
            } else {
                // No valid session or localStorage, redirect to login
                window.location.href = 'login.php';
                return null;
            }
        }
    } catch (error) {
        console.error('Auth check failed:', error);

        // On error, try to use localStorage as fallback
        const storedUserId = localStorage.getItem('user_id');
        const storedUsername = localStorage.getItem('username');
        const storedUserRole = localStorage.getItem('user_role');

        if (storedUserId && storedUsername && storedUserRole) {
            console.warn('Auth check error but localStorage found, using cached data');

            const userInfo = document.getElementById('userInfo');
            if (userInfo) {
                userInfo.textContent = `${storedUsername} (${storedUserRole})`;
            }

            return {
                id: storedUserId,
                username: storedUsername,
                role: storedUserRole
            };
        }

        // No fallback available, redirect to login
        window.location.href = 'login.php';
        return null;
    }
}

// Logout function
async function logout() {
    try {
        // Call logout API
        await fetch(`${API_BASE}/auth.php?action=logout`, {
            method: 'POST'
        });
    } catch (error) {
        console.error('Logout API error:', error);
    } finally {
        // Always clear localStorage and redirect
        localStorage.removeItem('user_id');
        localStorage.removeItem('username');
        localStorage.removeItem('user_role');
        localStorage.clear(); // Clear all localStorage items

        // Redirect to login
        window.location.href = 'login.php';
    }
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

// Format date
function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Get status badge HTML
function getStatusBadge(status) {
    const badges = {
        'active': 'badge-info',
        'completed': 'badge-success',
        'cancelled': 'badge-error'
    };

    return `<span class="badge ${badges[status] || 'badge-secondary'}">${status}</span>`;
}

// Show alert
function showAlert(message, type = 'info') {
    const alertHTML = `
        <div class="alert alert-${type}" style="position: fixed; top: 20px; right: 20px; z-index: 1000; min-width: 300px;">
            ${message}
        </div>
    `;

    const alertDiv = document.createElement('div');
    alertDiv.innerHTML = alertHTML;
    document.body.appendChild(alertDiv);

    setTimeout(() => {
        alertDiv.remove();
    }, 3000);
}

// API request helper
async function apiRequest(endpoint, options = {}) {
    try {
        const response = await fetch(`${API_BASE}/${endpoint}`, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        });

        const data = await response.json();
        return data;
    } catch (error) {
        console.error('API request failed:', error);
        throw error;
    }
}
