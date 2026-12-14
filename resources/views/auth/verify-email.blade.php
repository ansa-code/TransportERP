@extends('layouts.app')

@section('content')

<div style="
    max-width: 650px;
    margin: 50px auto;
    background: #ffffff;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.07);
    text-align: center;
">

    <div style="
        width: 65px;
        height: 65px;
        margin: 0 auto 20px;
        background: #e8f1ff;
        color: #163b78;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 30px;
    ">
        ✉
    </div>

    <h2 style="
        color: #1d3557;
        font-size: 24px;
        margin-bottom: 15px;
    ">
        Verify Your Email Address
    </h2>

    <p style="
        color: #64748b;
        font-size: 15px;
        line-height: 1.7;
        margin-bottom: 20px;
    ">
        Your email address has not been verified yet.
        Please check your inbox and click the verification
        link sent to your registered email address.
    </p>

    <div style="
        background: #f4f6f9;
        padding: 14px;
        border-radius: 8px;
        margin-bottom: 22px;
        color: #1d3557;
        font-weight: 600;
    ">
        {{ Auth::user()->email }}
    </div>

    @if (session('resent'))
        <div class="success-message">
            A new verification link has been sent to your email.
        </div>
    @endif

    @if (session('status'))
        <div class="success-message">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="error-message">
            {{ $errors->first() }}
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('verification.send') }}"
    >
        @csrf

        <button
            type="submit"
            style="
                background: #163b78;
                color: white;
                border: none;
                padding: 12px 25px;
                border-radius: 8px;
                font-size: 14px;
                font-weight: 700;
                cursor: pointer;
            "
        >
            Resend Verification Email
        </button>

    </form>

    <p style="
        color: #94a3b8;
        font-size: 12px;
        margin-top: 22px;
    ">
        If you cannot find the email, please check your spam folder.
    </p>

</div>

@endsection