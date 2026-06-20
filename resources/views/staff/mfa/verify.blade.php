@extends('layouts.app')

@section('content')
    <!-- <link rel="preconnect" href="https://fonts.bunny.net"> -->
    <!-- <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet" /> -->

    <style>
        main.container { max-width: none; margin: 0; padding: 0; min-height: 100vh; }
        .mfa-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #edf0f5;
            color: #0f1726;
            font-family: "Manrope", "Segoe UI", system-ui, sans-serif;
            padding: 1rem;
        }
        .mfa-card {
            width: min(100%, 460px);
            border-radius: 1.25rem;
            border: 1px solid rgba(171, 188, 217, .72);
            background: rgba(251, 252, 255, .92);
            backdrop-filter: blur(10px);
            box-shadow: 0 24px 40px rgba(18, 31, 58, .12);
            padding: clamp(1.25rem, 3vw, 2.5rem);
            text-align: center;
        }
        .mfa-card h2 {
            margin: 0;
            font-size: clamp(1.4rem, 2.6vw, 1.8rem);
            font-weight: 800;
            letter-spacing: -.02em;
            color: #0d1423;
        }
        .card-copy {
            margin: .6rem auto 1.5rem;
            color: #4e6180;
            font-size: .95rem;
            line-height: 1.5;
            max-width: 90%;
        }
        .mfa-icon {
            width: 64px;
            height: 64px;
            background: #e6ebf4;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: #2e58f4;
        }
        .mfa-form {
            text-align: left;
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
            padding: .85rem .86rem;
            font-size: 1.4rem;
            font-family: monospace;
            letter-spacing: 6px;
            text-align: center;
            outline: none;
            transition: border-color .16s ease, box-shadow .16s ease;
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
            text-align: center;
        }
        .verify-btn {
            margin-top: 1.5rem;
            width: 100%;
            border: none;
            border-radius: .88rem;
            min-height: 52px;
            background: #0b1425;
            color: #f7f9ff;
            font-size: 1rem;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 14px 24px rgba(10, 20, 36, .24);
            transition: transform .16s ease, filter .16s ease;
        }
        .verify-btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.08);
        }
        .logout-link {
            display: block;
            margin-top: 1.2rem;
            font-size: .85rem;
            font-weight: 600;
            color: #4e6180;
            text-decoration: none;
            transition: color .2s;
        }
        .logout-link:hover {
            color: #b42318;
        }
    </style>

    <section class="mfa-page">
        <div class="mfa-card">
            <div class="mfa-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            
            <h2>Two-Factor Authentication</h2>
            <p class="card-copy">Enter the 6-digit code from your authenticator app to continue.</p>

            <form method="POST" action="{{ route('mfa.verify') }}" class="mfa-form">
                @csrf
                <label for="totp_code" class="field-label">Authentication Code</label>
                <input
                    id="totp_code"
                    class="field-input"
                    type="text"
                    name="totp_code"
                    placeholder="------"
                    maxlength="6"
                    required
                    autofocus
                    autocomplete="one-time-code"
                >
                @error('totp_code')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <button type="submit" class="verify-btn">Verify Identity</button>
            </form>

            <form method="POST" action="{{ route('staff.logout') }}" id="logout-form" style="display: none;">
                @csrf
            </form>
            <a href="#" class="logout-link" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                Cancel and Log Out
            </a>
        </div>
    </section>
@endsection
