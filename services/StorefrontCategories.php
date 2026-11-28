<?php

function getStorefrontCategories(mysqli $db): array
{
    $result = $db->query("
        SELECT c.id, c.title, c.slug, pi.image
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id AND p.status = 1
        LEFT JOIN product_images pi ON pi.product_id = p.id
        WHERE c.status = 1
        ORDER BY c.sort_order, c.id, p.id, pi.sort_order, pi.id
    ");

    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $id = (int)$row['id'];
        $categories[$id] = $categories[$id] ?? ['title' => $row['title'], 'slug' => $row['slug'], 'image' => null];
        $path = $row['image'];
        // Numbered files shipped with the original template.
        if ($categories[$id]['image'] === null && $path
            && !preg_match('~^images/products/[0-9]+\.[a-z]+$~i', $path)
            && preg_match('~^images/products/[^/\\\\]+\.(?:png|jpe?g|webp|gif|avif)$~i', $path)
            && is_file(__DIR__ . '/../public/' . $path)) {
            $categories[$id]['image'] = $path;
        }
    }
    return array_values($categories);
}
