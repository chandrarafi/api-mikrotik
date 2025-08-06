<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik DHCP API Dashboard</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border: 1px solid rgba(0, 0, 0, 0.125);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        .status-bound { background-color: #28a745; }
        .status-waiting { background-color: #ffc107; }
        .status-offline { background-color: #dc3545; }
        .connection-status {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .connection-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .connection-error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .table-actions {
            white-space: nowrap;
        }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .loading {
            display: none;
        }
        .mac-address {
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }
        .lease-id {
            font-family: 'Courier New', monospace;
            color: #6c757d;
            font-size: 0.85em;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="h3 mb-3">
                    <i class="fas fa-network-wired text-primary"></i>
                    MikroTik DHCP API Dashboard
                </h1>

                <!-- Connection Status -->
                <div id="connectionStatus" class="connection-status">
                    <i class="fas fa-spinner fa-spin"></i> Checking connection...
                </div>
            </div>
        </div>

        <!-- Control Panel -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-plus-circle"></i>
                            Add New DHCP Lease
                        </h5>
                    </div>
                    <div class="card-body">
                        <form id="addLeaseForm">
                            <div class="row">
                                <div class="col-md-3">
                                    <label class="form-label">IP Address *</label>
                                    <input type="text" class="form-control" id="addAddress" placeholder="192.168.1.100" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">MAC Address *</label>
                                    <input type="text" class="form-control" id="addMacAddress" placeholder="AA:BB:CC:DD:EE:FF" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Server</label>
                                    <input type="text" class="form-control" id="addServer" placeholder="dhcp1">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Comment</label>
                                    <input type="text" class="form-control" id="addComment" placeholder="Description">
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary d-block">
                                        <i class="fas fa-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- DHCP Leases Table -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i>
                            DHCP Leases
                            <span id="leaseCount" class="badge bg-light text-dark ms-2">0</span>
                        </h5>
                        <div>
                            <button class="btn btn-outline-primary btn-sm" onclick="refreshLeases()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                            <button class="btn btn-outline-success btn-sm" onclick="showActiveOnly()">
                                <i class="fas fa-check-circle"></i> Active Only
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" onclick="showAllLeases()">
                                <i class="fas fa-list"></i> Show All
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="loadingIndicator" class="text-center p-4 loading">
                            <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                            <p class="mt-2">Loading DHCP leases...</p>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Status</th>
                                        <th>IP Address</th>
                                        <th>MAC Address</th>
                                        <th>Server</th>
                                        <th>Host Name</th>
                                        <th>Expires</th>
                                        <th>Last Seen</th>
                                        <th>Comment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="leasesTableBody">
                                    <!-- Data will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit"></i>
                        Edit DHCP Lease
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editLeaseForm">
                        <input type="hidden" id="editLeaseId">
                        <div class="mb-3">
                            <label class="form-label">IP Address</label>
                            <input type="text" class="form-control" id="editAddress">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">MAC Address</label>
                            <input type="text" class="form-control" id="editMacAddress">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Server</label>
                            <input type="text" class="form-control" id="editServer">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Comment</label>
                            <input type="text" class="form-control" id="editComment">
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="editDisabled">
                                <label class="form-check-label" for="editDisabled">
                                    Disabled
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="updateLease()">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript -->
    <script>
            // Global variables
    let currentLeases = [];
    let editModal;
    let authToken = localStorage.getItem('mikrotik_token');

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        // Check authentication
        if (!authToken) {
            window.location.href = '/login';
            return;
        }

        editModal = new bootstrap.Modal(document.getElementById('editModal'));
        loadUserInfo();
        checkConnection();
        loadLeases();

        // Add form submit handler
        document.getElementById('addLeaseForm').addEventListener('submit', addLease);
    });

        // Load user info
        async function loadUserInfo() {
            try {
                const response = await fetch('/api/auth/me', {
                    headers: {
                        'Authorization': `Bearer ${authToken}`,
                        'Content-Type': 'application/json'
                    }
                });

                if (response.status === 401) {
                    // Token expired or invalid
                    localStorage.removeItem('mikrotik_token');
                    localStorage.removeItem('mikrotik_user');
                    window.location.href = '/login';
                    return;
                }

                const data = await response.json();
                if (data.success) {
                    // Update user info in UI if needed
                    const userInfo = data.data.user;
                    // You can add user info display here
                }
            } catch (error) {
                console.error('Error loading user info:', error);
            }
        }

        // Check MikroTik connection
        async function checkConnection() {
            try {
                const response = await fetch('/api/mikrotik/status', {
                    headers: {
                        'Authorization': `Bearer ${authToken}`,
                        'Content-Type': 'application/json'
                    }
                });
                const data = await response.json();

                const statusDiv = document.getElementById('connectionStatus');
                if (data.success) {
                    statusDiv.className = 'connection-status connection-success';
                    statusDiv.innerHTML = `
                        <i class="fas fa-check-circle"></i>
                        Connected to MikroTik Router: ${data.router_info.host}:${data.router_info.port}
                    `;
                } else {
                    statusDiv.className = 'connection-status connection-error';
                    statusDiv.innerHTML = `
                        <i class="fas fa-exclamation-triangle"></i>
                        Connection Failed: ${data.error || 'Unknown error'}
                    `;
                }
            } catch (error) {
                const statusDiv = document.getElementById('connectionStatus');
                statusDiv.className = 'connection-status connection-error';
                statusDiv.innerHTML = `
                    <i class="fas fa-times-circle"></i>
                    Connection Error: ${error.message}
                `;
            }
        }

        // Helper function for authenticated requests
        async function authenticatedFetch(url, options = {}) {
            const defaultOptions = {
                headers: {
                    'Authorization': `Bearer ${authToken}`,
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    ...options.headers
                }
            };

            const response = await fetch(url, { ...options, headers: defaultOptions.headers });

            if (response.status === 401) {
                // Token expired or invalid
                localStorage.removeItem('mikrotik_token');
                localStorage.removeItem('mikrotik_user');
                alert('Session expired. Please login again.');
                window.location.href = '/login';
                return null;
            }

            return response;
        }

        // Load DHCP leases
        async function loadLeases() {
            showLoading(true);
            try {
                const response = await authenticatedFetch('/api/mikrotik/dhcp/leases/manage');
                if (!response) return; // Auth failed
                const data = await response.json();

                if (data.success) {
                    currentLeases = data.data;
                    renderLeases(currentLeases);
                    updateLeaseCount(currentLeases.length);
                } else {
                    showError('Failed to load leases: ' + data.message);
                }
            } catch (error) {
                showError('Error loading leases: ' + error.message);
            } finally {
                showLoading(false);
            }
        }

        // Render leases table
        function renderLeases(leases) {
            const tbody = document.getElementById('leasesTableBody');

            if (leases.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                            <i class="fas fa-info-circle"></i>
                            No DHCP leases found
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = leases.map(lease => `
                <tr>
                    <td><span class="lease-id">${lease.id}</span></td>
                    <td>
                        <span class="status-indicator status-${lease.status}"></span>
                        ${lease.status}
                    </td>
                    <td><strong>${lease.address}</strong></td>
                    <td class="mac-address">${lease.mac_address}</td>
                    <td>${lease.server || '-'}</td>
                    <td>${lease.host_name || '-'}</td>
                    <td>${lease.expires_after || '-'}</td>
                    <td>${lease.last_seen || '-'}</td>
                    <td>${lease.comment || '-'}</td>
                    <td class="table-actions">
                        <button class="btn btn-outline-primary btn-sm" onclick="editLease('${lease.id}')" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-outline-danger btn-sm ms-1" onclick="deleteLease('${lease.id}')" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        // Add new lease
        async function addLease(event) {
            event.preventDefault();

            const formData = {
                address: document.getElementById('addAddress').value,
                mac_address: document.getElementById('addMacAddress').value,
                server: document.getElementById('addServer').value,
                comment: document.getElementById('addComment').value
            };

            try {
                const response = await fetch('/api/mikrotik/dhcp/leases', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    showSuccess('DHCP lease added successfully!');
                    document.getElementById('addLeaseForm').reset();
                    loadLeases(); // Reload table
                } else {
                    showError('Failed to add lease: ' + data.message);
                }
            } catch (error) {
                showError('Error adding lease: ' + error.message);
            }
        }

        // Edit lease
        function editLease(id) {
            const lease = currentLeases.find(l => l.id === id);
            if (!lease) return;

            document.getElementById('editLeaseId').value = lease.id;
            document.getElementById('editAddress').value = lease.address;
            document.getElementById('editMacAddress').value = lease.mac_address;
            document.getElementById('editServer').value = lease.server;
            document.getElementById('editComment').value = lease.comment;
            document.getElementById('editDisabled').checked = lease.disabled;

            editModal.show();
        }

        // Update lease
        async function updateLease() {
            const id = document.getElementById('editLeaseId').value;
            const formData = {
                address: document.getElementById('editAddress').value,
                mac_address: document.getElementById('editMacAddress').value,
                server: document.getElementById('editServer').value,
                comment: document.getElementById('editComment').value,
                disabled: document.getElementById('editDisabled').checked
            };

            try {
                const response = await fetch(`/api/mikrotik/dhcp/leases/${encodeURIComponent(id)}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    showSuccess('DHCP lease updated successfully!');
                    editModal.hide();
                    loadLeases(); // Reload table
                } else {
                    showError('Failed to update lease: ' + data.message);
                }
            } catch (error) {
                showError('Error updating lease: ' + error.message);
            }
        }

        // Delete lease
        async function deleteLease(id) {
            if (!confirm('Are you sure you want to delete this DHCP lease?')) return;

            try {
                const response = await fetch(`/api/mikrotik/dhcp/leases/${encodeURIComponent(id)}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                const data = await response.json();

                if (data.success) {
                    showSuccess('DHCP lease deleted successfully!');
                    loadLeases(); // Reload table
                } else {
                    showError('Failed to delete lease: ' + data.message);
                }
            } catch (error) {
                showError('Error deleting lease: ' + error.message);
            }
        }

        // Filter functions
        function showActiveOnly() {
            const activeLeases = currentLeases.filter(lease => lease.status === 'bound');
            renderLeases(activeLeases);
            updateLeaseCount(activeLeases.length);
        }

        function showAllLeases() {
            renderLeases(currentLeases);
            updateLeaseCount(currentLeases.length);
        }

        function refreshLeases() {
            loadLeases();
        }

        // Utility functions
        function showLoading(show) {
            const loadingIndicator = document.getElementById('loadingIndicator');
            loadingIndicator.style.display = show ? 'block' : 'none';
        }

        function updateLeaseCount(count) {
            document.getElementById('leaseCount').textContent = count;
        }

        function showSuccess(message) {
            // Simple alert for now - you can replace with toast notifications
            alert('✅ ' + message);
        }

        function showError(message) {
            // Simple alert for now - you can replace with toast notifications
            alert('❌ ' + message);
        }
    </script>
</body>
</html>
