<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profile</title>
</head>

<body>

<h1>Profile</h1>

<div id="loading">
    Memeriksa status login...
</div>

<div id="profile" style="display: none;">
    <p>
        <strong>ID:</strong>
        <span id="user-id"></span>
    </p>

    <p>
        <strong>Nama:</strong>
        <span id="user-name"></span>
    </p>

    <p>
        <strong>Email:</strong>
        <span id="user-email"></span>
    </p>

    <p>
        <strong>Role:</strong>
        <span id="user-role"></span>
    </p>

    <button onclick="logout()">
        Logout
    </button>
</div>

<script>
    async function checkLogin() {
        const token = localStorage.getItem('api_token');

        if (!token) {
            window.location.href = '/login';
            return;
        }

        try {
            const response = await fetch('/api/profile', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Token tidak valid.');
            }

            const user = data.data;

            document.getElementById('user-id').textContent = user.id;
            document.getElementById('user-name').textContent = user.name;
            document.getElementById('user-email').textContent = user.email;
            document.getElementById('user-role').textContent = user.role;

            document.getElementById('loading').style.display = 'none';
            document.getElementById('profile').style.display = 'block';

        } catch (error) {

            console.error(error);

            localStorage.removeItem('api_token');

            window.location.href = '/login';
        }
    }

    async function logout() {
        const token = localStorage.getItem('api_token');

        if (!token) {
            window.location.href = '/login';
            return;
        }

        try {
            await fetch('/api/logout', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });

        } catch (error) {
            console.error(error);

        } finally {
            localStorage.removeItem('api_token');

            window.location.href = '/test/login';
        }
    }

    checkLogin();
</script>

</body>
</html>
