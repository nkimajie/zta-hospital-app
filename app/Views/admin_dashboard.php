<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Hospital Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            font-size: 24px;
        }
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card h2 {
            color: #333;
            margin-bottom: 20px;
        }
        .tabs {
            display: flex;
            border-bottom: 2px solid #eee;
            margin-bottom: 20px;
        }
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: none;
            background: none;
            font-size: 16px;
            color: #666;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
        }
        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f8f8;
            font-weight: 600;
            color: #333;
        }
        tr:hover {
            background: #f8f8f8;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-admin {
            background: #fee;
            color: #c33;
        }
        .badge-doctor {
            background: #eef;
            color: #33c;
        }
        .badge-patient {
            background: #efe;
            color: #3c3;
        }
        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .refresh-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .refresh-btn:hover {
            opacity: 0.9;
        }
        .log-item {
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .log-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .log-action {
            font-weight: 600;
            color: #667eea;
        }
        .log-date {
            color: #666;
            font-size: 14px;
        }
        .log-user {
            color: #333;
            margin-bottom: 5px;
        }
        .log-metadata {
            color: #666;
            font-size: 14px;
            font-family: monospace;
            background: #f8f8f8;
            padding: 8px;
            border-radius: 3px;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Admin Dashboard</h1>
            <button class="logout-btn" onclick="logout()">Logout</button>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2>Administration</h2>
            
            <div class="tabs">
                <button class="tab active" onclick="switchTab('users')">Users</button>
                <button class="tab" onclick="switchTab('logs')">Audit Logs</button>
            </div>

            <div id="usersTab" class="tab-content active">
                <button class="refresh-btn" onclick="loadUsers()">Refresh</button>
                <div id="usersList">
                    <div class="loading">Loading users...</div>
                </div>
            </div>

            <div id="logsTab" class="tab-content">
                <button class="refresh-btn" onclick="loadLogs()">Refresh</button>
                <div id="logsList">
                    <div class="loading">Loading logs...</div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= base_url('js/app.js') ?>"></script>
    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + 'Tab').classList.add('active');
            event.target.classList.add('active');

            // Load data for the tab
            if (tabName === 'users') {
                loadUsers();
            } else if (tabName === 'logs') {
                loadLogs();
            }
        }

        function loadUsers() {
            const token = localStorage.getItem('token');
            if (!token) {
                window.location.href = '/login';
                return;
            }

            fetchWithAuth('/api/admin/users')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const usersList = document.getElementById('usersList');
                        if (data.data.length === 0) {
                            usersList.innerHTML = '<div class="loading">No users found</div>';
                            return;
                        }

                        let html = '<table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr></thead><tbody>';
                        data.data.forEach(user => {
                            html += `<tr>
                                <td>${user.id}</td>
                                <td>${user.name}</td>
                                <td>${user.email}</td>
                                <td><span class="badge badge-${user.role}">${user.role}</span></td>
                                <td>${new Date(user.created_at).toLocaleString()}</td>
                            </tr>`;
                        });
                        html += '</tbody></table>';
                        usersList.innerHTML = html;
                    } else {
                        document.getElementById('usersList').innerHTML = '<div class="loading">Error loading users</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('usersList').innerHTML = '<div class="loading">Error loading users</div>';
                });
        }

        function loadLogs() {
            const token = localStorage.getItem('token');
            if (!token) {
                window.location.href = '/login';
                return;
            }

            fetchWithAuth('/api/admin/logs?limit=50')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const logsList = document.getElementById('logsList');
                        if (data.data.length === 0) {
                            logsList.innerHTML = '<div class="loading">No logs found</div>';
                            return;
                        }

                        let html = '';
                        data.data.forEach(log => {
                            html += `<div class="log-item">
                                <div class="log-header">
                                    <span class="log-action">${log.action}</span>
                                    <span class="log-date">${new Date(log.created_at).toLocaleString()}</span>
                                </div>
                                <div class="log-user">User: ${log.user_name || 'N/A'} (${log.user_email || 'N/A'}) - ${log.role || 'N/A'}</div>
                                ${log.metadata ? `<div class="log-metadata">${JSON.stringify(log.metadata, null, 2)}</div>` : ''}
                            </div>`;
                        });
                        logsList.innerHTML = html;
                    } else {
                        document.getElementById('logsList').innerHTML = '<div class="loading">Error loading logs</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('logsList').innerHTML = '<div class="loading">Error loading logs</div>';
                });
        }

        // Load users on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadUsers();
        });
    </script>
</body>
</html>

