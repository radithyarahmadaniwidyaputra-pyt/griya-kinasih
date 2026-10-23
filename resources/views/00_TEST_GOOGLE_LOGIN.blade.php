<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta
        name="referrer"
        content="no-referrer-when-downgrade">

    <title>Google Login</title>

    <script
        src="https://accounts.google.com/gsi/client"
        async
        defer>
    </script>
</head>

<body>

<h1>Login</h1>

<p>Silakan login menggunakan akun Google.</p>

<!-- Google Identity Services -->
<div
    id="g_id_onload"
    data-client_id="{{ config('services.google.client_id') }}"
    data-callback="handleGoogleLogin"
    data-auto_prompt="false">
</div>

<!-- Google Login Button -->
<div
    class="g_id_signin"
    data-type="standard"
    data-size="large"
    data-theme="outline"
    data-text="signin_with"
    data-shape="rectangular">
</div>

<p id="message"></p>


<script>
    window.handleGoogleLogin = async function (response) {

        const message = document.getElementById('message');

        message.textContent = 'Sedang melakukan login...';

        try {

            const result = await fetch('/api/auth/google', {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },

                body: JSON.stringify({
                    token: response.credential
                })
            });

            const data = await result.json();

            if (!result.ok) {
                throw new Error(
                    data.message || 'Login gagal.'
                );
            }

            localStorage.setItem(
                'api_token',
                data.data.token
            );

            window.location.href = '/test/profile';

        } catch (error) {

            console.error(error);

            message.textContent = error.message;
        }
    };
</script>

</body>

</html>
