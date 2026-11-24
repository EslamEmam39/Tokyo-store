<!doctype html>
<html lang="en">
<head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Unsubscribe</title></head>
<body>
    <h1>Unsubscribe from newsletter</h1>
    <p>Confirm to stop receiving product emails.</p>
    <form method="post" action="{{ request()->fullUrl() }}">
        @csrf
        <button type="submit">Unsubscribe</button>
    </form>
</body>
</html>
