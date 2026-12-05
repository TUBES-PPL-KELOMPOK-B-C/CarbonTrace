<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin | CarbonTrace</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f1f6f2;
            font-family: Arial, sans-serif;
        }
        .login-box {
            width: 90%;
            max-width: 420px;
            padding: 35px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 25px #00000012;
        }
        h1 { color: #167346; margin-top: 0; }
        label { display: block; margin: 18px 0 7px; font-weight: bold; }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d5ded8;
            border-radius: 7px;
        }
        button {
            width: 100%;
            padding: 13px;
            margin-top: 24px;
            background: #168653;
            color: white;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
        }
        .error { color: #b42318; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>CarbonTrace</h1>
        <p>Masuk ke Manajemen Artikel Edukasi</p>

        @if($errors->any())
            <div class="error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login.process') }}" method="POST">
            @csrf

            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="Masukkan email"
                required>

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                required>

            <button type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>
