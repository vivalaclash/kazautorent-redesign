# KazAutoRent Redesign

[Открыть демоверсию на GitHub Pages](https://vivalaclash.github.io/kazautorent-redesign/)

Плагин обновляет публичный интерфейс действующего сайта WordPress и WooCommerce. Каталог читается напрямую из WooCommerce. Плагин использует существующие товары, вариации, изображения, рубрики и постоянные ссылки. Данные автопарка не входят в установочный архив и в рабочую базу не импортируются.

## Установка на копии сайта

1. Создайте резервную копию файлов и базы данных. Проверьте обновление на копии KAZAUTORENT.KZ с действующими Autozone Child, WooCommerce, Yoast SEO и Contact Form 7.
2. Установите ZIP через «Плагины → Добавить новый → Загрузить плагин» и активируйте **KazAutoRent Redesign**. Минимальные требования указаны в заголовке плагина. Проверьте страницу магазина WooCommerce, дерево рубрик и назначение страницы политики конфиденциальности в WordPress.
3. Очистите кэш страниц, оптимизатора и CDN на копии. Проверьте главную, автопарк, карточки, справочник, канонические URL, форму Contact Form 7 №184 и переход в WhatsApp. Для проверки почты используйте получателя тестовой копии или локальный почтовый приёмник.
4. Для возврата к предыдущему оформлению деактивируйте плагин и очистите кэш. Плагин не создаёт свои таблицы и не меняет правила постоянных ссылок.

## Как работает заявка

Калькулятор читает суточные ставки из вариаций WooCommerce и рассчитывает срок по датам Алматы. Возвратный залог показан отдельно по опубликованной ставке за одни сутки. Доставка и сроки с отсутствующим или неоднозначным тарифом согласуются с менеджером. В исходнике Тараза интервалы пересекаются на 7, 14 и 30 сутках.

Мастер заявки подставляет сведения в сообщение WhatsApp для выбранного города. Пользователь сам отправляет сообщение в чате. Доступность, окончательную стоимость и бронь подтверждает менеджер. Существующая форма Contact Form 7 доступна в «Контактах». Номер офиса Астаны и номер по аренде различаются в исходнике, поэтому в новом интерфейсе показаны оба.

## Что нужно проверить на копии действующего сайта

- Совместимость с экземплярами Autozone Child, оптимизатора, кэша и интеграций, настроенными в рабочем WordPress. Архив темы и копия рабочей базы не были доступны.
- Доставку Contact Form 7 через рабочий SMTP и приём запросов менеджерами в WhatsApp. На локальном стенде почта шла в тестовый приёмник, а переход в WhatsApp перехватывался браузерным тестом.
- Классы, кузова и коробки передач, если они не указаны в CMS. Плагин использует поля WooCommerce и однозначные формулировки опубликованных карточек. Для BMW M4 Competition и Tesla Model X добавлены сведения производителя по трансмиссии. Остальные отсутствующие значения помечены «Не указано».
- Назначение официальной политики конфиденциальности. Штатная страница WordPress используется, если она задана. Иначе доступна памятка о данных, используемых в мастере заявки.
- Фотографии. В опубликованных карточках по одной уникальной фотографии автомобиля. Галерея WooCommerce поддерживает несколько фотографий, когда их добавят в карточку.
- Ссылку на отзывы актуального филиала. Главная ссылается на внешний обзор Otzyvnik.kz. Оценки и тексты отзывов на сайт не перенесены.
- Производительность на целевом хостинге и конверсию после запуска. В архиве локальные WOFF2, WebP для первого экрана и адаптивные шаблоны для медиа WooCommerce.

## Проверка на локальном стенде

- Сопоставлены с публичным WooCommerce и открыты в браузерном стенде 91 карточка. Для каждого автомобиля проверены URL, основная фотография, город и таблица ставок. Сверены 393 тарифные вариации.
- Проверены 163 раздела марок в справочнике, один раздел с публикациями, статья, блог, городские страницы, условия аренды и контакты. Проверены старый адрес второй страницы каталога, Yoast canonical, Open Graph, sitemap и robots.txt.
- Проверены восемь фильтров, поиск, четыре сортировки, сброс, сравнение, избранное, калькулятор и путь от поиска до открытия заявки. Форма Contact Form 7 вернула статус mail_sent с локальным почтовым приёмником.
- Проведены 42 проверки ширины страниц на 360, 390, 430, 768, 1280 и 1920 px. Проверены мобильное меню, FAQ, фиксированная кнопка заявки и свайп. Переключение галереи проверено с временной второй фотографией на стенде.

- На локальном сервере в Chromium LCP главной, каталога и карточки составил 0,80–0,82 с, CLS был ниже 0,001. Замеры сделаны без ограничения скорости сети. Core Web Vitals на рабочем хостинге требуют отдельного замера.

## Источники сведений

- [Каталог KazAutoRent](https://kazautorent.kz/auto/) и [карта каталога](https://kazautorent.kz/product-sitemap.xml)
- [Условия аренды](https://kazautorent.kz/uslovija-arendy/) и [контакты](https://kazautorent.kz/kontakty/)
- [Спецификация BMW M4 Competition](https://www.press.bmwgroup.com/usa/article/detail/T0317577EN_US/the-new-2021-bmw-m3-sedan-and-m4-coupe?language=en_US)
- [Руководство Tesla Model X 2015–2020](https://www.tesla.com/ownersmanual/2015_2020_modelx/en_ie/Owners_Manual.pdf#page=224)
- [Обзор сервисов аренды Алматы](https://otzyvnik.kz/almaty/arenda-avto/)

## Иллюстрация первого экрана

Сгенерирована встроенным ImageGen для рекламного оформления. Фотографии в каталоге берутся из WooCommerce. Готовые файлы в архиве доступны как assets/hero.webp и assets/hero-mobile.webp.

Запрос к ImageGen

> Use case: ads-marketing. Asset type: full-bleed photographic website hero for a premium Kazakh car rental company, editorial campaign image. Wide landscape 3:2 intended to crop to 2.2:1 at desktop. A charcoal graphite modern luxury SUV with no visible brand name or badge, front three-quarter view pointing toward camera left, parked on dry black prairie asphalt with the snowy foothills of the Trans-Ili Alatau at distant early blue hour. SUV is in the RIGHT two thirds only, about 62 percent image width, fully visible including wheels, centered about 69% across, 64% down. Low camera, a subtle white LED headlight signature, detailed matte asphalt, distant dust haze, thin warm reflected light on body contours. Calm prestige, ultra-realistic campaign photography, strong dark atmospheric blacks but a well exposed legible SUV with natural highlights. Left third has quiet dark smoky horizon and hillside with no foreground subjects, for white title overlay added by the website later. Entire scene cool neutral with faint warm gray champagne light, no orange skies. No people, city, text, letters, labels, logo, watermark, plates or interface elements.

[Документация 3D-автосалона](STUDIO.md)

