
<!DOCTYPE html>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Griya Kinasih</title>

    <!-- Font Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- CSS melalui Vite -->
    @vite('resources/css/app.css')
</head>
<body>
    <div class="LOGIN">
        <div class="container">
            <header class="header">
                <div class="NAVBAR">
                    <div class="div">
                        <div class="div-2">
                            <div class="frame">
                                <div class="group">
                                    <div class="GRIYA-KINASIH">
                                        GRIYA<br>
                                        KINASIH
                                    </div>
                                    <img
                                        class="LOGO-GRIYA-KINASIH"
                                        src="{{ asset('img/LOGO-GRIYA-KINASIH-1.png') }}"
                                        alt="Logo Griya Kinasih"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="navigation">
                            <div class="link">
                                <div class="text-wrapper">Beranda</div>
                            </div>
                            <div class="link">
                                <div class="text-wrapper">Properti</div>
                            </div>
                            <div class="link">
                                <div class="text-wrapper">Kontak</div>
                            </div>
                        </div>

                        <div class="div-2">
                            <a href="{{ route('login') }}">
                                <div class="login">
                                    <div class="text-wrapper-2">Login</div>
                                </div>
                            </a>

                            <div class="div-wrapper">
                                <div class="text-wrapper-3">Daftar</div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="main-content">
                <div class="container-wrapper">
                    <div class="container-2">
                        <div class="div-wrapper-2">
                            <div class="text-wrapper-4">
                                Login ke Griya Kinasih
                            </div>
                        </div>

                        <div class="paragraph">
                            <p class="p">
                                Masuk untuk melanjutkan ke layanan Griya Kinasih.
                            </p>
                        </div>

                        <div class="container-3">
                            <div class="div-wrapper-2">
                                <div class="text-wrapper-5">Email</div>
                            </div>

                            <div class="email">
                                <input
                                    type="email"
                                    class="login-input"
                                    name="email"
                                    placeholder="nama@gmail.com"
                                    autocomplete="email"
                                >
                            </div>
                        </div>

                        <div class="container-3">
                            <div class="div-wrapper-2">
                                <div class="text-wrapper-5">Password</div>
                            </div>

                            <div class="password-input">
                                <div class="frame-3">
                                    <input
                                        type="password"
                                        id="password"
                                        class="login-input"
                                        name="password"
                                        placeholder="Masukkan password"
                                        autocomplete="current-password"
                                    >

                                    <button
                                        type="button"
                                        id="togglePassword"
                                        class="password-toggle"
                                        aria-label="Tampilkan password"
                                    >
                                        <img
                                            src="{{ asset('img/frame.svg') }}"
                                            alt=""
                                        >
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="login-wrapper">
                            <button type="button" class="login-2">
                                <span class="text-wrapper-3">Login</span>
                            </button>
                        </div>

                        <div class="paragraph-2">
                            <p class="text-wrapper-8">
                                --------------------- atau masuk dengan ---------------------
                            </p>
                        </div>

                        <div class="frame-4">
                            <div class="social-icon-wrapper">
                                <img
                                    class="social-icon"
                                    src="{{ asset('img/social-icon.svg') }}"
                                    alt="Login sosial"
                                >
                            </div>

                            <div class="social-icon-wrapper">
                                <img
                                    class="social-icon"
                                    src="{{ asset('img/image.svg') }}"
                                    alt="Login dengan akun lain"
                                >
                            </div>
                        </div>

                        <div class="frame-wrapper">
                            <div class="frame-5">
                                <div class="text-wrapper-8">
                                    Belum punya akun?
                                </div>
                                <div class="text-wrapper-9">
                                    Daftar sekarang
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="group-2">
            <div class="rectangle"></div>

            <div class="GRIYA-KINASIH-2">
                GRIYA<br>
                KINASIH
            </div>

            <img
                class="LOGO-GRIYA-KINASIH-2"
                src="{{ asset('img/LOGO-GRIYA-KINASIH-3.png') }}"
                alt="Logo Griya Kinasih"
            >

            <p class="text-wrapper-10">
                Griya Kinasih merupakan tempat penyewaan properti di Brebes
                yang menyediakan pilihan kos dan ruko. Setiap properti
                dilengkapi dengan informasi mengenai fasilitas, harga,
                lokasi, dan ketersediaan unit untuk membantu Anda menemukan
                tempat yang sesuai dengan kebutuhan.
            </p>

            <p class="text-wrapper-11">
                © Copyright 2026. All Rights Reserved.
            </p>

            <div class="text-wrapper-12">VIEW MORE</div>
            <div class="text-wrapper-13">Contact Us</div>

            <img
                class="map-pin"
                src="{{ asset('img/map-pin.svg') }}"
                alt="Lokasi"
            >

            <img
                class="phone"
                src="{{ asset('img/phone.svg') }}"
                alt="Telepon"
            >

            <img
                class="email-2"
                src="{{ asset('img/email.svg') }}"
                alt="Email"
            >

            <img
                class="panah"
                src="{{ asset('img/panah.svg') }}"
                alt="Lihat selengkapnya"
            >
        </div>
    </div>
{{--    <script>--}}
{{--        const password = document.getElementById('password');--}}
{{--        const toggle = document.getElementById('togglePassword');--}}

{{--        toggle.addEventListener('click', function () {--}}
{{--            const isPassword = password.type === 'password';--}}

{{--            password.type = isPassword ? 'text' : 'password';--}}

{{--            toggle.setAttribute(--}}
{{--                'aria-label',--}}
{{--                isPassword ? 'Sembunyikan password' : 'Tampilkan password'--}}
{{--            );--}}
{{--        });--}}
{{--    </script>--}}
</body>
</html>
