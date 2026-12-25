<?php

return [
    'title' => 'Інтеграція даних',
    'label' => 'Інтеграція даних',

    // InfluxDB v2
    'influxdb_v2' => 'InfluxDB v2',
    'influxdb_v2_description' => 'Якщо ввімкнено, усі нові результати Speedtest також надсилатимуться до InfluxDB.',
    'influxdb_v2_enabled' => 'Увімкнути',
    'influxdb_v2_url' => 'URL-адреса',
    'influxdb_v2_url_placeholder' => 'http://your-influxdb-instance',
    'influxdb_v2_org' => 'Організація',
    'influxdb_v2_bucket' => 'Сховище (Bucket)',
    'influxdb_v2_bucket_placeholder' => 'speedtest-tracker',
    'influxdb_v2_token' => 'Токен',
    'influxdb_v2_verify_ssl' => 'Перевіряти SSL-сертифікат',

    // Дії
    'test_connection' => 'Перевірити з’єднання',
    'starting_bulk_data_write_to_influxdb' => 'Початок масового запису даних до InfluxDB',
    'sending_test_data_to_influxdb' => 'Надсилання тестових даних до InfluxDB',

    // Сповіщення про перевірку з’єднання
    'influxdb_test_failed' => 'Не вдалося виконати тест InfluxDB',
    'influxdb_test_failed_body' => 'Докладнішу інформацію дивіться в журналах.',
    'influxdb_test_success' => 'Тестові дані успішно надіслано до InfluxDB',
    'influxdb_test_success_body' => 'Тестові дані надіслано до InfluxDB. Перевірте, чи отримано їх.',

    // Сповіщення про масовий запис
    'influxdb_bulk_write_failed' => 'Не вдалося виконати масовий запис до InfluxDB.',
    'influxdb_bulk_write_failed_body' => 'Докладнішу інформацію дивіться в журналах.',
    'influxdb_bulk_write_success' => 'Масове завантаження даних до InfluxDB завершено.',
    'influxdb_bulk_write_success_body' => 'Дані надіслано до InfluxDB. Перевірте, чи отримано їх.',

    // Prometheus
    'prometheus' => 'Prometheus',
    'prometheus_enabled' => 'Увімкнути',
    'prometheus_enabled_helper_text' => 'Якщо ввімкнено, показники кожного нового тесту швидкості будуть доступні за адресою /prometheus.',
    'prometheus_allowed_ips' => 'Дозволені IP-адреси',
    'prometheus_allowed_ips_helper' => 'Список IP-адрес або діапазонів CIDR (наприклад, 192.168.1.0/24), яким дозволено доступ до кінцевої точки показників. Залиште порожнім, щоб дозволити всі IP-адреси.',

    // Загальні назви полів
    'org' => 'Організація',
    'bucket' => 'Сховище (Bucket)',
];
