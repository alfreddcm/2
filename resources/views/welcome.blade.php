<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Attandance</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 0;">
    <div style="max-width: 350px; margin: 60px auto; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); padding: 32px;">
        <div style="text-align: center; margin-bottom: 24px;">
            <!-- Logo placeholder -->
            <img src="https://img.icons8.com/ios-filled/100/000000/qr-code.png" alt="QR Attendance Logo" style="width: 64px; height: 64px; margin-bottom: 8px;">
            <h2 style="margin: 0; font-size: 1.5em; color: #222;">QR Attendance System</h2>
        </div>
        @if($errors->has('login'))
            <div style="color: #e74c3c; background: #fdecea; padding: 10px; border-radius: 4px; margin-bottom: 16px; text-align: center;">
                {{ $errors->first('login') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div style="margin-bottom: 16px;">
                <label for="username" style="display: block; margin-bottom: 6px; color: #555;">Username</label>
                <input type="text" id="username" name="username" required autofocus style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
            </div>
            <div style="margin-bottom: 20px;">
                <label for="password" style="display: block; margin-bottom: 6px; color: #555;">Password</label>
                <input type="password" id="password" name="password" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
            </div>
            <button type="submit" style="width: 100%; background: #3498db; color: #fff; padding: 12px; border: none; border-radius: 4px; font-size: 1em; cursor: pointer;">
                Login
            </button>
        </form>
    </div>
</body>
</html>