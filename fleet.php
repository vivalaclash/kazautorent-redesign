<?php
defined('ABSPATH') || exit;

function kar_cities() {
    return [
        'almaty' => ['name' => 'Алматы', 'where' => 'Алматы', 'address' => 'ул. Гоголя, 2', 'phone' => '77777428866', 'rental' => '77777428866', 'area' => 'Алматы и Алматинская область'],
        'astana' => ['name' => 'Астана', 'where' => 'Астане', 'address' => 'пр. Тауелсиздик, 32', 'phone' => '77779933001', 'rental' => '77779977001', 'area' => 'Астана и Акмолинская область'],
        'taraz' => ['name' => 'Тараз', 'where' => 'Таразе', 'address' => 'ул. Кыпшакбаева, 95', 'phone' => '77010251661', 'rental' => '77010251661', 'area' => 'Тараз и Туркестанская область'],
    ];
}

function kar_param($name, $default = '') {
    return isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_text_field(wp_unslash($_GET[$name])) : $default;
}

function kar_view() {
    if (is_admin() || is_feed() || is_embed() || !function_exists('wc_get_product')) {
        return '';
    }
    if (is_front_page()) {
        $aux = kar_param('kar_view');
        return in_array($aux, ['booking', 'saved', 'compare', 'privacy', 'showroom'], true) ? $aux : 'home';
    }
    if (is_cart() || is_checkout() || is_account_page()) {
        return '';
    }
    if (is_product()) {
        return kar_city(get_queried_object_id()) ? 'product' : '';
    }
    if (is_shop() || is_product_category() || is_page('auto')) {
        return 'catalog';
    }
    if (is_page('kontakty')) {
        return 'contacts';
    }
    if (is_page('uslovija-arendy')) {
        return 'terms';
    }
    if (is_search()) {
        return 'search';
    }
    if (is_archive() || is_home()) {
        return 'archive';
    }
    if (is_singular(['post', 'page'])) {
        return 'editorial';
    }
    return is_404() ? 'missing' : '';
}

function kar_city($id) {
    $terms = get_the_terms($id, 'product_cat');
    if (!is_array($terms)) {
        return '';
    }
    foreach ($terms as $term) {
        if (isset(kar_cities()[$term->slug])) {
            return $term->slug;
        }
    }
    return '';
}

function kar_catalog_url() {
    $id = wc_get_page_id('shop');
    return $id > 0 ? get_permalink($id) : home_url('/auto/');
}

function kar_city_url($slug) {
    $term = get_term_by('slug', $slug, 'product_cat');
    $url = $term ? get_term_link($term) : null;
    return $url && !is_wp_error($url) ? $url : add_query_arg('kar_city', $slug, kar_catalog_url());
}

function kar_aux($view, $args = []) {
    return add_query_arg(['kar_view' => $view] + $args, home_url('/'));
}

function kar_terms_url() {
    return home_url('/uslovija-arendy/');
}

function kar_phone($digits) {
    return '+' . $digits[0] . ' (' . substr($digits, 1, 3) . ') ' . substr($digits, 4, 3) . '-' . substr($digits, 7, 2) . '-' . substr($digits, 9);
}

function kar_money($amount) {
    $number = (float) $amount;
    return number_format($number, floor($number) === $number ? 0 : 2, ',', "\u{00A0}") . "\u{00A0}₸";
}

function kar_floor_price(WC_Product $car) {
    // WooCommerce keeps its publicly displayed minimum on the parent product.
    $value = $car->get_price();
    return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
}

function kar_tariffs(WC_Product $car) {
    $tariffs = [];
    if (!$car->is_type('variable')) {
        return $tariffs;
    }
    foreach ($car->get_children() as $id) {
        $variation = wc_get_product($id);
        if (!$variation || !$variation->variation_is_active() || $variation->get_price() === '') {
            continue;
        }
        $attributes = $variation->get_attributes();
        $range = $attributes['pa_cena-dnej'] ?? '';
        if (!preg_match('/^(\d+)(?:[-–—](\d+))?$/u', $range, $matches)) {
            continue;
        }
        $min = (int) $matches[1];
        $max = isset($matches[2]) ? (int) $matches[2] : $min;
        if ($min > 0 && $max >= $min && (float) $variation->get_price() >= 0) {
            $tariffs[] = ['min' => $min, 'max' => $max, 'price' => (float) wc_get_price_to_display($variation)];
        }
    }
    usort($tariffs, static fn($a, $b) => [$a['min'], $a['max']] <=> [$b['min'], $b['max']]);
    return $tariffs;
}

function kar_rate(array $tariffs, $days) {
    $prices = [];
    foreach ($tariffs as $tier) {
        if ($days >= $tier['min'] && $days <= $tier['max']) {
            $prices[(string) $tier['price']] = $tier['price'];
        }
    }
    return count($prices) === 1 ? reset($prices) : null;
}

function kar_day($value) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Almaty'));
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function kar_today() {
    return (new DateTimeImmutable('today', new DateTimeZone('Asia/Almaty')))->format('Y-m-d');
}

function kar_rest_quote(WP_REST_Request $request) {
    $id = $request['car'];
    $car = wc_get_product($id);
    if (!$car || $car->get_status() !== 'publish' || !$car->is_visible() || !kar_city($id)) {
        return new WP_Error('kar_car', 'Этот автомобиль недоступен в каталоге.', ['status' => 404]);
    }
    $start = kar_day($request['start']);
    $end = kar_day($request['end']);
    if (!$start || !$end || $start->format('Y-m-d') < kar_today() || $end <= $start) {
        return new WP_Error('kar_dates', 'Выберите будущую дату возврата после даты получения. Получение возможно с сегодняшнего дня.', ['status' => 400]);
    }
    $days = $start->diff($end)->days;
    $tariffs = kar_tariffs($car);
    $rate = kar_rate($tariffs, $days);
    $deposit = kar_rate($tariffs, 1);
    $delivery = $request['pickup'] === 'delivery';
    $response = rest_ensure_response([
        'days' => $days,
        'rate' => $rate,
        'rental' => $rate === null ? null : $rate * $days,
        'extras' => $delivery ? null : 0,
        'total' => $rate === null || $delivery ? null : $rate * $days,
        'deposit' => $deposit,
        'currency' => 'KZT',
    ]);
    $response->header('Cache-Control', 'no-store');
    return $response;
}

function kar_specs(WC_Product $car) {
    $specs = [];
    foreach ($car->get_attributes() as $attribute) {
        if ($attribute->get_name() === 'pa_cena-dnej' || !$attribute->get_visible()) {
            continue;
        }
        $name = $attribute->get_name();
        $label = wc_attribute_label($name, $car);
        $labels = [
            'pa_god' => 'Год выпуска', 'pa_cvet' => 'Цвет', 'pa_kollichestvo-mest' => 'Места',
            'pa_obem-dvigatelja' => 'Объём двигателя, л', 'pa_tip-dvigatelja' => 'Двигатель',
        ];
        $value = $car->get_attribute($name);
        if ($value !== '') {
            $specs[$labels[$name] ?? $label] = $value;
        }
    }
    return $specs;
}

function kar_brand($name) {
    $prefix = preg_split('/[\s\-]+/u', trim($name), 2)[0] ?? '';
    $aliases = [
        'bmw' => 'BMW', 'range' => 'Land Rover', 'shkoda' => 'Škoda', 'skoda' => 'Škoda',
        'mersedes' => 'Mercedes-Benz', 'mercedes' => 'Mercedes-Benz', 'rolls' => 'Rolls-Royce',
        'infinty' => 'Infiniti', 'infinity' => 'Infiniti', 'infiniti' => 'Infiniti', 'logan' => 'Renault',
    ];
    return $aliases[strtolower($prefix)] ?? $prefix;
}

function kar_transmission_reference(WC_Product $car) {
    $specifications = [
        331 => ['bmw-m4-competition', '2023', 'Автомат', 'https://www.press.bmwgroup.com/usa/article/detail/T0317577EN_US/the-new-2021-bmw-m3-sedan-and-m4-coupe?language=en_US'],
        573 => ['tesla-x', '2019', 'Одноступенчатый редуктор', 'https://www.tesla.com/ownersmanual/2015_2020_modelx/en_ie/Owners_Manual.pdf#page=224'],
    ];
    $entry = $specifications[$car->get_id()] ?? null;
    return $entry && $car->get_slug() === $entry[0] && $car->get_attribute('pa_god') === $entry[1] ? [$entry[2], $entry[3]] : [];
}

function kar_facet(WC_Product $car, $kind) {
    $attribute_names = [
        'class' => ['klass', 'class', 'Класс'],
        'body' => ['tip-kuzova', 'kuzov', 'body', 'Тип кузова', 'Кузов'],
        'gear' => ['korobka-peredach', 'korobka', 'kpp', 'gearbox', 'Коробка передач', 'Трансмиссия'],
    ];
    foreach ($attribute_names[$kind] as $name) {
        $value = $car->get_attribute($name) ?: $car->get_attribute('pa_' . $name);
        if ($value !== '') {
            return $value;
        }
    }

    $title = $car->get_name();
    $text = wp_strip_all_tags($car->get_short_description() . ' ' . $car->get_description());
    $patterns = [
        'class' => [
            'Эконом' => '/\bэконом[ -]класс(?:а|е)?\b/ui',
            'Бизнес' => '/\bбизнес[ -]класс(?:а|е)?\b/ui',
            'Премиум' => '/\bпремиум[ -]класс(?:а|е)?\b/ui',
        ],
        'body' => [
            'Кабриолет' => '/\b(?:Cabrio|кабриолет(?:а|ом)?)\b/ui',
            'Кроссовер' => '/\bкроссовер(?:а|ом)?\b/ui',
            'Внедорожник' => '/\bвнедорожник(?:а|ом)?\b/ui',
            'Седан' => '/\b(?:sedan|седан(?:а|ом)?)\b/ui',
            'Минивэн' => '/\bминив[эе]н(?:а|ом)?\b/ui',
            'Хетчбэк' => '/\bх[еэ]тчб[еэ]к(?:а|ом)?\b/ui',
            'Купе' => '/\b(?:Coupe|Сoupe|купе)\b/ui',
        ],
        'gear' => [
            'Автомат' => '/\bавтоматическ\p{L}* (?:коробк\p{L}* передач|трансмисси\p{L}*)\b/ui',
            'Механика' => '/\bмеханическ\p{L}* (?:коробк\p{L}* передач|трансмисси\p{L}*)\b/ui',
            'Вариатор' => '/\bвариатор(?:ом|а)?\b/ui',
        ],
    ];
    foreach ([$title, $text] as $source) {
        $matched = [];
        foreach ($patterns[$kind] as $label => $pattern) {
            if (preg_match($pattern, $source)) {
                $matched[] = $label;
            }
        }
        if (count($matched) === 1) {
            return $matched[0];
        }
    }
    return $kind === 'gear' ? (kar_transmission_reference($car)[0] ?? '') : '';
}

function kar_record(WC_Product $car) {
    $id = $car->get_id();
    $city = kar_city($id);
    return [
        'car' => $car,
        'id' => $id,
        'title' => $car->get_name(),
        'city' => $city,
        'brand' => kar_brand($car->get_name()),
        'price' => kar_floor_price($car),
        'year' => $car->get_attribute('pa_god'),
        'seats' => $car->get_attribute('pa_kollichestvo-mest'),
        'engine' => $car->get_attribute('pa_tip-dvigatelja'),
        'class' => kar_facet($car, 'class'),
        'body' => kar_facet($car, 'body'),
        'gear' => kar_facet($car, 'gear'),
        'sales' => (int) $car->get_total_sales(),
        'featured' => (int) $car->is_featured(),
    ];
}

function kar_fleet() {
    static $fleet;
    if (isset($fleet)) {
        return $fleet;
    }
    $fleet = [];
    $cars = wc_get_products(['status' => 'publish', 'visibility' => 'catalog', 'limit' => -1, 'category' => array_keys(kar_cities()), 'orderby' => 'date', 'order' => 'DESC']);
    foreach ($cars as $car) {
        $row = kar_record($car);
        if ($row['city'] && $car->is_visible()) {
            $fleet[$row['id']] = $row;
        }
    }
    return $fleet;
}

function kar_filter_labels() {
    return ['city' => 'Город', 'brand' => 'Марка', 'class' => 'Класс', 'body' => 'Кузов', 'gear' => 'Коробка передач', 'seats' => 'Места', 'engine' => 'Двигатель'];
}

function kar_options($key, array $fleet) {
    if ($key === 'city') {
        return array_map(static fn($city) => $city['name'], kar_cities());
    }
    $options = [];
    $unknown = false;
    foreach ($fleet as $row) {
        $value = (string) $row[$key];
        if ($value === '') {
            $unknown = true;
        } else {
            $options[$value] = $value;
        }
    }
    natcasesort($options);
    if ($unknown) {
        $options['unknown'] = 'Не указано';
    }
    return $options;
}



