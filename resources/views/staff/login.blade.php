@extends('layouts.app')

@section('content')
    <!-- <link rel="preconnect" href="https://fonts.bunny.net"> -->
    <!-- <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet" /> -->

    <style>
        main.container {
            max-width: none;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .staff-login-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(320px, 1.15fr) minmax(320px, .85fr);
            background: #edf0f5;
            color: #0f1726;
            font-family: "Manrope", "Segoe UI", system-ui, sans-serif;
        }
        .staff-login-hero {
            padding: clamp(2.3rem, 6vw, 4.8rem);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .hero-chip {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .42rem .75rem;
            border-radius: 999px;
            border: 1px solid rgba(122, 144, 192, .42);
            background: rgba(255, 255, 255, .76);
            color: #334968;
            font-size: .79rem;
            font-weight: 700;
            letter-spacing: .03em;
            text-transform: uppercase;
            width: fit-content;
            margin-bottom: 1rem;
        }
        .hero-dot {
            width: .55rem;
            height: .55rem;
            border-radius: 50%;
            background: #2e58f4;
            box-shadow: 0 0 0 4px rgba(62, 96, 226, .16);
        }
        .staff-login-hero h1 {
            margin: 0;
            font-size: clamp(2.1rem, 6.5vw, 4.9rem);
            line-height: .98;
            letter-spacing: -.045em;
            font-weight: 800;
            color: #0c1322;
        }
        .hero-subtitle {
            margin: 1rem 0 0;
            max-width: 34rem;
            font-size: 1rem;
            line-height: 1.65;
            color: #3c516f;
        }
        .hero-grid {
            margin: 1.7rem 0 0;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
            max-width: 36rem;
        }
        .hero-point {
            border: 1px solid rgba(161, 183, 220, .62);
            background: rgba(255, 255, 255, .74);
            border-radius: 1rem;
            padding: .82rem .95rem;
            font-size: .84rem;
            color: #2e4461;
            font-weight: 600;
        }
        .staff-login-panel {
            padding: clamp(1.3rem, 4vw, 3rem);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .staff-login-card {
            width: min(100%, 470px);
            border-radius: 1.25rem;
            border: 1px solid rgba(171, 188, 217, .72);
            background: rgba(251, 252, 255, .92);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 24px 40px rgba(18, 31, 58, .12);
            padding: clamp(1.25rem, 2.8vw, 2rem);
        }
        .staff-login-card h2 {
            margin: 0;
            font-size: clamp(1.3rem, 2.6vw, 1.7rem);
            font-weight: 800;
            letter-spacing: -.02em;
            color: #0d1423;
        }
        .card-copy {
            margin: .45rem 0 0;
            color: #4e6180;
            font-size: .9rem;
            line-height: 1.5;
        }
        .staff-login-form {
            margin-top: 1.1rem;
        }
        .field-label {
            margin: .8rem 0 .34rem;
            display: block;
            font-size: .73rem;
            font-weight: 800;
            color: #435b7c;
            letter-spacing: .05em;
            text-transform: uppercase;
        }
        .field-input {
            width: 100%;
            border: 1.5px solid #c6d3ea;
            background: rgba(243, 247, 255, .95);
            color: #101a2b;
            border-radius: .84rem;
            padding: .72rem .86rem;
            font-size: .95rem;
            font-family: inherit;
            outline: none;
            transition: border-color .16s ease, box-shadow .16s ease, background .16s ease;
        }
        .field-input:focus {
            border-color: #2e58f4;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(46, 88, 244, .12);
        }
        .field-error {
            margin: .36rem 0 0;
            color: #b42318;
            font-size: .78rem;
            font-weight: 600;
        }
        .remember-row {
            margin-top: .8rem;
            display: flex;
            align-items: center;
            gap: .54rem;
            color: #344a67;
            font-size: .86rem;
            font-weight: 600;
        }
        .remember-row input[type="checkbox"] {
            width: auto;
            accent-color: #2e58f4;
            margin: 0;
        }
        .signin-btn {
            margin-top: 1rem;
            width: 100%;
            border: none;
            border-radius: .88rem;
            min-height: 48px;
            background: #0b1425;
            color: #f7f9ff;
            font-size: .97rem;
            font-weight: 800;
            letter-spacing: .01em;
            cursor: pointer;
            box-shadow: 0 14px 24px rgba(10, 20, 36, .24);
            transition: transform .16s ease, box-shadow .16s ease, filter .16s ease;
        }
        .signin-btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.08);
            box-shadow: 0 16px 26px rgba(10, 20, 36, .2);
        }
        .signin-btn:active {
            transform: translateY(0);
        }
        .card-note {
            margin: .85rem 0 0;
            color: #607392;
            font-size: .79rem;
            line-height: 1.45;
        }
        @media (max-width: 920px) {
            .staff-login-page {
                grid-template-columns: 1fr;
            }
            .staff-login-hero {
                padding-bottom: 1rem;
            }
            .hero-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        @media (max-width: 620px) {
            .hero-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <section class="staff-login-page">
        <aside class="staff-login-hero">
            <span class="hero-chip">
                <svg width="18" height="18" viewBox="0 0 42 42" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M9 13 30 3c4-2 8 4 4 7L15 21c-5 3-10-5-6-8Z" fill="#05070a"/>
                    <path d="M7 27 24 18c4-2 8 4 4 7L12 35c-5 3-10-5-5-8Z" fill="#05070a" opacity=".9"/>
                    <circle cx="28" cy="34" r="4" fill="#05070a"/>
                </svg>
                VISIORA ICIS
            </span>
            <h1>Secure<br>Console Login</h1>
            <p class="hero-subtitle">
                Sign in to manage watchlist enrollment, live recognition, alert review, and audit-ready investigation records.
            </p>
            <div class="hero-grid">
                <div class="hero-point">Live recognition review</div>
                <div class="hero-point">Watchlist enrollment</div>
                <div class="hero-point">Face detection</div>
                <div class="hero-point">Audit-friendly operations</div>
            </div>
        </aside>

        <div class="staff-login-panel">
            <div class="staff-login-card">
                <h2>Welcome Back</h2>
                <p class="card-copy">Use your VISIORA credentials to access the investigation console.</p>

                <form method="POST" action="{{ route('staff.login.submit') }}" class="staff-login-form">
                    @csrf

                    <label for="email" class="field-label">Email Address</label>
                    <input
                        id="email"
                        class="field-input"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        required
                    >
                    @error('email')
                        <p class="field-error">{{ $message }}</p>
                    @enderror

                    <label for="password" class="field-label">Password</label>
                    <div style="position: relative;">
                        <input
                            id="password"
                            class="field-input"
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            style="padding-right: 40px;"
                            required
                        >
                        <button type="button" id="togglePassword" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #607392; padding: 0;">
                            <svg id="eyeIcon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror

                    <label class="remember-row">
                        <input type="checkbox" name="remember" value="1">
                        Remember me on this workstation
                    </label>

                    <button type="submit" class="signin-btn">Sign In to VISIORA</button>
                </form>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordField = document.getElementById('password');
            let timeoutId = null;

            togglePassword.addEventListener('click', function() {
                // If it's already text, hide it immediately
                if (passwordField.type === 'text') {
                    passwordField.type = 'password';
                    clearTimeout(timeoutId);
                    return;
                }

                // Show it
                passwordField.type = 'text';

                // Hide it after 3 seconds
                timeoutId = setTimeout(() => {
                    passwordField.type = 'password';
                }, 3000);
            });
        });
    </script>
@endsection
