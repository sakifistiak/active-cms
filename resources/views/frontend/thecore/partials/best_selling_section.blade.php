@php
    $best_selling_products = get_best_selling_products(20);
@endphp
@if (get_setting('best_selling') == 1 && count($best_selling_products) > 0)
    <style>
        .best-salling-section .carousel-box .aiz-card-box {
            overflow: visible !important;
            height: auto !important;
        }
        .best-salling-section .carousel-box {
            height: auto !important;
            padding-bottom: 20px; /* Safety padding */
        }
        /* New Robust Fix for Slick Carousel Clipping */
        .best-salling-section .slick-list {
            overflow: visible !important;
            padding-bottom: 40px !important;
        }
        .best-salling-section .slick-track {
            display: flex !important;
            align-items: stretch !important;
        }
    </style>
    <section class="p-3 rounded-2 best-salling-section h-100">
        <!-- Top Section -->
        <div class="d-flex mb-2 mb-md-3 align-items-baseline justify-content-between">
            <!-- Title -->
            <h3 class="fs-16 fs-md-20 fw-700 mb-2 mb-sm-0">
                <span class="">{{ translate('Best Selling') }}</span>
            </h3>
            <a type="button" class="arrow-next text-white bg-dark view-more-slide-btn d-flex align-items-center" >
                <span><i class="las la-angle-right fs-20 fw-600"></i></span>
                <span class="fs-12 mr-2 text">View All</span>
            </a>
        </div>
        <!-- Product Section -->
        <div class="aiz-carousel  arrow-inactive-transparent arrow-x-0 mt-2 carousel-arrow"
            data-rows="1" data-items="5" data-xxl-items="5" data-xl-items="5" data-lg-items="5"
            data-md-items="5" data-sm-items="2" data-xs-items="1" data-arrows="false" data-dots="false" data-autoplay="true" data-infinite="true">
        
           @foreach ($best_selling_products as $key => $product)
            <div class="carousel-box mt-3 mb-1">
                @include('frontend.'.get_setting('homepage_select').'.partials.home_product_box', ['product' => $product])
            </div>
            @endforeach
        </div>

        
    </section>
@endif