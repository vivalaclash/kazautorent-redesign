<?php
defined('ABSPATH') || exit;

function kar3d_can_upload() {
    return current_user_can('upload_files') && (current_user_can('manage_woocommerce') || current_user_can('manage_options'));
}

function kar3d_asset_format($file, $name) {
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($extension, ['glb','gltf'], true) || !is_readable($file) || filesize($file) < 20 || filesize($file) > KAR3D_LIMIT) {
        return '';
    }
    $raw = file_get_contents($file, false, null, 0, KAR3D_LIMIT + 1);
    if ($raw === false) {
        return '';
    }
    if ($extension === 'glb') {
        $header = unpack('a4magic/Vversion/Vsize/VjsonSize/a4chunk', substr($raw, 0, 20));
        if ($header['magic'] !== 'glTF' || $header['version'] !== 2 || $header['size'] !== strlen($raw) || $header['chunk'] !== 'JSON' || $header['jsonSize'] > strlen($raw) - 20) {
            return '';
        }
        $raw = substr($raw, 20, $header['jsonSize']);
    }
    $data = json_decode($raw, true, 96);
    if (!is_array($data) || ($data['asset']['version'] ?? '') !== '2.0' || empty($data['meshes']) || !is_array($data['meshes'])) {
        return '';
    }
    foreach (['buffers','images'] as $group) {
        $resources = $data[$group] ?? [];
        if (!is_array($resources)) {
            return '';
        }
        foreach ($resources as $resource) {
            if (!is_array($resource)) {
                return '';
            }
            if (!isset($resource['uri'])) {
                if ($extension === 'gltf' && $group === 'buffers') {
                    return '';
                }
                continue;
            }
            if (!is_string($resource['uri']) || !preg_match('~^data:(?:application/(?:octet-stream|gltf-buffer)|image/(?:png|jpeg|webp));base64,[A-Za-z0-9+/]+={0,2}$~D', $resource['uri'])) {
                return '';
            }
        }
    }
    $required = $data['extensionsRequired'] ?? [];
    if (!is_array($required) || array_intersect(['KHR_draco_mesh_compression','KHR_texture_basisu'], $required)) {
        return '';
    }
    return $extension;
}

add_filter('upload_mimes', static function ($types) {
    if (kar3d_can_upload()) {
        $types['glb'] = 'model/gltf-binary';
        $types['gltf'] = 'model/gltf+json';
    }
    return $types;
});

add_filter('wp_handle_upload_prefilter', static function ($file) {
    if (preg_match('/\.(?:glb|gltf)$/i', $file['name']) &&
        (!kar3d_can_upload() || !kar3d_asset_format($file['tmp_name'], $file['name']))) {
        $file['error'] = 'Выберите корректный GLB или самодостаточный GLTF 2.0 до 12 МБ без Draco и KTX2.';
    }
    return $file;
});

add_filter('wp_check_filetype_and_ext', static function ($types, $file, $filename) {
    if (preg_match('/\.(?:glb|gltf)$/i', $filename) && kar3d_can_upload()) {
        $format = kar3d_asset_format($file, $filename);
        if ($format) {
            return ['ext' => $format, 'type' => $format === 'glb' ? 'model/gltf-binary' : 'model/gltf+json', 'proper_filename' => false];
        }
    }
    return $types;
}, 10, 3);

function kar3d_metadata($id) {
    $meta = get_post_meta($id, '_kar3d', true);
    return wp_parse_args(is_array($meta) ? $meta : [], [
        'enabled'=>false, 'attachment'=>0, 'poster'=>0,
        'rotation'=>0, 'scale'=>1, 'yaw'=>47, 'source'=>'', 'author'=>'', 'license'=>'',
        'hotspots'=>[], 'clips'=>[], 'lamps'=>[],
    ]);
}

add_action('add_meta_boxes_product', static function () {
    add_meta_box('kar3d-panel','KazAutoRent · 3D-обзор', 'kar3d_admin_fields', 'product', 'normal', 'default');
});

add_action('admin_enqueue_scripts', static function ($hook) {
    $screen = get_current_screen();
    if (in_array($hook,['post.php','post-new.php'],true) && $screen && $screen->post_type === 'product') {
        wp_enqueue_media();
        wp_enqueue_script('kar3d-admin',KAR_URL . 'assets/showroom-admin.js',['media-views'],KAR_VERSION,true);
    }
});

function kar3d_admin_fields($post) {
    $meta = kar3d_metadata($post->ID);
    wp_nonce_field('kar3d_save_product','kar3d_nonce');
    ?>
    <p><label><input name="kar3d[enabled]" type="checkbox" value="1" <?php checked($meta['enabled']); ?>> Показывать 3D-обзор в карточке</label></p>
    <p><label><input name="kar3d[hero]" type="checkbox" value="1" <?php checked((int) get_option('kar3d_hero_product'), $post->ID); ?>> Выбрать для первого экрана</label></p>
    <?php foreach (['attachment'=>'Модель GLB/GLTF','poster'=>'Резервная фотография'] as $key=>$label) : ?>
        <p><label><?php echo esc_html($label); ?> <input name="kar3d[<?php echo esc_attr($key); ?>]" type="number" min="0" value="<?php echo esc_attr($meta[$key]); ?>" data-kar-media="<?php echo esc_attr($key); ?>"></label> <button type="button" class="button" data-kar-picker="<?php echo esc_attr($key); ?>">Выбрать файл</button></p>
    <?php endforeach; ?>
    <p class="description">GLB/GLTF 2.0 до 12 МБ. Для GLTF используйте встроенные буферы и изображения. ID 0 у резервного фото означает основное фото товара.</p>
    <p><label>Ориентация модели, ° <input type="number" name="kar3d[rotation]" min="-180" max="180" value="<?php echo esc_attr($meta['rotation']); ?>"></label></p>
    <p><label>Начальный угол камеры, ° <input type="number" name="kar3d[yaw]" min="-180" max="180" value="<?php echo esc_attr($meta['yaw']); ?>"></label></p>
    <p><label>Масштаб <input type="number" name="kar3d[scale]" min="0.7" max="1.25" step=".01" value="<?php echo esc_attr($meta['scale']); ?>"></label></p>
    <?php foreach (['source'=>'URL источника','author'=>'Автор','license'=>'Лицензия'] as $key=>$label) : ?>
        <p><label><?php echo esc_html($label); ?> <input name="kar3d[<?php echo esc_attr($key); ?>]" type="<?php echo $key === 'source' ? 'url' : 'text'; ?>" value="<?php echo esc_attr($meta[$key]); ?>" class="regular-text"></label></p>
    <?php endforeach; ?>
    <p><label>Интерактивные точки JSON <textarea name="kar3d[hotspots]" rows="5" class="large-text code"><?php echo esc_textarea(wp_json_encode($meta['hotspots'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); ?></textarea></label></p>
    <p class="description">Идентификаторы optics, wheel, cabin. Для каждой точки укажите position и normal как три числа, затем label и description.</p>
    <?php foreach (['doors'=>'Двери','hood'=>'Капот','trunk'=>'Багажник','steering'=>'Колёса'] as $key=>$label) : ?>
        <p><label>Имя клипа «<?php echo esc_html($label); ?>» <input name="kar3d[clip_<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($meta['clips'][$key] ?? ''); ?>" type="text"></label></p>
    <?php endforeach; ?>
    <p><label>Материалы фар через запятую <input name="kar3d[lamps]" class="regular-text" value="<?php echo esc_attr(implode(', ', $meta['lamps'])); ?>" type="text"></label></p>
    <?php
}

function kar3d_validate_hotspots($raw) {
    $points = json_decode($raw, true);
    if (!is_array($points)) {
        return [];
    }
    $result = [];
    foreach (array_slice($points, 0, 3) as $point) {
        if (!is_array($point) || !in_array($point['id'] ?? '', ['optics','wheel','cabin'], true)) {
            continue;
        }
        $position = $point['position'] ?? [];
        $normal = $point['normal'] ?? [];
        if (!is_array($position) || count($position) !== 3 || !is_array($normal) || count($normal) !== 3) {
            continue;
        }
        $valid = static function ($entries, $limit) {
            foreach ($entries as $entry) {
                if (!is_numeric($entry) || !is_finite((float) $entry) || abs((float) $entry) > $limit) {
                    return false;
                }
            }
            return true;
        };
        if (!$valid($position, 10) || !$valid($normal, 1)) {
            continue;
        }
        $result[$point['id']] = [
            'id' => $point['id'], 'position' => array_values(array_map('floatval',$position)), 'normal' => array_values(array_map('floatval',$normal)),
            'label' => sanitize_text_field($point['label'] ?? ''), 'description' => sanitize_textarea_field($point['description'] ?? ''),
        ];
    }
    return array_values($result);
}

add_action('save_post_product', static function ($id) {
    if (!isset($_POST['kar3d_nonce'], $_POST['kar3d']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['kar3d_nonce'])),'kar3d_save_product') ||
        wp_is_post_revision($id) || wp_is_post_autosave($id) || !current_user_can('edit_post',$id) || !is_array($_POST['kar3d'])) {
        return;
    }
    $data = wp_unslash($_POST['kar3d']);
    $field = static fn($key,$fallback='') => isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : $fallback;
    $attachment = absint($field('attachment'));
    $poster = absint($field('poster'));
    $valid = $attachment && current_user_can('edit_post',$attachment) && in_array(get_post_mime_type($attachment), ['model/gltf-binary','model/gltf+json'], true);
    $clips = [];
    foreach (['doors','hood','trunk','steering'] as $key) {
        $clip = sanitize_text_field($field('clip_'.$key));
        if ($clip !== '') $clips[$key] = $clip;
    }
    $meta = [
        'enabled' => $valid && $field('enabled') === '1',
        'attachment' => $valid ? $attachment : 0,
        'poster' => $poster && current_user_can('edit_post',$poster) && wp_attachment_is_image($poster) ? $poster : 0,
        'rotation' => max(-180,min(180,(float) $field('rotation'))),
        'yaw' => max(-180,min(180,(float) $field('yaw','47'))),
        'scale' => max(.7,min(1.25,(float) $field('scale','1'))),
        'source' => esc_url_raw($field('source'),['http','https']),
        'author' => sanitize_text_field($field('author')),
        'license' => sanitize_text_field($field('license')),
        'hotspots' => kar3d_validate_hotspots($field('hotspots')),
        'clips' => $clips,
        'lamps' => array_values(array_filter(array_map('sanitize_text_field', array_slice(explode(',',$field('lamps')),0,10)))),
    ];
    update_post_meta($id,'_kar3d',$meta);
    if ($meta['enabled'] && $field('hero') === '1') {
        update_option('kar3d_hero_product',$id,false);
    } elseif ((int) get_option('kar3d_hero_product') === $id) {
        delete_option('kar3d_hero_product');
    }
});
