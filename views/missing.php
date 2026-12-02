<?php
defined('ABSPATH') || exit;
kar_page_heading('Страница не найдена', 'Перейдите в автопарк или вернитесь на главную.');
?>
<div class="kar-wrap kar-section kar-actions"><a class="kar-button kar-button-dark" href="<?php echo esc_url(kar_catalog_url()); ?>">Автопарк</a><a class="kar-button kar-button-outline" href="<?php echo esc_url(home_url('/')); ?>">Главная</a></div>
