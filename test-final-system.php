<!DOCTYPE html>
<html>
<head>
    <title>Final System Test - Complete Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        .test-section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .pending { color: #ffc107; }
        button { padding: 10px 15px; margin: 5px; background: #007bff; color: white; border: none; cursor: pointer; }
        .result { margin-top: 10px; padding: 10px; border-radius: 4px; }
        .result.success { background: #d4edda; border-color: #c3e6cb; }
        .result.error { background: #f8d7da; border-color: #f5c6cb; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🚀 SmartSeat Final System Test</h1>
    <p>This test will verify all components are working properly.</p>
    
    <div class="test-section">
        <h2>📊 Database Connection</h2>
        <button onclick="testDatabase()">Test Database</button>
        <div id="dbResult" class="result">Click to test...</div>
    </div>
    
    <div class="test-section">
        <h2>🔐 Authentication System</h2>
        <button onclick="testAuth()">Test Auth API</button>
        <div id="authResult" class="result">Click to test...</div>
    </div>
    
    <div class="test-section">
        <h2>📝 Registration System</h2>
        <button onclick="testRegistration()">Test Registration</button>
        <div id="regResult" class="result">Click to test...</div>
    </div>
    
    <div class="test-section">
        <h2>🎯 Final Status</h2>
        <div id="finalStatus" class="result">Running tests...</div>
    </div>
    
    <div class="test-section">
        <h2>🚀 Quick Actions</h2>
        <button onclick="window.location.href='/wissen-ai-app/auth.html'">🔗 Go to Registration</button>
        <button onclick="window.location.href='/wissen-ai-app/index.html'">🏠 Go to Main App</button>
        <button onclick="window.location.href='/wissen-ai-app/clear-user-web.html'">🗑️ Clear Test User</button>
    </div>

    <script>
        let testResults = {
            database: false,
            auth: false,
            registration: false,
            overall: false
        };
        
        async function testDatabase() {
            document.getElementById('dbResult').innerHTML = '<span class="pending">Testing...</span>';
            try {
                const response = await fetch('/wissen-ai-app/simple-test.php');
                const text = await response.text();
                document.getElementById('dbResult').innerHTML = `<span class="success">✅ ${text}</span>`;
                testResults.database = text.includes('SUCCESS');
            } catch (error) {
                document.getElementById('dbResult').innerHTML = `<span class="error">❌ ${error.message}</span>`;
                testResults.database = false;
            }
            updateOverallStatus();
        }
        
        async function testAuth() {
            document.getElementById('authResult').innerHTML = '<span class="pending">Testing...</span>';
            try {
                const response = await fetch('/wissen-ai-app/api/auth/me.php');
                const data = await response.json();
                document.getElementById('authResult').innerHTML = `<span class="success">✅ Auth API working - User is ${data.authenticated ? 'Logged in' : 'Not logged in'}</span>`;
                testResults.auth = true;
            } catch (error) {
                document.getElementById('authResult').innerHTML = `<span class="error">❌ ${error.message}</span>`;
                testResults.auth = false;
            }
            updateOverallStatus();
        }
        
        async function testRegistration() {
            document.getElementById('regResult').innerHTML = '<span class="pending">Testing...</span>';
            try {
                const response = await fetch('/wissen-ai-app/api/auth/register.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        name: 'Test User ' + Date.now(),
                        email: `test${Date.now()}@example.com`,
                        password: 'password123',
                        confirm_password: 'password123',
                        batch: 1,
                        squad_id: 1
                    })
                });
                const data = await response.json();
                document.getElementById('regResult').innerHTML = `<span class="${data.success ? 'success' : 'error'}">✅ ${data.success ? 'SUCCESS' : data.error}</span>`;
                testResults.registration = data.success;
            } catch (error) {
                document.getElementById('regResult').innerHTML = `<span class="error">❌ ${error.message}</span>`;
                testResults.registration = false;
            }
            updateOverallStatus();
        }
        
        function updateOverallStatus() {
            testResults.overall = testResults.database && testResults.auth && testResults.registration;
            
            const statusDiv = document.getElementById('finalStatus');
            if (testResults.overall) {
                statusDiv.className = 'result success';
                statusDiv.innerHTML = `
                    <h3>🎉 ALL SYSTEMS OPERATIONAL</h3>
                    <p><strong>Database:</strong> ✅ Connected</p>
                    <p><strong>Authentication:</strong> ✅ Working</p>
                    <p><strong>Registration:</strong> ✅ Working</p>
                    <p><strong>Overall Status:</strong> <span class="success">READY FOR USE</span></p>
                    <p><hr></p>
                    <p><strong>Next Steps:</strong></p>
                    <ol>
                        <li>Go to <a href="/wissen-ai-app/auth.html">Registration Page</a></li>
                        <li>Create a new account</li>
                        <li>Login and test the system</li>
                        <li>Enjoy your enhanced SmartSeat system!</li>
                    </ol>
                `;
            } else {
                statusDiv.className = 'result error';
                statusDiv.innerHTML = `
                    <h3>⚠️ SYSTEM ISSUES FOUND</h3>
                    <p><strong>Database:</strong> ${testResults.database ? '✅ Connected' : '❌ Failed'}</p>
                    <p><strong>Authentication:</strong> ${testResults.auth ? '✅ Working' : '❌ Failed'}</p>
                    <p><strong>Registration:</strong> ${testResults.registration ? '✅ Working' : '❌ Failed'}</p>
                    <p><strong>Overall Status:</strong> <span class="error">NEEDS ATTENTION</span></p>
                `;
            }
        }
        
        // Run all tests on page load
        window.addEventListener('load', () => {
            setTimeout(() => {
                testDatabase();
                setTimeout(() => {
                    testAuth();
                    setTimeout(() => {
                        testRegistration();
                    }, 1000);
                }, 1000);
            }, 500);
        });
    </script>
</body>
</html>
