<!doctype html>
<html lang="en">
<body>
    <h1>Discover {{ $name }}</h1>
    @if ($imageUrl)
        <p><img src="{{ $imageUrl }}" alt="{{ $name }}" width="320"></p>
    @endif
    <p>EGP {{ $price }}</p>
    <p><a href="{{ $productUrl }}">View product</a></p>
    <p><a href="{{ $unsubscribeUrl }}">Unsubscribe</a></p>
</body>
</html>
