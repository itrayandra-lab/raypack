@extends('layouts.admin.auth')

@section('title', 'Authorize Aplikasi - ERP')

@php
    $clientName = $client->name ?: 'Aplikasi MCP';

    $logoUri = $client->logo_uri ?? null;
    $logoUri = is_string($logoUri)
        && filter_var($logoUri, FILTER_VALIDATE_URL)
        && in_array(parse_url($logoUri, PHP_URL_SCHEME), ['http', 'https'], true)
            ? $logoUri
            : null;

    $clientUri = $client->client_uri ?? null;
    $clientUri = is_string($clientUri)
        && filter_var($clientUri, FILTER_VALIDATE_URL)
        && in_array(parse_url($clientUri, PHP_URL_SCHEME), ['http', 'https'], true)
            ? $clientUri
            : null;

    $clientHost = $clientUri ? (parse_url($clientUri, PHP_URL_HOST) ?: $clientUri) : null;
    $state = $request->input('state', '');
@endphp

@section('content')
    <div class="panel-body">
        <h3 class="text-center m-t-0 m-b-20">
            <span><img src="{{ asset('assets/logo.png') }}" alt="logo" height="32"></span>
        </h3>

        <h4 class="text-muted text-center m-t-0 m-b-10">
            <b>Izinkan Aplikasi</b>
        </h4>

        <p class="text-muted text-center m-b-20" style="line-height: 1.55;">
            Aplikasi berikut meminta izin untuk mengakses akun ERP Anda.
        </p>

        <div class="consent-client">
            @if ($logoUri)
                <img src="{{ $logoUri }}" alt="" class="consent-client-logo">
            @else
                <span class="consent-client-logo consent-client-logo-fallback" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                    </svg>
                </span>
            @endif

            <div class="consent-client-info">
                <small class="text-muted">Aplikasi</small>
                <div class="consent-client-name">{{ $clientName }}</div>

                @if ($clientUri)
                    <a href="{{ $clientUri }}" target="_blank" rel="noopener noreferrer" class="consent-client-link">
                        {{ $clientHost }}
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 3h7v7"></path>
                            <path d="M10 14L21 3"></path>
                            <path d="M21 14v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5"></path>
                        </svg>
                    </a>
                @endif
            </div>
        </div>

        <p class="consent-section-title">Aplikasi ini akan dapat</p>

        <ul class="consent-permissions">
            @forelse ($scopes as $scope)
                <li>
                    <svg class="consent-check" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6L9 17l-5-5"></path>
                    </svg>
                    <span>
                        {{ $scope->id === 'mcp:use' ? 'Membaca data formula R&D sesuai hak akses akun ERP Anda.' : $scope->description }}
                    </span>
                </li>
            @empty
                <li>
                    <svg class="consent-check" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6L9 17l-5-5"></path>
                    </svg>
                    <span>Membaca data formula R&D sesuai hak akses akun ERP Anda.</span>
                </li>
            @endforelse
        </ul>

        <div class="consent-user">
            <small class="text-muted">Masuk sebagai</small>
            <div class="consent-user-email">{{ $user->email }}</div>
        </div>

        <div class="alert alert-warning consent-alert m-t-15 m-b-20">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="10" width="16" height="10" rx="2"></rect>
                <path d="M8 10V7a4 4 0 018 0v3"></path>
            </svg>
            <span>Aplikasi ini hanya dapat <strong>membaca</strong> data. Tidak ada akses untuk mengubah atau menghapus data ERP.</span>
        </div>

        <div class="row">
            <div class="col-xs-6">
                <form method="POST" action="{{ route('passport.authorizations.deny') }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="state" value="{{ $state }}">
                    <input type="hidden" name="client_id" value="{{ $client->id }}">
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button type="submit" class="btn btn-default btn-block waves-effect waves-light">
                        Batal
                    </button>
                </form>
            </div>

            <div class="col-xs-6">
                <form method="POST" action="{{ route('passport.authorizations.approve') }}" id="authorizeForm">
                    @csrf
                    <input type="hidden" name="state" value="{{ $state }}">
                    <input type="hidden" name="client_id" value="{{ $client->id }}">
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button type="submit" class="btn btn-primary btn-block waves-effect waves-light" id="authorizeButton">
                        <svg class="consent-spinner" id="loadingSpinner" width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true" style="display: none;">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="3"></circle>
                            <path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                        </svg>
                        <span id="authorizeText">Izinkan</span>
                    </button>
                </form>
            </div>
        </div>

        <p class="consent-note">
            Dengan melanjutkan, Anda menyetujui aplikasi mengakses data sesuai hak akses akun ERP Anda.
            Anda dapat mencabut akses kapan saja.
        </p>
    </div>
@endsection

@push('styles')
    <meta name="color-scheme" content="light">
    <style>
        :root {
            color-scheme: light;
        }

        .consent-client {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding: 12px;
            border: 1px solid #e3e8ef;
            border-radius: 6px;
            background: #fafbfc;
        }

        .consent-client-logo {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            padding: 3px;
            overflow: hidden;
            border: 1px solid #e3e8ef;
            border-radius: 6px;
            background: #ffffff;
            object-fit: contain;
        }

        .consent-client-logo-fallback {
            color: #03a9f4;
        }

        .consent-client-info {
            min-width: 0;
        }

        .consent-client-info small {
            display: block;
            margin-bottom: 1px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .consent-client-name {
            overflow-wrap: anywhere;
            color: #2f3b4c;
            font-size: 15px;
            font-weight: 700;
            line-height: 1.35;
        }

        .consent-client-link {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            max-width: 100%;
            margin-top: 2px;
            overflow-wrap: anywhere;
            color: #03a9f4;
            font-size: 12px;
            text-decoration: none;
        }

        .consent-client-link:hover {
            text-decoration: underline;
        }

        .consent-section-title {
            margin: 0 0 8px;
            color: #8a96a8;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.07em;
            text-transform: uppercase;
        }

        .consent-permissions {
            margin: 0 0 18px;
            padding: 0;
            list-style: none;
        }

        .consent-permissions li {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 9px 0;
            border-bottom: 1px solid #eef1f5;
            color: #4a5666;
            font-size: 13px;
            line-height: 1.5;
        }

        .consent-permissions li:last-child {
            border-bottom: 0;
        }

        .consent-check {
            flex: 0 0 auto;
            margin-top: 3px;
            color: #03a9f4;
        }

        .consent-alert {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .consent-alert svg {
            flex: 0 0 auto;
            margin-top: 1px;
        }

        .consent-spinner {
            animation: consent-spin 0.8s linear infinite;
            margin-right: 2px;
        }

        @keyframes consent-spin {
            to {
                transform: rotate(360deg);
            }
        }

        .consent-user {
            padding: 10px 12px;
            border: 1px solid #e3e8ef;
            border-radius: 6px;
            background: #fafbfc;
        }

        .consent-user small {
            display: block;
            margin-bottom: 2px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .consent-user-email {
            overflow-wrap: anywhere;
            color: #2f3b4c;
            font-size: 13px;
            font-weight: 700;
        }

        .consent-note {
            margin: 18px 0 0;
            color: #8a96a8;
            font-size: 11.5px;
            line-height: 1.5;
            text-align: center;
        }

        @media (max-width: 480px) {
            .consent-client {
                align-items: flex-start;
            }

            .consent-permissions li {
                font-size: 12.5px;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('authorizeForm');
            const button = document.getElementById('authorizeButton');
            const label = document.getElementById('authorizeText');
            const spinner = document.getElementById('loadingSpinner');

            if (!form || !button || !label || !spinner) {
                return;
            }

            form.addEventListener('submit', function () {
                button.disabled = true;
                label.textContent = 'Mengizinkan...';
                spinner.style.display = 'inline-block';
            });
        });
    </script>
@endpush
