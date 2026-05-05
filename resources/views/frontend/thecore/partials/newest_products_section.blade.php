@if (count($newest_products) > 0)

<style>
.newest-products-grid{
    display: grid;
    gap: 20px;
    padding: 12px 0;
}

@media (min-width: 1200px){
    .newest-products-grid{
        grid-template-columns: repeat(6, 1fr);
    }
}

@media (min-width: 992px) and (max-width: 1199px){
    .newest-products-grid{
        grid-template-columns: repeat(4, 1fr);
    }
}

@media (min-width: 768px) and (max-width: 991px){
    .newest-products-grid{
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 767px){
    .newest-products-grid{
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
}

.product-grid-item{
    display: flex;
}

.new-carousel-box{
    width: 100%;
    background: #fff;
    border-radius: 12px;
    padding: 6px;
    box-sizing: border-box;
    border: 1px solid #eef0f3;
    box-shadow: none;
    transition: border-color .2s ease, box-shadow .2s ease;
}

.product-grid-item:hover .new-carousel-box{
    border-color: #d1d5db;
    box-shadow: 0 6px 16px rgba(0,0,0,.08);
}

.hov-animate-outline-2,
.hov-animate-outline-2:hover,
.hov-animate-outline-2:focus{
    outline: none !important;
}

.hov-animate-outline-2::before,
.hov-animate-outline-2::after{
    display: none !important;
}

.product-grid-item .product-image,
.product-grid-item .product-image-wrapper,
.product-grid-item .aiz-card-box,
.product-grid-item .card-img-top{
    padding-top: 0 !important;
    margin-top: 0 !important;
}

.product-grid-item img{
    display: block;
    margin: 0 auto;
}

.product-grid-item .product-image{
    min-height: auto !important;
    align-items: flex-start !important;
}

@media (max-width: 767px){
    .product-grid-item .product-image,
    .product-grid-item .product-image-wrapper,
    .product-grid-item .aiz-card-box .card-img-top,
    .product-grid-item .aiz-card-box .img-fit{
        height: 170px !important;
        min-height: 170px !important;
    }

    .product-grid-item img{
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
}
</style>

<section class="py-3">
    <div class="container">
        <div class="newest-products-grid" id="newest-products-list">
            @include('frontend.'.get_setting('homepage_select').'.partials.newest_products_list', ['newest_products' => $newest_products])
        </div>
    </div>
</section>

@endif
