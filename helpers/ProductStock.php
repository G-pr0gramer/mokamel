<?php

// A null stock marks a sellable variant without quantity tracking.
function parseProductStock(string $availability, string $quantity): ?int
{
    if (!in_array($availability, ['available', 'unavailable'], true)) {
        throw new InvalidArgumentException('وضعیت موجودی محصول را انتخاب کنید.');
    }
    if ($quantity === '') {
        return $availability === 'available' ? null : 0;
    }
    $stock = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
    if ($stock === false) {
        throw new InvalidArgumentException('تعداد موجودی باید عدد صحیح و نامنفی باشد.');
    }
    if (($availability === 'available') !== ($stock > 0)) {
        throw new InvalidArgumentException('تعداد واردشده با وضعیت موجودی انتخابی سازگار نیست.');
    }
    return $stock;
}
