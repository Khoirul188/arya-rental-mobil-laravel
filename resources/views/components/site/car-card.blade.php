@props(['car', 'query' => []])
<article {{ $attributes->merge(['class' => 'car']) }}>
  <img src="{{ \App\Support\CarPhoto::url($car) }}" width="360" height="220" loading="lazy" alt="Foto {{ $car->name }}">
  <h3>{{ $car->name }}</h3>
  <x-site.car-spec :car="$car" />
  <p class="price"><b>Rp{{ number_format($car->price_per_day, 0, ',', '.') }}</b> /PER HARI</p>
  <a class="btn car-btn" href="{{ route('fleet.show', ['car' => $car->slug] + $query) }}">Pesan</a>
</article>
