@foreach ($newest_products as $new_product)
    <div class="product-grid-item hov-animate-outline-2">
        <div class="new-carousel-box h-100">
            @include(
                'frontend.'.get_setting('homepage_select').'.partials.home_product_box',
                ['product' => $new_product]
            )
        </div>
    </div>
@endforeach
