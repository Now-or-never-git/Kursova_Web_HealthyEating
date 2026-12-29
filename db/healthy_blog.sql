CREATE DATABASE IF NOT EXISTS `healthy_blog` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `healthy_blog`;

SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `reviews`;

DROP TABLE IF EXISTS `comments`;

DROP TABLE IF EXISTS `post_tags`;

DROP TABLE IF EXISTS `tags`;

DROP TABLE IF EXISTS `posts`;

DROP TABLE IF EXISTS `categories`;

DROP TABLE IF EXISTS `users`;

DROP TABLE IF EXISTS `migration`;

CREATE TABLE `migration` (
    `version` VARCHAR(180) NOT NULL,
    `apply_time` INT NULL,
    PRIMARY KEY (`version`)
) ENGINE = InnoDB;

INSERT INTO
    `migration` (`version`, `apply_time`)
VALUES ('m000000_000000_base', UNIX_TIMESTAMP()),
    ('m261216_120000_create_blog_tables', UNIX_TIMESTAMP()),
    ('m261216_120100_seed_blog_data', UNIX_TIMESTAMP()),
    ('m261228_120000_add_seed_post_images', UNIX_TIMESTAMP());

CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `auth_key` VARCHAR(32) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`),
    UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE `posts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `content` TEXT NOT NULL,
    `image` VARCHAR(255) NULL,
    `published_at` DATE NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `author_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_posts_category_id` (`category_id`),
    KEY `idx_posts_author_id` (`author_id`),
    CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_posts_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE `tags` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    `slug` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tags_name` (`name`),
    UNIQUE KEY `uq_tags_slug` (`slug`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE `post_tags` (
    `post_id` INT UNSIGNED NOT NULL,
    `tag_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`post_id`, `tag_id`),
    KEY `idx_post_tags_tag_id` (`tag_id`),
    CONSTRAINT `fk_post_tags_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_post_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE `comments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED NULL,
    `author_name` VARCHAR(50) NOT NULL,
    `content` TEXT NOT NULL,
    `is_author` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_comments_post_id` (`post_id`),
    KEY `idx_comments_parent_id` (`parent_id`),
    CONSTRAINT `fk_comments_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE `reviews` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` INT UNSIGNED NOT NULL,
    `author_name` VARCHAR(50) NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `content` VARCHAR(1000) NOT NULL,
    `moderation_status` VARCHAR(30) NOT NULL DEFAULT 'preliminary_check_passed',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reviews_post_id` (`post_id`),
    CONSTRAINT `fk_reviews_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Початкові дані (логін автора: author, пароль: password)
INSERT INTO
    `users` (
        `id`,
        `username`,
        `email`,
        `password_hash`,
        `auth_key`,
        `created_at`
    )
VALUES (
        1,
        'author',
        'author@healthyblog.local',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'k8LmN2pQ9rS4tV7wX1yZ3aB6cD8eF0gH',
        '2026-12-10 10:00:00'
    );

INSERT INTO
    `categories` (
        `id`,
        `name`,
        `slug`,
        `description`
    )
VALUES (
        1,
        'Збалансований раціон',
        'zbalansovanyi-ratsion',
        'Принципи формування щоденного меню та правило тарілки'
    ),
    (
        2,
        'Білки, жири, вуглеводи',
        'bilky-zhyry-vuhlevody',
        'Баланс макронутрієнтів для енергії та відновлення'
    ),
    (
        3,
        'Вітаміни та мінерали',
        'vitaminy-ta-mineraly',
        'Природні джерела мікронутрієнтів у сезонних продуктах'
    ),
    (
        4,
        'Питний режим',
        'pytnyi-rezhym',
        'Норма води та здорові напої протягом дня'
    ),
    (
        5,
        'Здорові перекуси',
        'zdorovi-perekusy',
        'Швидкі й корисні варіанти перекусів без надлишку цукру'
    ),
    (
        6,
        'Харчування для спорту',
        'kharchuvannia-dlia-sportu',
        'Що їсти до та після тренувань для витривалості'
    ),
    (
        7,
        'Прості рецепти',
        'prosti-retsepty',
        'Покрокові рецепти корисних сніданків, обідів і вечерь'
    );

INSERT INTO
    `tags` (`id`, `name`, `slug`)
VALUES (1, 'сніданок', 'snidanok'),
    (2, 'клітковина', 'klitkovyna'),
    (3, 'цукор', 'tsukor'),
    (4, 'омега-3', 'omega-3'),
    (5, 'перекуси', 'perekusy'),
    (
        6,
        'гідратація',
        'hidratatsiia'
    );

INSERT INTO
    `posts` (
        `id`,
        `title`,
        `content`,
        `image`,
        `published_at`,
        `category_id`,
        `author_id`,
        `created_at`
    )
VALUES (
        1,
        'Правило здорової тарілки: як скласти збалансований обід без підрахунку калорій',
        'Збалансований раціон не вимагає постійного зважування кожного грама їжі. Достатньо умовно поділити стандартну тарілку на три частини.\n\nПоловину тарілки мають займати різноманітні овочі та зелень — це джерело клітковини, вітамінів і мінералів. Чверть тарілки відведіть під якісні білки: птицю, рибу, яйця, бобові або тофу.\n\nОстанню чверть заповніть складними вуглеводами — цільнозерновими крупами, бурим рисом або запеченою картоплею. Додайте чайну ложку оливкової олії чи жменю насіння для корисних жирів.',
        'uploads/post_35ce9ab8beebf4ec.jpg',
        '2026-12-11',
        1,
        1,
        '2026-12-11 09:30:00'
    ),
    (
        2,
        'Корисні джерела Омега-3 у щоденному меню: не лише червона риба',
        'Поліненасичені жирні кислоти Омега-3 підтримують роботу серцево-судинної системи, мозку та зменшують запальні процеси в організмі.\n\nОкрім лосося, варто звернути увагу на доступніші продукти: оселедець, скумбрію, волоські горіхи, насіння льону та чіа. Дві порції жирної морської риби на тиждень зазвичай покривають базову потребу дорослої людини.\n\nНасіння льону краще попередньо подрібнювати перед додаванням у кашу чи йогурт, щоб організм зміг засвоїти корисні жири.',
        'uploads/post_12094387cea791a6.jpg',
        '2026-12-12',
        2,
        1,
        '2026-12-12 11:15:00'
    ),
    (
        3,
        'Як підтримувати водний баланс взимку та не плутати спрагу з голодом',
        'У холодну пору року відчуття спраги притуплюється, проте організм так само втрачає вологу через сухе повітря в опалюваних приміщеннях.\n\nТримайте склянку або пляшку чистої води на робочому столі й робіть кілька ковтків щогодини. Якщо звичайна вода здається прісною, додайте скибочку лимона, апельсина, гілочку м''яти або ягоди.\n\nТрав''яні чаї без цукру також допомагають підтримувати гідратацію протягом усього дня.',
        'uploads/post_c75d2ad1626aee29.jpg',
        '2026-12-13',
        4,
        1,
        '2026-12-13 14:00:00'
    ),
    (
        4,
        'П’ять ідей швидких перекусів на навчання чи роботу без доданого цукру',
        'Коли між основними прийомами їжі минає більше чотирьох годин, здоровий перекус допомагає уникнути переїдання ввечері.\n\nСпробуйте поєднати білок і клітковину: грецький йогурт із ягодами, яблуко з ложкою арахісової пасти, жменю несолоних горіхів, хумус із морквяними паличками або цільнозерновий хлібець із сиром.\n\nТакі варіанти дають стабільну енергію без різких стрибків рівня глюкози в крові.',
        'uploads/post_6364eb0db068288f.jpg',
        '2026-12-14',
        5,
        1,
        '2026-12-14 16:20:00'
    ),
    (
        5,
        'Вівсянка на ніч із насінням чіа та ягодами: рецепт сніданку за п’ять хвилин',
        'Цей рецепт ідеально підходить для завантажених ранків, коли часу на приготування сніданку обмаль, а починати день хочеться поживно.\n\nЗмішайте у баночці п''ятдесят грамів цільнозернових вівсяних пластівців, столову ложку насіння чіа та сто п''ятдесят мілілітрів молока або кефіру. Залиште суміш у холодильнику на ніч.\n\nВранці додайте жменю свіжих або розморожених ягід і кілька волоських горіхів.',
        'uploads/post_8ecd874b0d479039.jpg',
        '2026-12-15',
        7,
        1,
        '2026-12-15 08:45:00'
    );

INSERT INTO
    `post_tags` (`post_id`, `tag_id`)
VALUES (1, 2),
    (2, 4),
    (3, 6),
    (4, 3),
    (4, 5),
    (5, 1),
    (5, 2);

INSERT INTO
    `comments` (
        `id`,
        `post_id`,
        `parent_id`,
        `author_name`,
        `content`,
        `is_author`,
        `created_at`
    )
VALUES (
        1,
        1,
        NULL,
        'Олена',
        'Дуже зручний підхід, користуюся правилом тарілки вже другий місяць!',
        0,
        '2026-12-11 12:10:00'
    ),
    (
        2,
        1,
        1,
        'author',
        'Дякую за відгук, Олено! Радий, що спосіб працює на практиці.',
        1,
        '2026-12-11 13:05:00'
    ),
    (
        3,
        5,
        NULL,
        'Максим',
        'Готую таку вівсянку перед парами, дуже виручає вранці.',
        0,
        '2026-12-15 10:20:00'
    );

INSERT INTO
    `reviews` (
        `id`,
        `post_id`,
        `author_name`,
        `rating`,
        `content`,
        `moderation_status`,
        `created_at`
    )
VALUES (
        1,
        1,
        'Ірина',
        5,
        'Чудова та зрозуміла стаття, усе розкладено по поличках без зайвої води.',
        'preliminary_check_passed',
        '2026-12-11 15:00:00'
    ),
    (
        2,
        1,
        'Дмитро',
        4,
        'Хороший базовий гайд для новачків, хотілося б ще прикладів порцій.',
        'preliminary_check_passed',
        '2026-12-12 09:40:00'
    ),
    (
        3,
        2,
        'Софія',
        5,
        'Дякую за пораду про подрібнення насіння льону, раніше не знала цього нюансу.',
        'preliminary_check_passed',
        '2026-12-12 18:10:00'
    ),
    (
        4,
        3,
        'Артем',
        3,
        'Корисне нагадування взимку, але хотілося б більше інформації про мінеральну воду.',
        'preliminary_check_passed',
        '2026-12-13 19:25:00'
    ),
    (
        5,
        4,
        'Катерина',
        5,
        'Хумус із овочами та яблуко з арахісовою пастою — мої улюблені перекуси!',
        'preliminary_check_passed',
        '2026-12-14 20:15:00'
    ),
    (
        6,
        4,
        'ТестМодерації',
        2,
        'Спробуйте нашу чудодійна дієта за два дні без зусиль!',
        'pending_review',
        '2026-12-15 11:00:00'
    );

SET FOREIGN_KEY_CHECKS = 1;