<?php
defined('ABSPATH') || exit;
?>
<section class="kar-showroom-head">
    <div class="kar-wrap"><p class="kar-studio-kicker">KazAutoRent Studio</p><h1>Виртуальный<br>автосалон</h1><p class="kar-deck">Вращайте и приближайте 3D-модели. Концепты доступны для просмотра, автомобили в аренду собраны в автопарке.</p></div>
</section>
<section class="kar-showroom-body"><div class="kar-wrap"><?php kar3d_viewer('showroom', kar3d_hero_key()); ?></div></section>
