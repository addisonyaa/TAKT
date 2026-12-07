-- Чистая установка ТАКТ. Выберите новую пустую базу в phpMyAdmin.
-- Здесь таблицы, демонстрационные данные и обновление сайта.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE users (
    id_user INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('client','trainer','admin') NOT NULL DEFAULT 'client',
    gender ENUM('female','male') NOT NULL,
    birth_date DATE NOT NULL,
    height INT NOT NULL,
    weight DECIMAL(5,1) NOT NULL,
    target_weight DECIMAL(5,1) NOT NULL,
    goal ENUM('weight_loss','hypertrophy','wellness') NOT NULL,
    cycle_start_date DATE NULL,
    cycle_length TINYINT UNSIGNED NOT NULL DEFAULT 28,
    is_blocked TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE programs (
    id_program INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_author INT UNSIGNED NOT NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    category ENUM('strength','cardio','pilates','stretching') NOT NULL,
    intensity ENUM('low','medium','high') NOT NULL,
    duration_days SMALLINT UNSIGNED NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    cover_color CHAR(7) NOT NULL,
    moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_program_status (moderation_status, category),
    FOREIGN KEY (id_author) REFERENCES users (id_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exercises (
    id_exercise INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    muscle_group VARCHAR(80) NOT NULL,
    category ENUM('strength','cardio','pilates','stretching') NOT NULL,
    intensity ENUM('low','medium','high') NOT NULL,
    equipment VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    sets_reps VARCHAR(100) NOT NULL,
    INDEX idx_exercise_category (category, intensity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE program_exercises (
    id_record INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_program INT UNSIGNED NOT NULL,
    id_exercise INT UNSIGNED NOT NULL,
    day_number INT NOT NULL DEFAULT 1,
    sets_reps VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_program_day_exercise (id_program, day_number, id_exercise),
    FOREIGN KEY (id_program) REFERENCES programs (id_program) ON DELETE CASCADE,
    FOREIGN KEY (id_exercise) REFERENCES exercises (id_exercise)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchases (
    id_purchase INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    id_program INT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    platform_commission DECIMAL(10,2) NOT NULL,
    purchase_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_purchase_user_program (id_user, id_program),
    FOREIGN KEY (id_user) REFERENCES users (id_user),
    FOREIGN KEY (id_program) REFERENCES programs (id_program)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE calendar_workouts (
    id_workout INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    id_program INT UNSIGNED NULL,
    title VARCHAR(160) NOT NULL,
    category ENUM('strength','cardio','pilates','stretching') NOT NULL,
    intensity ENUM('low','medium','high') NOT NULL,
    workout_date DATE NOT NULL,
    status ENUM('planned','completed') NOT NULL DEFAULT 'planned',
    is_adapted TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_calendar_user_date (id_user, workout_date),
    FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_program) REFERENCES programs (id_program) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE calendar_exercises (
    id_entry INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_workout INT UNSIGNED NOT NULL,
    id_exercise INT UNSIGNED NOT NULL,
    is_done TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_workout_exercise (id_workout, id_exercise),
    FOREIGN KEY (id_workout) REFERENCES calendar_workouts (id_workout) ON DELETE CASCADE,
    FOREIGN KEY (id_exercise) REFERENCES exercises (id_exercise)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+03:00';
START TRANSACTION;

SET @demo_today = CURDATE();
SET @monday = DATE_SUB(@demo_today, INTERVAL WEEKDAY(@demo_today) DAY);

INSERT INTO users (id_user,name,email,password_hash,role,gender,birth_date,height,weight,target_weight,goal,cycle_start_date,cycle_length) VALUES
(1,'Анна Волкова','client@takt.fit','$2y$10$VgU.bfZaJru95Su/WdvQHuUj4pelZE9goARbOH3/jLazPWv.ECboi','client','female','1999-04-18',168,63.5,61.0,'wellness',CURDATE(),28),
(2,'Алина Крылова','trainer@takt.fit','$2y$10$VCTDDpK28.4Xu0/ddjlPRevorhCzUENXsgkfE8qMJl8OIHGjOis7S','trainer','female','1993-03-06',172,65.0,65.0,'hypertrophy',NULL,28),
(3,'Алексей Миронов','admin@takt.fit','$2y$10$MKNzUR8TvWMs4sqjDvSD9emhp2HKmJOOJHPyPKtfUL0nMIDy25C1.','admin','male','1991-07-20',180,77.0,77.0,'wellness',NULL,28);

INSERT INTO exercises (id_exercise,title,muscle_group,category,intensity,equipment,description,sets_reps) VALUES
(1,'Приседания с гантелями','Ноги и ягодицы','strength','high','Гантели','Держите гантели по бокам. Отведите таз назад и вернитесь в стойку в контролируемом темпе.','3 × 10'),
(2,'Тяга гантелей в наклоне','Спина','strength','high','Гантели','Слегка согните колени, наклонитесь с нейтральной спиной и подтяните локти к корпусу.','3 × 12'),
(3,'Выпады назад','Ноги и ягодицы','strength','high','Без инвентаря','Шагните назад, опуститесь в выпад в комфортной амплитуде и вернитесь в исходную стойку.','3 × 8 на сторону'),
(4,'Отжимания от опоры','Грудь и плечи','strength','low','Скамья','Упритесь ладонями в устойчивую опору и плавно опустите грудь к краю скамьи.','2 × 10'),
(5,'Ходьба на месте','Всё тело','cardio','low','Без инвентаря','Шагайте в удобном темпе, мягко помогая себе движением рук.','3 мин'),
(6,'Шаги с подъёмом колена','Ноги и ягодицы','cardio','medium','Без инвентаря','Чередуйте подъёмы колена. Держите корпус ровно и мягко ставьте стопу.','3 × 40 сек'),
(7,'Джампинг-джек','Всё тело','cardio','high','Без инвентаря','Прыжком раздвиньте ноги и поднимите руки, затем вернитесь в исходное положение.','3 × 30 сек'),
(8,'Дыхание с опорой на рёбра','Мышцы корпуса','pilates','low','Коврик','Лягте на спину, согните колени и направляйте вдох в боковые части грудной клетки.','2 × 6 дыханий'),
(9,'Ягодичный мост','Ноги и ягодицы','pilates','low','Коврик','Аккуратно поднимите таз на выдохе и опустите его по одному позвонку.','2 × 10'),
(10,'Скольжение пяткой','Мышцы корпуса','pilates','low','Коврик','Лёжа на спине, выдвигайте пятку вперёд, сохраняя таз в устойчивом положении.','2 × 8 на сторону'),
(11,'Вытяжение противоположных руки и ноги','Мышцы корпуса','pilates','medium','Коврик','На четвереньках вытяните противоположные руку и ногу, затем поменяйте сторону.','2 × 8 на сторону'),
(12,'Мягкая кошка','Спина','stretching','low','Коврик','На четвереньках плавно чередуйте округление и выпрямление спины в небольшом диапазоне.','2 × 8'),
(13,'Раскрытие грудного отдела','Грудь и плечи','stretching','low','Коврик','Лягте на бок с согнутыми коленями и мягко отведите верхнюю руку назад.','2 × 6 на сторону'),
(14,'Растяжка задней поверхности бедра','Ноги и ягодицы','stretching','low','Ремень для растяжки','Лягте на спину и с помощью ремня плавно поднимите ногу до комфортного натяжения.','2 × 25 сек'),
(15,'Сведение лопаток у стены','Спина','stretching','low','Стена','Встаньте у стены и медленно сведите лопатки, оставляя плечи опущенными.','2 × 10');

INSERT INTO programs (id_program,id_author,title,description,category,intensity,duration_days,price,cover_color,moderation_status) VALUES
(1,2,'Сила в основе','Силовые занятия на всё тело. Чередуйте работу с гантелями и дни отдыха, чтобы освоить движения в своём темпе.','strength','high',14,1290.00,'#CBE9DD','approved'),
(2,2,'Кардио в своём темпе','Короткие занятия с шаговыми комбинациями и постепенным увеличением нагрузки.','cardio','medium',10,790.00,'#F6D9C9','approved'),
(3,2,'Пилатес · мягкий старт','Спокойный курс на дыхание, устойчивость корпуса и подвижность. Для занятий достаточно коврика.','pilates','low',7,990.00,'#DAECE2','approved'),
(4,2,'Свободные плечи','Мягкие занятия для подвижности грудного отдела и плеч после рабочего дня.','stretching','low',7,590.00,'#E6E3F4','approved'),
(5,2,'Ровная осанка','Практика для перерыва в течение дня. Начните с коротких занятий и найдите комфортную амплитуду.','stretching','low',5,0.00,'#EFE5D6','approved'),
(6,2,'Баланс и опора','Работа на устойчивость корпуса и контроль движения с помощью упражнений на коврике.','pilates','medium',10,1190.00,'#D4E9E5','pending');

INSERT INTO program_exercises (id_program,id_exercise,day_number,sets_reps) VALUES
(1,1,1,'3 × 10'),(1,2,1,'3 × 10'),(1,4,1,'2 × 8'),
(1,3,4,'3 × 8 на сторону'),(1,2,4,'3 × 12'),(1,1,7,'3 × 12'),(1,4,7,'3 × 10'),(1,3,10,'3 × 10 на сторону'),(1,2,10,'3 × 12'),(1,1,14,'3 × 12'),(1,4,14,'3 × 12'),
(2,5,1,'5 мин'),(2,6,1,'3 × 30 сек'),(2,5,4,'5 мин'),(2,6,4,'4 × 30 сек'),(2,5,7,'6 мин'),(2,6,7,'4 × 40 сек'),(2,6,10,'4 × 45 сек'),
(3,8,1,'2 × 6 дыханий'),(3,9,1,'2 × 8'),(3,8,3,'2 × 6 дыханий'),(3,10,3,'2 × 6 на сторону'),(3,9,5,'2 × 10'),(3,10,5,'2 × 8 на сторону'),(3,8,7,'2 × 8 дыханий'),(3,9,7,'3 × 8'),
(4,12,1,'2 × 8'),(4,13,1,'2 × 6 на сторону'),(4,15,3,'2 × 10'),(4,13,5,'2 × 8 на сторону'),(4,12,7,'3 × 8'),(4,15,7,'2 × 12'),
(5,15,1,'2 × 8'),(5,12,3,'2 × 8'),(5,14,5,'2 × 25 сек'),(5,13,5,'2 × 6 на сторону'),
(6,8,1,'2 × 6 дыханий'),(6,11,1,'2 × 6 на сторону'),(6,10,4,'2 × 8 на сторону'),(6,9,7,'3 × 10'),(6,11,10,'3 × 8 на сторону');

INSERT INTO purchases (id_user,id_program,amount,platform_commission,purchase_date)
VALUES (1,3,990.00,148.50,TIMESTAMP(DATE_SUB(@demo_today, INTERVAL 8 DAY),'09:00:00'));

INSERT INTO calendar_workouts (id_workout,id_user,id_program,title,category,intensity,workout_date,status,is_adapted) VALUES
(1,1,NULL,'Силовая на всё тело','strength','high',@demo_today,'planned',0),
(2,1,NULL,'Подвижность спины','stretching','low',@monday,'completed',0),
(3,1,NULL,'Кардио в лёгком темпе','cardio','low',GREATEST(@monday,DATE_SUB(@demo_today, INTERVAL 1 DAY)),'completed',0),
(4,1,NULL,'Тренировка для осанки','stretching','low',GREATEST(@monday,DATE_SUB(@demo_today, INTERVAL 2 DAY)),'completed',0),
(5,1,NULL,'Мягкая растяжка','stretching','low',DATE_ADD(@demo_today, INTERVAL 2 DAY),'planned',0),
(6,1,NULL,'Спокойная силовая','strength','medium',DATE_ADD(@demo_today, INTERVAL 4 DAY),'planned',0),
(7,1,3,'Пилатес · мягкий старт · День 1','pilates','low',DATE_SUB(@demo_today, INTERVAL 8 DAY),'completed',0),
(8,1,3,'Пилатес · мягкий старт · День 3','pilates','low',DATE_SUB(@demo_today, INTERVAL 6 DAY),'completed',0),
(9,1,3,'Пилатес · мягкий старт · День 5','pilates','low',DATE_SUB(@demo_today, INTERVAL 4 DAY),'completed',0),
(10,1,3,'Пилатес · мягкий старт · День 7','pilates','low',DATE_SUB(@demo_today, INTERVAL 2 DAY),'completed',0);

INSERT INTO calendar_exercises (id_workout,id_exercise,is_done) VALUES
(1,1,1),(1,2,0),(1,3,0),(2,12,1),(2,13,1),(3,5,1),(4,15,1),(5,12,0),(5,14,0),(6,4,0),
(7,8,1),(7,9,1),(8,8,1),(8,10,1),(9,9,1),(9,10,1),(10,8,1),(10,9,1);

COMMIT;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS privacy_consents (
    id_user INT UNSIGNED NOT NULL,
    policy_version VARCHAR(32) NOT NULL,
    accepted_at_utc DATETIME NOT NULL,
    PRIMARY KEY (id_user, policy_version),
    CONSTRAINT fk_takt_privacy_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS exercise_videos (
    id_video INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_exercise INT UNSIGNED NOT NULL,
    id_uploader INT UNSIGNED NULL,
    file_name VARCHAR(60) NOT NULL,
    title VARCHAR(150) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_video),
    UNIQUE KEY uq_takt_video_filename (file_name),
    UNIQUE KEY uq_takt_video_exercise_author (id_exercise, id_uploader),
    KEY idx_takt_video_uploader (id_uploader),
    CONSTRAINT fk_takt_video_exercise FOREIGN KEY (id_exercise) REFERENCES exercises (id_exercise),
    CONSTRAINT fk_takt_video_uploader FOREIGN KEY (id_uploader) REFERENCES users (id_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS workout_reminder_reads (
    id_workout INT UNSIGNED NOT NULL,
    read_at_utc DATETIME NOT NULL,
    PRIMARY KEY (id_workout),
    CONSTRAINT fk_takt_reminder_workout FOREIGN KEY (id_workout) REFERENCES calendar_workouts (id_workout) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO exercises (title, muscle_group, category, intensity, equipment, description, sets_reps)
SELECT 'Приседания без отягощения', 'Ноги и ягодицы', 'strength', 'medium', 'Без инвентаря',
    'Поставьте стопы примерно на ширине плеч, плавно присядьте и вернитесь в стойку.',
    '2 × 8'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM exercises WHERE title = 'Приседания без отягощения');

INSERT INTO exercise_videos (id_exercise, id_uploader, file_name, title)
SELECT MIN(id_exercise), NULL, 'squat-demo.mp4', 'Приседания без отягощения'
FROM exercises
WHERE title = 'Приседания без отягощения'
HAVING MIN(id_exercise) IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM exercise_videos WHERE file_name = 'squat-demo.mp4');
