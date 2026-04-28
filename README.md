# Анализатор логов nginx на Yii2

Это простое веб-приложение на Yii2 Basic для загрузки, парсинга и анализа access-логов nginx.

Интерфейс я специально сделал минимальным: без шапки, навигационного меню, футера и дополнительных страниц. На стартовой странице оставил только то, что относится к заданию: фильтры, графики и таблицу.

## Что реализовано

- Сделал импорт логов через консольную команду `yii log/import`.
- Таблица создается через Yii-миграцию.
- Данные сохраняются в MySQL.
- Из строки лога парсятся IP-адрес, дата и время запроса, URL и User-Agent.
- Из User-Agent дополнительно определяется операционная система, архитектура и браузер.
- Поисковых роботов я выделил отдельно: `Googlebot`, `YandexBot`, `Bot`.
- На стартовой странице выводятся графики, фильтры и таблица.
- Данные можно фильтровать по диапазону дат, ОС и архитектуре.
- Диапазон дат ограничен одним годом.
- По каждой колонке таблицы работает сортировка.

## Требования

- PHP 8.3 или выше.
- Composer.
- MySQL или MariaDB.

## Установка

Сначала нужно создать базу данных:

```sql
CREATE DATABASE nginx_log_analyzer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Если доступ к MySQL отличается от `root` без пароля, можно указать параметры через переменные окружения:

```powershell
$env:MYSQL_DSN = 'mysql:host=localhost;dbname=nginx_log_analyzer'
$env:MYSQL_USER = 'root'
$env:MYSQL_PASSWORD = ''
```

После этого установить зависимости:

```powershell
composer install
```

И применить миграции:

```powershell
php yii migrate
```

## Импорт логов

Импорт своего access-лога:

```powershell
php yii log/import "/path/to/access.log"
```

Если нужно перед импортом очистить старые данные:

```powershell
php yii log/import "/path/to/access.log" --truncate=1
```

В репозитории я оставил небольшой тестовый лог, чтобы можно было быстро проверить команду без большого файла:

```powershell
php yii log/import "@app/samples/nginx-access.sample.log" --truncate=1
```

## Запуск

```powershell
php yii serve --port=8080
```

После запуска открыть:

```text
http://localhost:8080
```

## Структура доработок

- `commands/LogController.php` — команда для импорта логов.
- `services/NginxLogParser.php` — парсер строки nginx-лога и User-Agent.
- `models/LogEntry.php` — модель записи лога.
- `models/LogFilterForm.php` — модель фильтров.
- `migrations/m260428_000001_create_log_entry_table.php` — миграция таблицы.
- `controllers/SiteController.php` — подготовка данных для графиков и таблицы.
- `views/site/index.php` — стартовая страница с аналитикой.

## Особенность обработки User-Agent

В логах могут встречаться не только обычные браузеры, но и поисковые роботы. Поэтому такие User-Agent я не стал смешивать с `Unknown`, а выделил в отдельные категории: `Googlebot`, `YandexBot` и `Bot`. Они сохраняются в поле `browser` и могут попасть в таблицу и график долей, если входят в топ-3 по количеству запросов.
