<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Welcome</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f3f4f6;
        }
        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .card {
            background-color: #ffffff;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
            border: 1px solid #e5e7eb;
            text-align: center; /* Center everything inside the card */
        }
        .logo-container {
            display: flex;
            flex-direction: column; /* stack vertically */
            align-items: center;    /* center horizontally */
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .logo-container img {
            height: 48px;
            width: 48px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .text-title {
            font-size: 1.125rem;
            font-weight: bold;
            color: #1f2937;
        }
        .text-subtitle {
            font-size: 1rem;
            font-weight: 600;
            color: #4b5563;
        }
        .button-container {
            text-align: center;
        }
        .pos-button {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color: #2563eb;
            color: white;
            font-weight: 600;
            border-radius: 0.5rem;
            text-decoration: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease;
        }
        .pos-button:hover {
            background-color: #1e40af;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="logo-container">
            <img src="{{ asset('images/LSP-MPC.jpg') }}" alt="POS Logo" fetchpriority="high" />
            <div class="text-title">Loon Service Providers</div>
            <div class="text-subtitle">Multi-Purpose Cooperative</div>
        </div>
        <div class="button-container">
            <a href="{{ url('/loon') }}" class="pos-button">Proceed to POS</a>
        </div>
    </div>
</div>
</body>
</html>
