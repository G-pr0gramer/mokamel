<?php

function storefrontSearchTerms(string $query): array
{
    $normalized = strtr($query, ['ي' => 'ی', 'ك' => 'ک', "\u{200C}" => ' ']);
    return preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
}

function storefrontProductSearch(array $terms): array
{
    $conditions = [];
    $params = [];

    foreach ($terms as $term) {
        $conditions[] = "(
            REPLACE(REPLACE(p.title, 'ي', 'ی'), 'ك', 'ک') LIKE ? ESCAPE '!'
            OR REPLACE(REPLACE(p.short_description, 'ي', 'ی'), 'ك', 'ک') LIKE ? ESCAPE '!'
            OR REPLACE(REPLACE(b.title, 'ي', 'ی'), 'ك', 'ک') LIKE ? ESCAPE '!'
            OR p.slug LIKE ? ESCAPE '!'
            OR b.slug LIKE ? ESCAPE '!'
        )";
        $like = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }

    return [$conditions, $params];
}
