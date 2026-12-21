<x-layouts.site :site="$site">
      <div class="hero" id="beranda">
        <div class="wrap">
          <div class="reveal">
            <p class="lead">Rencanakan perjalananmu</p>
            <h1><em>Sewa hemat di</em>rental mobil kami</h1>
            <p class="desc">Pilih mobil yang sesuai, tentukan jadwal, lalu ajukan pemesanan tanpa perlu membuat akun.
            </p>
            <div class="actions"><a class="btn" href="#cari">Pesan Mobil</a><a class="btn dark"
                href="#tentang">Selengkapnya</a></div>
          </div>
          <div class="reveal"><img class="heroimg" src="{{ asset('images/hero-innova.webp') }}" width="2688" height="1512"
              alt="Mobil rental Arya Rental"></div>
        </div>
      </div>

      <div class="wrap" id="cari">
        <form class="booking reveal" id="search-form" action="{{ route('fleet') }}" method="get" data-search novalidate>
          <div class="booking-head">
            <h2>Cari Mobil</h2>
            <span>Pilih jadwal mulai, selesai, dan jenis layanan</span>
          </div>
          <div class="field"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M16 2v3" />
              <path d="M17 15.5v1.7l1 .625" />
              <path d="M21 8.936V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.935" />
              <path d="M3 9h9.873" />
              <path d="M8 2v3" />
              <circle cx="17" cy="17" r="5" />
            </svg>
            <div class="field-in"><label for="s-start">Tanggal &amp; Jam Mulai</label><input id="s-start" name="mulai"
                type="datetime-local" min="{{ now()->format('Y-m-d\TH:i') }}" required></div>
          </div>
          <div class="field"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="12" r="10" />
              <path d="M12 6v6l4 2" />
            </svg>
            <div class="field-in"><label for="s-end">Tanggal &amp; Jam Selesai</label><input id="s-end" name="selesai"
                type="datetime-local" min="{{ now()->format('Y-m-d\TH:i') }}" required></div>
          </div>
          <div class="field"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <div class="field-in"><label for="s-service">Jenis Layanan</label><select id="s-service" name="layanan">
                <option value="self_drive">Lepas kunci</option>
                <option value="with_driver">Dengan sopir</option>
              </select></div>
          </div>
          <p class="msg" id="search-msg" role="status"></p>
          <button class="btn" type="submit">Cari Mobil</button>
        </form>
      </div>

      <section id="tentang">
        <div class="wrap">
          <div class="intro reveal">
            <div>
              <p class="sub">Kenali Arya Rental</p>
              <h2>Teman setia<br>perjalananmu</h2>
            </div>
            <div>
              <h3>Armada Terawat</h3>
              <p>Setiap unit diperiksa rutin sebelum berangkat agar kondisi mesin, kabin, dan kelengkapan selalu siap
                jalan.</p>
            </div>
            <div>
              <h3>Proses Mudah</h3>
              <p>Pilih mobil yang sesuai, tentukan jadwal, lalu kirim form pemesanan singkat tanpa perlu membuat akun.
              </p>
            </div>
          </div>
          <div class="photos reveal">
            <figure><img class="a1" src="{{ asset('images/reborn-ireng-std.webp') }}" width="2304" height="1728"
                alt="Toyota Innova Reborn Arya Rental"></figure>
            <figure><img class="a2" src="{{ asset('images/toyota-fortuner-ireng.webp') }}" width="2304" height="1728"
                alt="Toyota Fortuner Arya Rental"></figure>
          </div>
          <blockquote class="quote reveal"><span class="mark" aria-hidden="true">&rdquo;</span>
            <p>{{ $site['owner_quote'] }}</p><cite>{{ $site['owner_name'] }} &ndash; Pemilik {{ $site['name'] }}</cite>
          </blockquote>
        </div>
      </section>

      <section id="gallery">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">Lihat Armada Kami</p>
            <h2>Kendaraan yang tersedia</h2>
          </div>
          <div class="cars">
            @forelse ($cars as $car)
              <x-site.car-card :car="$car" class="reveal" />
            @empty
              <p>Belum ada armada yang ditampilkan.</p>
            @endforelse
          </div>
          <div class="center"><a class="btn" href="{{ route('fleet') }}">Lihat Semua Armada</a></div>
        </div>
      </section>

      <section id="layanan">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">Pilihan Layanan</p>
            <h2>Dua cara menyewa</h2>
          </div>
          <div class="modes reveal">
            <article class="mode">
              <div class="mode-top">
                <span class="mode-ic"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="7.5" cy="15.5" r="4.5" />
                    <path d="m21 2-9.6 9.6" />
                    <path d="m15.5 7.5 3 3L22 7l-3-3" />
                  </svg></span>
                <h3>Lepas Kunci</h3>
              </div>
              <p>Anda yang menyetir sendiri dengan keleluasaan penuh mengatur rute dan waktu perjalanan. Cocok untuk
                keperluan pribadi, acara keluarga, atau liburan santai.</p>
              <a class="more link-btn" href="{{ route('fleet', ['layanan' => 'self_drive']) }}">Cari armada lepas kunci <svg
                  class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M5 12h14" />
                  <path d="m12 5 7 7-7 7" />
                </svg></a>
            </article>
            <article class="mode">
              <div class="mode-top">
                <span class="mode-ic"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M19 8v6" />
                    <path d="M22 11h-6" />
                  </svg></span>
                <h3>Dengan Sopir</h3>
              </div>
              <p>Duduk santai sementara sopir berpengalaman kami mengantar hingga tujuan. Cocok untuk perjalanan dinas,
                tamu bisnis, dan agenda penting.</p>
              <a class="more link-btn" href="{{ route('fleet', ['layanan' => 'with_driver']) }}">Cari armada dengan sopir <svg
                  class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M5 12h14" />
                  <path d="m12 5 7 7-7 7" />
                </svg></a>
            </article>
          </div>

          <div class="head reveal">
            <p class="sub">Butuh Tambahan Juga?</p>
            <h2>Layanan tambahan</h2>
          </div>
          <div class="addons">
            <div class="addon reveal"><span class="blob-ic"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="6" y="2" width="12" height="20" rx="2" ry="2" />
                  <path d="M12 18h.01" />
                </svg></span>
              <h3>Holder Ponsel</h3>
              <p>Navigasi lebih nyaman selama di perjalanan.</p>
            </div>
            <div class="addon reveal"><span class="blob-ic"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2z" />
                  <path d="M21 16v2a4 4 0 0 1-4 4h-5" />
                </svg></span>
              <h3>Bantuan Darurat</h3>
              <p>Hubungi tim kami saat ada kendala di jalan.</p>
            </div>
            <div class="addon reveal"><span class="blob-ic"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5" />
                  <path d="M15 12h.01" />
                  <path
                    d="M19.38 6.813A9 9 0 0 1 20.8 10.2a2 2 0 0 1 0 3.6 9 9 0 0 1-17.6 0 2 2 0 0 1 0-3.6A9 9 0 0 1 12 3c2 0 3.5 1.1 3.5 2.5s-.9 2.5-2 2.5c-.8 0-1.5-.4-1.5-1" />
                  <path d="M9 12h.01" />
                </svg></span>
              <h3>Kursi Anak</h3>
              <p>Tambahan kenyamanan untuk perjalanan keluarga.</p>
            </div>
          </div>
        </div>
      </section>

      <section class="why">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">Kenapa Memilih Kami</p>
            <h2>Sewa mobil tanpa ribet</h2>
          </div>
          <ul class="ring reveal">
            <li class="core"><b>Nilai Utama</b>Yang kami jaga di setiap perjalanan</li>
            <li class="node left" style="left:30.71%;top:12.13%"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
              </svg><span>Pilihan Armada</span></li>
            <li class="node right" style="left:69.29%;top:12.13%"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
              </svg><span>Kondisi Mobil Tercatat</span></li>
            <li class="node right" style="left:91.41%;top:40.44%"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
              </svg><span>Tanpa Buat Akun</span></li>
            <li class="node right" style="left:83.03%;top:76.75%"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
              </svg><span>Pembayaran Fleksibel</span></li>
            <li class="node bottom" style="left:50.00%;top:92.50%"><svg class="i" viewBox="0 0 24 24"
                aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
              </svg><span>Sewa Fleksibel</span></li>
            <li class="node left" style="left:16.97%;top:76.75%"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
              </svg><span>Jadwal Terkontrol</span></li>
            <li class="node left" style="left:8.59%;top:40.44%"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 6 9 17l-5-5" />
              </svg><span>Booking Cepat</span></li>
          </ul>
        </div>
      </section>

      @if ($promos->isNotEmpty())
      <section class="promo-section" id="promo">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">Promo</p>
            <h2>Penawaran yang sedang berlaku</h2>
          </div>
          <div class="promo-grid">
            @foreach ($promos as $promo)
              <article class="promo-card reveal">
                <div class="promo-media">
                  @if ($promo->image_path)
                    <img src="{{ \App\Support\Media::url($promo->image_path) }}" alt="Promo {{ $promo->title }}" loading="lazy">
                  @else
                    <div class="promo-fallback" aria-hidden="true"><small>PROMO</small><span>{{ $promo->discountLabel() }}</span></div>
                  @endif
                </div>
                <div class="promo-body">
                  <span class="off">{{ $promo->discountLabel() }}</span>
                  <h3>{{ $promo->title }}</h3>
                  @if ($promo->description)<p>{{ $promo->description }}</p>@endif
                  <span class="code" aria-label="Kode promo">{{ $promo->code }}</span>
                  <small>Berlaku sampai {{ $promo->ends_at->format('d/m/Y') }}. Masukkan kode saat memesan.</small>
                </div>
              </article>
            @endforeach
          </div>
        </div>
      </section>
      @endif

      @if ($testimonials->isNotEmpty())
      <section class="testi">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">Testimoni</p>
            <h2>Apa kata pelanggan kami</h2>
          </div>
          <div class="avatar-wrap">
            @foreach ($testimonials as $testimonial)
              <div class="avatar" @if (! $loop->first) hidden @endif>
                @if ($testimonial->photo_path)
                  <img src="{{ \App\Support\Media::url($testimonial->photo_path) }}" alt="Foto {{ $testimonial->customer_name }}" loading="lazy">
                @else
                  <svg viewBox="0 0 24 24" role="img" aria-label="Avatar {{ $testimonial->customer_name }}"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1z"/></svg>
                @endif
              </div>
            @endforeach
          </div>
          <div class="slider"><span class="mark" aria-hidden="true">&ldquo;</span>
            <div>
              @foreach ($testimonials as $testimonial)
                <p class="slide" @if (! $loop->first) hidden @endif>{{ $testimonial->content }}<br><span class="stars" role="img" aria-label="{{ $testimonial->rating }} dari 5 bintang">{{ str_repeat('★', $testimonial->rating) }}<span class="off">{{ str_repeat('★', 5 - $testimonial->rating) }}</span></span><br><b>{{ $testimonial->customer_name }}</b></p>
              @endforeach
            </div><span class="mark" aria-hidden="true">&rdquo;</span>
          </div>
          <div class="dots">
            @foreach ($testimonials as $testimonial)
              <button type="button" aria-label="Testimoni {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif></button>
            @endforeach
          </div>
        </div>
      </section>
      @endif

      <section class="terms-section" id="ketentuan">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">Ketentuan</p>
            <h2>Ketentuan Umum Rental Mobil</h2>
          </div>
          <div class="terms-grid">
            @foreach (['self_drive' => 'Syarat Sewa Lepas Kunci', 'with_driver' => 'Syarat Sewa Dengan Sopir'] as $type => $title)
              <article class="terms-card reveal">
                <h3>{{ $title }}</h3>
                @foreach (\App\Support\Terms::GROUPS as $group => $label)
                  @if (! empty($terms[$type][$group]))
                    <h4>{{ $label }}</h4>
                    <ul class="terms-list {{ $group }}">
                      @foreach ($terms[$type][$group] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                  @endif
                @endforeach
              </article>
            @endforeach
          </div>
          <article class="terms-card terms-rules reveal">
            <h3>Aturan Waktu dan Pembayaran</h3>
            <ul class="terms-list rules">
              @foreach ($termRules as $rule)<li>{{ $rule }}</li>@endforeach
            </ul>
          </article>
        </div>
      </section>

      @if ($faqs->isNotEmpty())
      <section class="faq-section" id="faq">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">FAQ</p>
            <h2>Frequently Asked Questions</h2>
          </div>
          <div class="faq-list reveal">
            @foreach ($faqs as $faq)
              <details class="faq-item">
                <summary>{{ $faq->question }}</summary>
                <p>{!! nl2br(e($faq->answer)) !!}</p>
              </details>
            @endforeach
          </div>
        </div>
      </section>
      @endif

      <section class="location-section" id="lokasi">
        <div class="wrap">
          <div class="head reveal">
            <p class="sub">Kunjungi Kami</p>
            <h2>Alamat Kantor {{ $site['name'] }}</h2>
          </div>

          <div class="location-layout">
            <div class="location-info reveal">
              <p class="sub">Lokasi Kami</p>
              <h2>Temukan kantor Arya Rental</h2>
              <p>
                Kami siap membantu kebutuhan perjalanan dan
                penyewaan mobil Anda. Silakan kunjungi kantor
                kami atau buka petunjuk arah melalui Google Maps.
              </p>

              <div class="location-address">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" />
                  <circle cx="12" cy="10" r="3" />
                </svg>
                <span>
                  {{ $site['address'] }}
                </span>
              </div>

              <a class="btn"
                href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($site['address']) }}"
                target="_blank" rel="noopener noreferrer">
                Buka Google Maps
              </a>
            </div>

            <div class="location-map reveal">
              <iframe
                src="{{ $site['map_embed_url'] }}"
                title="Peta lokasi kantor Arya Rental" width="600" height="450" allowfullscreen loading="lazy"
                referrerpolicy="strict-origin-when-cross-origin">
              </iframe>
            </div>
          </div>
        </div>
      </section>

      <section class="blog" id="blog">
        <div class="wrap">
          <div class="blog-head reveal">
            <div>
              <p class="sub">Blog</p>
              <h2>Artikel terbaru kami</h2>
            </div><a class="btn" href="#blog">Lihat Semua</a>
          </div>
          <div class="posts">
            <article class="post reveal"><img class="" src="{{ asset('images/blog/dieng.jpg') }}" width="324" height="180"
                alt="Foto artikel">
              <h3>Tips Memilih Mobil Keluarga</h3><time>12 - Des - 2026</time>
              <hr>
              <p>Kenali kebutuhan kursi dan bagasi sebelum memesan.</p><a href="#blog" class="more">Selengkapnya <svg
                  class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M5 12h14" />
                  <path d="m12 5 7 7-7 7" />
                </svg></a>
            </article>
            <article class="post reveal"><img class="" src="{{ asset('images/blog/toyota-avanza-2026.webp') }}" width="324"
                height="180" alt="Foto artikel">
              <h3>Syarat Sewa Lepas Kunci</h3><time>12 - Des - 2026</time>
              <hr>
              <p>Dokumen yang perlu disiapkan sebelum mengambil mobil.</p><a href="#blog" class="more">Selengkapnya <svg
                  class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M5 12h14" />
                  <path d="m12 5 7 7-7 7" />
                </svg></a>
            </article>
            <article class="post reveal"><img class="" src="{{ asset('images/blog/sewa-bisnis.jpg') }}" width="324" height="180"
                alt="Foto artikel">
              <h3>Cek Mobil Sebelum Berangkat</h3><time>12 - Des - 2026</time>
              <hr>
              <p>Hal sederhana yang perlu diperiksa saat serah terima.</p><a href="#blog" class="more">Selengkapnya <svg
                  class="i" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M5 12h14" />
                  <path d="m12 5 7 7-7 7" />
                </svg></a>
            </article>
          </div>
        </div>
      </section>
</x-layouts.site>
