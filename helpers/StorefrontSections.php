<?php

const HOME_AMAZING_OFFERS = 'home_amazing_offers_visible';

const STOREFRONT_SECTIONS = [
    HOME_AMAZING_OFFERS => 'پیشنهاد شگفت‌انگیز صفحهٔ اصلی',
];

function isStorefrontSectionVisible(array $settings, string $key): bool
{
    return ($settings[$key] ?? '1') === '1';
}
